<?php

namespace App\Services;

use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use Illuminate\Support\Collection;

class StudentAcademicHistoryService
{
    /**
     * Build complete chronological academic history and chart series for a student
     * across all semesters and classes (even after homeroom teacher changes or grade promotions).
     *
     * @return array{
     *   semesters: Collection<int, array<string, mixed>>,
     *   overall_series: array<int, array<string, mixed>>,
     *   subject_series: array<string, array{key: string, name: string, category: string, latest_score: float|null, delta: float|null, points: array<int, array<string, mixed>>}>,
     *   summary: array<string, mixed>,
     *   editable_grades: Collection<int, SubjectFinalGrade>
     * }
     */
    public function buildStudentHistory(Student $student, bool $onlyReleasedReportCards = false): array
    {
        $student->loadMissing(['user', 'major', 'currentClass.homeroomTeacher.user']);

        $grades = SubjectFinalGrade::withoutGlobalScopes()
            ->with([
                'academicYear',
                'courseClass.subject',
                'courseClass.schoolClass.homeroomTeacher.user',
                'courseClass.teacher.user',
            ])
            ->where('student_id', $student->id)
            ->when($onlyReleasedReportCards, fn ($q) => $q->where('status', 'locked'))
            ->get();

        $reportCardsQuery = ReportCard::withoutGlobalScopes()
            ->with(['academicYear', 'schoolClass.homeroomTeacher.user', 'homeroomTeacher.user'])
            ->where('student_id', $student->id);

        if ($onlyReleasedReportCards) {
            $reportCardsQuery->released();
        }

        $reportCards = $reportCardsQuery->get()->keyBy('academic_year_id');

        $enrollments = StudentEnrollment::withoutGlobalScopes()
            ->with(['academicYear', 'schoolClass.homeroomTeacher.user'])
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('academic_year_id');

        $allYearIds = $grades->pluck('academic_year_id')
            ->merge($reportCards->keys())
            ->merge($enrollments->keys())
            ->filter()
            ->unique()
            ->values();

        $gradesByYear = $grades->groupBy('academic_year_id');

        $semesters = $allYearIds->map(function ($yearId) use ($gradesByYear, $reportCards, $enrollments) {
            $yearGrades = ($gradesByYear->get($yearId) ?? collect())
                ->sortBy(function (SubjectFinalGrade $g) {
                    $catOrder = $g->courseClass?->subject?->category === 'kejuruan' ? 2 : 1;

                    return $catOrder.'-'.($g->courseClass?->subject?->name ?? '');
                })
                ->values();

            /** @var ReportCard|null $rc */
            $rc = $reportCards->get($yearId);
            /** @var StudentEnrollment|null $enr */
            $enr = $enrollments->get($yearId);

            $academicYear = $rc?->academicYear
                ?? $enr?->academicYear
                ?? $yearGrades->first()?->academicYear;

            if (! $academicYear) {
                return null;
            }

            $schoolClass = $rc?->schoolClass
                ?? $enr?->schoolClass
                ?? $yearGrades->first()?->courseClass?->schoolClass;

            $gradeLevel = (int) ($schoolClass?->grade_level ?? 10);
            $isEven = $academicYear->semester === 'genap';
            $semNumber = (($gradeLevel - 10) * 2) + ($isEven ? 2 : 1);

            $homeroomName = $rc?->homeroomTeacher?->user?->name
                ?? $schoolClass?->homeroomTeacher?->user?->name
                ?? '-';

            $numericScores = $yearGrades
                ->pluck('numeric_score')
                ->filter(fn ($v) => $v !== null && is_numeric($v))
                ->map(fn ($v) => (float) $v);

            $avg = $numericScores->isNotEmpty() ? round($numericScores->avg(), 2) : null;

            return [
                'academic_year_id' => (int) $academicYear->id,
                'academic_year' => $academicYear,
                'year_name' => $academicYear->name,
                'semester_code' => $academicYear->semester,
                'semester_number' => $semNumber,
                'semester_label' => "Semester {$semNumber}",
                'short_label' => "Smt {$semNumber}",
                'period_label' => $academicYear->label,
                'grade_level' => $gradeLevel,
                'class_id' => $schoolClass?->id,
                'class_name' => $schoolClass?->name ?? '-',
                'phase' => $rc?->phase ?? $schoolClass?->phase ?? '-',
                'homeroom_name' => $homeroomName,
                'headmaster_name' => $rc?->headmaster_name,
                'headmaster_title' => $rc?->headmaster_title ?? 'Kepala Sekolah',
                'issued_date' => $rc?->issued_date,
                'report_card' => $rc,
                'grades' => $yearGrades,
                'average_score' => $avg,
                'subject_count' => $yearGrades->count(),
                'below_kktp_count' => $yearGrades->filter(fn (SubjectFinalGrade $g) => $g->numeric_score !== null && $g->numeric_score < (float) ($g->courseClass?->subject?->kktp ?? 75))->count(),
                'sick_days' => $rc?->sick_days ?? 0,
                'permission_days' => $rc?->permission_days ?? 0,
                'absent_days' => $rc?->absent_days ?? 0,
                'promotion_decision' => $rc?->promotion_decision,
                'sort_key' => sprintf('%s-%d-%02d', $academicYear->name, $isEven ? 2 : 1, $gradeLevel),
            ];
        })->filter()->sortBy('sort_key')->values();

        // Build overall progression series across semesters that have scores
        $overallSeries = [];
        $prevAvg = null;
        foreach ($semesters as $sem) {
            if ($sem['average_score'] === null) {
                continue;
            }
            $delta = $prevAvg !== null ? round($sem['average_score'] - $prevAvg, 2) : null;
            $overallSeries[] = [
                'academic_year_id' => $sem['academic_year_id'],
                'label' => $sem['short_label'].' ('.$sem['year_name'].')',
                'short_label' => $sem['short_label'],
                'class_name' => $sem['class_name'],
                'score' => $sem['average_score'],
                'delta' => $delta,
                'subject_count' => $sem['subject_count'],
            ];
            $prevAvg = $sem['average_score'];
        }

        // Build per-subject canonical series linking grade 10 -> 11 -> 12 -> 13
        $subjectBuckets = [];
        foreach ($semesters as $sem) {
            foreach ($sem['grades'] as $grade) {
                $subject = $grade->courseClass?->subject;
                if (! $subject || $grade->numeric_score === null) {
                    continue;
                }

                $canonical = $this->canonicalSubjectMeta($subject);
                $key = $canonical['key'];

                if (! isset($subjectBuckets[$key])) {
                    $subjectBuckets[$key] = [
                        'key' => $key,
                        'name' => $canonical['name'],
                        'category' => $canonical['category'],
                        'points' => [],
                    ];
                }

                $subjectBuckets[$key]['points'][] = [
                    'grade_id' => $grade->id,
                    'academic_year_id' => $sem['academic_year_id'],
                    'short_label' => $sem['short_label'],
                    'label' => $sem['short_label'].' ('.$sem['class_name'].')',
                    'class_name' => $sem['class_name'],
                    'year_name' => $sem['year_name'],
                    'score' => round((float) $grade->numeric_score, 2),
                    'kktp' => (float) ($subject->kktp ?? 75),
                ];
            }
        }

        $subjectSeries = [];
        foreach ($subjectBuckets as $key => $bucket) {
            $points = $bucket['points'];
            $prev = null;
            foreach ($points as &$pt) {
                $pt['delta'] = $prev !== null ? round($pt['score'] - $prev, 2) : null;
                $prev = $pt['score'];
            }
            unset($pt);

            $scores = array_column($points, 'score');
            $first = $scores[0] ?? null;
            $latest = $scores[count($scores) - 1] ?? null;
            $subjectSeries[$key] = [
                'key' => $key,
                'name' => $bucket['name'],
                'category' => $bucket['category'],
                'average_score' => count($scores) > 0 ? round(array_sum($scores) / count($scores), 2) : null,
                'latest_score' => $latest,
                'total_delta' => ($first !== null && $latest !== null && count($scores) > 1) ? round($latest - $first, 2) : null,
                'points' => $points,
            ];
        }

        uasort($subjectSeries, function ($a, $b) {
            $catCmp = strcmp($a['category'], $b['category']);

            return $catCmp !== 0 ? ($a['category'] === 'umum' ? -1 : 1) : strcmp($a['name'], $b['name']);
        });

        $allOverallScores = array_column($overallSeries, 'score');
        $firstOverall = $allOverallScores[0] ?? null;
        $latestOverall = count($allOverallScores) > 0 ? $allOverallScores[count($allOverallScores) - 1] : null;
        $bestSemester = collect($overallSeries)->sortByDesc('score')->first();

        $summary = [
            'overall_average' => count($allOverallScores) > 0 ? round(array_sum($allOverallScores) / count($allOverallScores), 2) : null,
            'latest_average' => $latestOverall,
            'total_delta' => ($firstOverall !== null && $latestOverall !== null && count($allOverallScores) > 1) ? round($latestOverall - $firstOverall, 2) : null,
            'latest_delta' => count($overallSeries) > 1 ? $overallSeries[count($overallSeries) - 1]['delta'] : null,
            'best_semester_label' => $bestSemester['label'] ?? null,
            'best_semester_score' => $bestSemester['score'] ?? null,
            'total_semesters' => $semesters->count(),
            'scored_semesters' => count($allOverallScores),
            'total_subjects_tracked' => count($subjectSeries),
        ];

        $editableGrades = $grades
            ->sortByDesc(function (SubjectFinalGrade $g) {
                $ay = $g->academicYear;
                $semOrd = $ay?->semester === 'genap' ? 2 : 1;

                return ($ay?->name ?? '0000').'-'.$semOrd.'-'.($g->courseClass?->subject?->name ?? '');
            })
            ->values();

        return [
            'semesters' => $semesters,
            'overall_series' => $overallSeries,
            'subject_series' => $subjectSeries,
            'summary' => $summary,
            'editable_grades' => $editableGrades,
        ];
    }

    /**
     * Normalize subject identity across grade levels (e.g. UMM-PAI-10, UMM-PAI-11, UMM-PAI-12 -> UMM-PAI)
     * so grade trend charts track the same subject continuously from Class X to XII/XIII.
     *
     * @return array{key: string, name: string, category: string}
     */
    public function canonicalSubjectMeta(Subject $subject): array
    {
        $code = strtoupper((string) $subject->code);
        $strippedCode = preg_replace('/-(10|11|12|13)$/', '', $code) ?: $code;

        $labelOverrides = [
            'UMM-PAI' => 'Pendidikan Agama dan Budi Pekerti',
            'UMM-PKN' => 'Pendidikan Pancasila dan Kewarganegaraan',
            'UMM-BIND' => 'Bahasa Indonesia',
            'UMM-PJOK' => 'Pendidikan Jasmani, Olahraga dan Kesehatan',
            'UMM-SEJ' => 'Sejarah',
            'UMM-SBD' => 'Seni Budaya',
            'UMM-BJER' => 'Bahasa Jerman',
            'UMM-BJEP' => 'Bahasa Jepang',
            'UMM-BSUN' => 'Bahasa Sunda',
            'KEJ-MTK' => 'Matematika',
            'KEJ-BING' => 'Bahasa Inggris',
            'KEJ-INF' => 'Informatika',
            'KEJ-IPAS' => 'Projek IPAS',
        ];

        $name = $labelOverrides[$strippedCode] ?? $subject->name;

        return [
            'key' => $strippedCode,
            'name' => $name,
            'category' => $subject->category ?: 'umum',
        ];
    }
}
