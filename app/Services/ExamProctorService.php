<?php

namespace App\Services;

use App\Exports\ExamResultsExport;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\RemedialRecord;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamProctorService
{
    public function __construct(
        protected ExamGradingService $grading,
        protected AuditService $audit,
    ) {}

    /**
     * Build the proctoring roster and summary statistics for an exam.
     *
     * @return array{rows: Collection, summary: array<string, int|float>}
     */
    public function buildRoster(Exam $exam, string $search = '', string $statusFilter = 'all'): array
    {
        $exam->loadMissing(['courseClass.schoolClass', 'courseClass.subject', 'examQuestions']);

        $examQuestionsCount = $exam->examQuestions->count();
        $kktp = (float) ($exam->courseClass?->subject?->kktp ?? 75);

        $enrolledStudents = Student::with('user')
            ->where('current_class_id', $exam->courseClass->class_id)
            ->where('status', 'aktif')
            ->get();

        $attempts = ExamAttempt::with('student.user')
            ->where('exam_id', $exam->id)
            ->orderByDesc('id')
            ->get();

        $students = $enrolledStudents
            ->concat($attempts->pluck('student')->filter())
            ->unique('id')
            ->sortBy(fn (Student $s) => mb_strtolower((string) ($s->user?->name ?? '')))
            ->values();

        $attemptsByStudent = $attempts->groupBy('student_id');

        $allRows = $students->map(function (Student $student) use ($attemptsByStudent, $examQuestionsCount, $kktp) {
            /** @var Collection<int, ExamAttempt> $studentAttempts */
            $studentAttempts = $attemptsByStudent->get($student->id, collect());
            /** @var ?ExamAttempt $latest */
            $latest = $studentAttempts->first();

            $totalTabSwitches = (int) $studentAttempts->sum('tab_switch_count');
            $isExpired = $latest && $latest->status === 'in_progress' && $latest->isExpired();

            if (! $latest) {
                $proctorStatus = 'not_started';
                $statusLabel = 'Belum Mulai';
            } elseif ($latest->status === 'in_progress') {
                $proctorStatus = 'in_progress';
                $statusLabel = $isExpired ? 'Waktu Habis' : 'Sedang Mengerjakan';
            } elseif ($latest->status === 'submitted' && $latest->needs_manual_grading) {
                $proctorStatus = 'needs_grading';
                $statusLabel = 'Koreksi Esai';
            } else {
                $proctorStatus = 'finished';
                $statusLabel = 'Selesai';
            }

            $totalQuestions = ($latest && is_array($latest->question_order) && count($latest->question_order) > 0)
                ? count($latest->question_order)
                : $examQuestionsCount;

            $answeredCount = 0;
            if ($latest && is_array($latest->answers)) {
                $answeredCount = collect($latest->answers)->filter(function ($val) {
                    if (is_array($val)) {
                        return count(array_filter($val, fn ($item) => $item !== null && trim((string) $item) !== '')) > 0;
                    }

                    return $val !== null && trim((string) $val) !== '';
                })->count();
            }

            $remainingSeconds = ($latest && $latest->status === 'in_progress')
                ? max(0, (int) now()->diffInSeconds($latest->expiresAt(), false))
                : null;

            $completedScores = $studentAttempts
                ->whereIn('status', ['submitted', 'graded'])
                ->where('needs_manual_grading', false)
                ->whereNotNull('score')
                ->pluck('score');

            $displayScore = $completedScores->isNotEmpty()
                ? (float) $completedScores->max()
                : ($latest?->score !== null ? (float) $latest->score : null);

            $kktpStatus = ($proctorStatus === 'finished' && $displayScore !== null)
                ? ($displayScore >= $kktp ? 'Tuntas' : 'Perlu Remedial')
                : '-';

            return [
                'student' => $student,
                'latest_attempt' => $latest,
                'attempts_count' => $studentAttempts->count(),
                'proctor_status' => $proctorStatus,
                'status_label' => $statusLabel,
                'is_expired' => $isExpired,
                'answered_count' => $answeredCount,
                'total_questions' => $totalQuestions,
                'remaining_seconds' => $remainingSeconds,
                'tab_switch_count' => $totalTabSwitches,
                'is_flagged' => $totalTabSwitches > 0,
                'score' => $displayScore,
                'kktp_status' => $kktpStatus,
            ];
        });

        $finishedScores = $allRows
            ->where('proctor_status', 'finished')
            ->pluck('score')
            ->filter(fn ($s) => $s !== null);

        $summary = [
            'total_students' => $allRows->count(),
            'not_started' => $allRows->where('proctor_status', 'not_started')->count(),
            'in_progress' => $allRows->where('proctor_status', 'in_progress')->count(),
            'expired_unsubmitted' => $allRows->where('is_expired', true)->count(),
            'needs_grading' => $allRows->where('proctor_status', 'needs_grading')->count(),
            'finished' => $allRows->where('proctor_status', 'finished')->count(),
            'flagged' => $allRows->where('is_flagged', true)->count(),
            'avg_score' => $finishedScores->isNotEmpty() ? round((float) $finishedScores->avg(), 2) : 0.0,
        ];

        $searchTerm = mb_strtolower(trim($search));
        $filtered = $allRows->filter(function (array $row) use ($searchTerm, $statusFilter) {
            if ($statusFilter === 'flagged' && ! $row['is_flagged']) {
                return false;
            }
            if (in_array($statusFilter, ['not_started', 'in_progress', 'needs_grading', 'finished'], true)
                && $row['proctor_status'] !== $statusFilter) {
                return false;
            }

            if ($searchTerm !== '') {
                $name = mb_strtolower((string) ($row['student']->user?->name ?? ''));
                $nis = mb_strtolower((string) ($row['student']->nis ?? ''));
                $nisn = mb_strtolower((string) ($row['student']->nisn ?? ''));

                return str_contains($name, $searchTerm)
                    || str_contains($nis, $searchTerm)
                    || str_contains($nisn, $searchTerm);
            }

            return true;
        })->values();

        return [
            'rows' => $filtered,
            'summary' => $summary,
        ];
    }

    /**
     * Force-submit an in-progress attempt and grade it immediately.
     */
    public function forceSubmit(ExamAttempt $attempt): ExamAttempt
    {
        return DB::transaction(function () use ($attempt) {
            $fresh = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($fresh->status !== 'in_progress') {
                return $fresh;
            }

            $old = [
                'status' => $fresh->status,
                'submitted_at' => $fresh->submitted_at?->toIso8601String(),
                'score' => $fresh->score,
            ];

            $submittedAt = $fresh->isExpired() ? $fresh->expiresAt() : now();
            $fresh->update(['submitted_at' => $submittedAt]);

            $graded = $this->grading->gradeAttempt($fresh);

            $this->audit->record(
                'exam_attempt_force_submitted',
                $graded,
                $old,
                [
                    'status' => $graded->status,
                    'submitted_at' => $graded->submitted_at?->toIso8601String(),
                    'score' => $graded->score,
                ],
                $graded->school_id
            );

            return $graded;
        });
    }

    /**
     * Force-submit every currently in-progress attempt for an exam.
     */
    public function forceSubmitAllInProgress(Exam $exam): int
    {
        $attempts = ExamAttempt::where('exam_id', $exam->id)
            ->where('status', 'in_progress')
            ->get();

        $count = 0;
        foreach ($attempts as $attempt) {
            $this->forceSubmit($attempt);
            $count++;
        }

        return $count;
    }

    /**
     * Delete/reset an exam attempt so the student can retake the exam, and reconcile remedial state.
     */
    public function resetAttempt(ExamAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            $fresh = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $exam = $fresh->exam()->with('courseClass.subject')->firstOrFail();
            $studentId = (int) $fresh->student_id;

            $oldValues = [
                'exam_id' => $fresh->exam_id,
                'student_id' => $studentId,
                'status' => $fresh->status,
                'score' => $fresh->score,
                'tab_switch_count' => $fresh->tab_switch_count,
                'started_at' => $fresh->started_at?->toIso8601String(),
                'submitted_at' => $fresh->submitted_at?->toIso8601String(),
            ];

            $this->audit->record(
                'exam_attempt_reset',
                $fresh,
                $oldValues,
                ['reset' => true],
                $fresh->school_id
            );

            $fresh->delete();

            $remainingGraded = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $studentId)
                ->whereIn('status', ['submitted', 'graded'])
                ->where('needs_manual_grading', false)
                ->whereNotNull('score')
                ->orderByDesc('score')
                ->first();

            if ($exam->exam_type === 'remedial') {
                if ($remainingGraded) {
                    $this->grading->evaluateRemedial($exam, $studentId, (float) $remainingGraded->score);
                } else {
                    RemedialRecord::where('remedial_exam_id', $exam->id)
                        ->where('student_id', $studentId)
                        ->update([
                            'remedial_score' => null,
                            'status' => 'perlu_remedial',
                        ]);
                }

                return;
            }

            if ($remainingGraded) {
                $this->grading->evaluateRemedial($exam, $studentId, (float) $remainingGraded->score);
            } else {
                RemedialRecord::where('school_id', $exam->school_id)
                    ->where('course_class_id', $exam->course_class_id)
                    ->where('student_id', $studentId)
                    ->where('source_type', 'exam')
                    ->where('source_id', $exam->id)
                    ->delete();
            }
        });
    }

    public function downloadResultsExport(Exam $exam, string $format = 'xlsx'): BinaryFileResponse
    {
        $exam->loadMissing(['courseClass.schoolClass', 'courseClass.subject']);

        $isCsv = strtolower($format) === 'csv';
        $ext = $isCsv ? 'csv' : 'xlsx';
        $writerType = $isCsv ? ExcelWriter::CSV : ExcelWriter::XLSX;

        $slug = Str::slug($exam->title.'-'.($exam->courseClass?->schoolClass?->name ?? 'kelas'));

        return Excel::download(new ExamResultsExport($exam, $this), "Hasil-CBT-{$slug}.{$ext}", $writerType);
    }
}
