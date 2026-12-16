<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\ClassAttendance;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\RemedialRecord;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SubjectFinalGrade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GradeCalculationService
{
    public function __construct(protected AuditService $audit) {}

    public function recalculateForCourseClass(CourseClass $courseClass): int
    {
        $weights = $courseClass->resolvedWeights();
        $weightSum = max(1, array_sum($weights));

        $tps = $courseClass->subject->learningObjectives()->where('type', 'TP')->get();
        $kktp = (float) $courseClass->subject->kktp;
        $astsExamIds = Exam::where('course_class_id', $courseClass->id)
            ->whereIn('exam_type', ['asts', 'pts'])
            ->pluck('id');
        $asasExamIds = Exam::where('course_class_id', $courseClass->id)
            ->whereIn('exam_type', ['asas', 'pas', 'ukk'])
            ->pluck('id');
        $totalSessions = $courseClass->sessions()->count();
        $count = 0;

        $enrolledIds = StudentEnrollment::where('academic_year_id', $courseClass->academic_year_id)
            ->where('class_id', $courseClass->class_id)
            ->pluck('student_id');

        $isActiveYear = (bool) $courseClass->academicYear?->is_active;
        if ($isActiveYear || $enrolledIds->isEmpty()) {
            $activeClassIds = Student::where('current_class_id', $courseClass->class_id)
                ->where('status', 'aktif')
                ->pluck('id');
            $targetStudentIds = $enrolledIds->merge($activeClassIds)->unique()->values();
        } else {
            $targetStudentIds = $enrolledIds;
        }

        $studentQuery = Student::whereIn('id', $targetStudentIds);

        $studentQuery->chunkById(50, function ($students) use ($courseClass, $weights, $weightSum, $tps, $kktp, $astsExamIds, $asasExamIds, $totalSessions, &$count) {
            DB::transaction(function () use ($courseClass, $weights, $weightSum, $students, $tps, $kktp, $astsExamIds, $asasExamIds, $totalSessions, &$count) {
                $studentIds = $students->pluck('id');
                $existingGrades = SubjectFinalGrade::where('course_class_id', $courseClass->id)
                    ->where('academic_year_id', $courseClass->academic_year_id)
                    ->whereIn('student_id', $studentIds)
                    ->get()
                    ->keyBy('student_id');

                $presentCounts = $totalSessions > 0
                    ? ClassAttendance::whereIn('student_id', $studentIds)
                        ->whereIn('status', ['hadir', 'dispen'])
                        ->whereHas('session', fn ($q) => $q->where('course_class_id', $courseClass->id))
                        ->selectRaw('student_id, COUNT(*) as cnt')
                        ->groupBy('student_id')
                        ->pluck('cnt', 'student_id')
                    : collect();

                foreach ($students as $student) {
                    $existing = $existingGrades->get($student->id);

                    if ($existing && $existing->status === 'locked') {
                        continue;
                    }

                    // 1. Formative (assignments type teori/remedial or kuis exams)
                    $assignmentAvg = (float) (AssignmentSubmission::where('student_id', $student->id)
                        ->whereHas('assignment', fn ($q) => $q->where('type', '!=', 'praktik')->whereHas('module', fn ($m) => $m->where('course_class_id', $courseClass->id)))
                        ->whereNotNull('final_score')
                        ->avg('final_score') ?? 0);

                    $quizAvg = (float) (ExamAttempt::where('student_id', $student->id)
                        ->whereHas('exam', fn ($q) => $q->where('course_class_id', $courseClass->id)->where('exam_type', 'kuis'))
                        ->whereNotNull('score')
                        ->avg('score') ?? 0);

                    $formative = ($assignmentAvg > 0 && $quizAvg > 0)
                        ? ($assignmentAvg + $quizAvg) / 2
                        : max($assignmentAvg, $quizAvg);

                    // 2. Summative (praktik tasks)
                    $praktikAvg = (float) (AssignmentSubmission::where('student_id', $student->id)
                        ->whereHas('assignment', fn ($q) => $q->where('type', 'praktik')->whereHas('module', fn ($m) => $m->where('course_class_id', $courseClass->id)))
                        ->whereNotNull('final_score')
                        ->avg('final_score') ?? $assignmentAvg);

                    // 3. ASTS/PTS & ASAS/PAS/UKK (termasuk susulan penuh & remedial capped KKTP)
                    $pts = $this->resolveExamComponentScore($courseClass->id, $student->id, $astsExamIds, $kktp);
                    $pas = $this->resolveExamComponentScore($courseClass->id, $student->id, $asasExamIds, $kktp);

                    // 4. Attendance ratio in this course class
                    $presentCount = (int) ($presentCounts->get($student->id) ?? 0);
                    $attendanceScore = $totalSessions > 0 ? round(($presentCount / $totalSessions) * 100, 2) : 100.0;

                    $numeric = round((
                        ($formative * ($weights['formative'] ?? 25)) +
                        ($praktikAvg * ($weights['summative'] ?? 30)) +
                        ($pts * ($weights['pts'] ?? 15)) +
                        ($pas * ($weights['pas'] ?? 20)) +
                        ($attendanceScore * ($weights['attendance'] ?? 10))
                    ) / $weightSum, 2);

                    $tpPerformance = $this->resolveStudentTpPerformance($courseClass->id, $student->id, $tps);
                    $description = $this->generateCompetencyDescription(
                        $numeric,
                        $courseClass->subject->kktp,
                        $tpPerformance['ordered_titles']
                    );

                    SubjectFinalGrade::updateOrCreate(
                        [
                            'course_class_id' => $courseClass->id,
                            'academic_year_id' => $courseClass->academic_year_id,
                            'student_id' => $student->id,
                        ],
                        [
                            'school_id' => $courseClass->school_id,
                            'formative_score' => round($formative, 2),
                            'summative_score' => round($praktikAvg, 2),
                            'pts_score' => round($pts, 2),
                            'pas_score' => round($pas, 2),
                            'attendance_score' => $attendanceScore,
                            'numeric_score' => $numeric,
                            'competency_description' => $description,
                            'status' => $existing?->status ?? 'draft',
                        ]
                    );

                    $count++;
                }
            });
        });

        return $count;
    }

    /**
     * Hitung skor komponen ujian (ASTS/ASAS) dengan memperhitungkan ujian susulan penuh
     * dan ujian remedial tuntas yang dibatasi maksimal sebesar KKTP.
     */
    protected function resolveExamComponentScore(int $courseClassId, int $studentId, Collection $examIds, float $kktp): float
    {
        if ($examIds->isEmpty()) {
            return 0.0;
        }

        $rawMax = (float) (ExamAttempt::where('student_id', $studentId)
            ->whereIn('exam_id', $examIds)
            ->whereNotNull('score')
            ->max('score') ?? 0);

        $remedialMax = (float) (RemedialRecord::where('course_class_id', $courseClassId)
            ->where('student_id', $studentId)
            ->where('source_type', 'exam')
            ->whereIn('source_id', $examIds)
            ->where('status', 'tuntas')
            ->whereNotNull('remedial_score')
            ->max('remedial_score') ?? 0);

        if ($remedialMax <= 0) {
            return $rawMax;
        }

        return max($rawMax, min($remedialMax, $kktp));
    }

    /**
     * Compute per-TP mastery for a student so competency descriptions cite
     * the student's highest-scoring TP and lowest-scoring TP needing guidance.
     *
     * @return array{ordered_titles: array<int, string>}
     */
    protected function resolveStudentTpPerformance(int $courseClassId, int $studentId, Collection $tps): array
    {
        if ($tps->isEmpty()) {
            return ['ordered_titles' => []];
        }

        $tpMap = $tps->keyBy('id');
        $scoresByTp = [];

        $submissions = AssignmentSubmission::with('assignment.module')
            ->where('student_id', $studentId)
            ->whereNotNull('final_score')
            ->whereHas('assignment.module', fn ($q) => $q->where('course_class_id', $courseClassId))
            ->get();

        foreach ($submissions as $sub) {
            $tpId = $sub->assignment?->learning_objective_id ?? $sub->assignment?->module?->learning_objective_id;
            if ($tpId && $tpMap->has($tpId)) {
                $scoresByTp[$tpId][] = (float) $sub->final_score;
            }
        }

        $attempts = ExamAttempt::with('exam.module')
            ->where('student_id', $studentId)
            ->whereNotNull('score')
            ->whereHas('exam', fn ($q) => $q->where('course_class_id', $courseClassId))
            ->get();

        foreach ($attempts as $att) {
            $tpId = $att->exam?->module?->learning_objective_id;
            if ($tpId && $tpMap->has($tpId)) {
                $scoresByTp[$tpId][] = (float) $att->score;
            }
        }

        if (empty($scoresByTp)) {
            return ['ordered_titles' => $tps->pluck('title')->values()->all()];
        }

        $averages = collect($scoresByTp)->map(fn (array $vals) => array_sum($vals) / count($vals));
        $highestTpId = $averages->sortDesc()->keys()->first();
        $lowestTpId = $averages->sort()->keys()->first();

        $ordered = [$tpMap->get($highestTpId)->title];
        if ($lowestTpId !== $highestTpId) {
            $ordered[] = $tpMap->get($lowestTpId)->title;
        } else {
            $fallbackSecond = $tps->firstWhere('id', '!=', $highestTpId);
            if ($fallbackSecond) {
                $ordered[] = $fallbackSecond->title;
            }
        }

        return ['ordered_titles' => $ordered];
    }

    public function generateCompetencyDescription(float $score, int $kktp, array $tpTitles): string
    {
        $topTp = $tpTitles[0] ?? 'kompetensi dasar mata pelajaran';
        $secondTp = $tpTitles[1] ?? $topTp;

        if ($score >= $kktp + 10) {
            return "Menunjukkan penguasaan sangat baik dalam {$topTp} dan {$secondTp}.";
        }
        if ($score >= $kktp) {
            return "Menunjukkan penguasaan baik dalam {$topTp}, terus pertahankan konsistensi praktik pada {$secondTp}.";
        }

        if ($topTp !== $secondTp) {
            return "Menunjukkan capaian baik pada {$topTp}, namun perlu bimbingan dan penguatan lebih lanjut dalam {$secondTp} untuk mencapai KKTP ({$kktp}).";
        }

        return "Perlu bimbingan dan penguatan lebih lanjut dalam {$secondTp} untuk mencapai KKTP ({$kktp}).";
    }

    public function lockCourseGrades(CourseClass $courseClass, int $actorId): int
    {
        $updated = SubjectFinalGrade::where('course_class_id', $courseClass->id)
            ->where('academic_year_id', $courseClass->academic_year_id)
            ->update([
                'status' => 'locked',
                'submitted_at' => now(),
                'locked_by' => $actorId,
                'locked_at' => now(),
            ]);

        $this->audit->record(
            action: 'grades.locked',
            model: $courseClass,
            newValues: ['locked_count' => $updated],
            schoolId: $courseClass->school_id
        );

        return $updated;
    }
}
