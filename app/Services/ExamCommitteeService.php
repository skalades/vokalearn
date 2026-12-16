<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Major;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamCommitteeService
{
    public function __construct(
        protected AuditService $audit,
    ) {}

    /**
     * Build the centralized ASAS/ASTS exam committee dashboard dataset.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     exams: Collection<int, array<string, mixed>>,
     *     summary: array<string, int>,
     *     majors: Collection<int, Major>,
     *     activeYear: ?AcademicYear,
     *     filters: array<string, mixed>
     * }
     */
    public function buildDashboard(array $filters = []): array
    {
        $activeYear = AcademicYear::where('is_active', true)->first();
        $examType = (string) ($filters['exam_type'] ?? 'asas_asts');
        $majorId = ! empty($filters['major_id']) ? (int) $filters['major_id'] : null;
        $gradeLevel = ! empty($filters['grade_level']) ? (int) $filters['grade_level'] : null;
        $status = (string) ($filters['status'] ?? 'all');
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Exam::with([
            'courseClass.schoolClass.major',
            'courseClass.subject',
            'courseClass.teacher.user',
            'examQuestions.questionBank',
        ]);

        if ($activeYear) {
            $query->whereHas('courseClass', fn ($q) => $q->where('academic_year_id', $activeYear->id));
        }

        if ($examType === 'asas_asts') {
            $query->whereIn('exam_type', ['asts', 'asas', 'pts', 'pas']);
        } elseif ($examType !== 'all') {
            $query->where('exam_type', $examType);
        }

        if ($majorId) {
            $query->whereHas('courseClass.schoolClass', fn ($q) => $q->where('major_id', $majorId));
        }

        if ($gradeLevel) {
            $query->whereHas('courseClass.schoolClass', fn ($q) => $q->where('grade_level', $gradeLevel));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('token', 'like', "%{$search}%")
                    ->orWhereHas('courseClass.subject', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('courseClass.schoolClass', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('courseClass.teacher.user', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        $rawExams = $query
            ->orderByRaw('CASE WHEN start_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('start_at')
            ->orderByDesc('id')
            ->get();

        $examIds = $rawExams->pluck('id')->all();
        $classIds = $rawExams->map(fn (Exam $e) => $e->courseClass?->class_id)->filter()->unique()->values()->all();

        $studentCountsByClass = $classIds !== []
            ? Student::whereIn('current_class_id', $classIds)
                ->where('status', 'aktif')
                ->selectRaw('current_class_id, count(*) as total')
                ->groupBy('current_class_id')
                ->pluck('total', 'current_class_id')
            : collect();

        $attemptsByExam = $examIds !== []
            ? ExamAttempt::whereIn('exam_id', $examIds)
                ->get(['id', 'exam_id', 'student_id', 'status', 'score', 'tab_switch_count', 'needs_manual_grading'])
                ->groupBy('exam_id')
            : collect();

        $now = now();

        $allRows = $rawExams->map(function (Exam $exam) use ($studentCountsByClass, $attemptsByExam, $now) {
            $questions = $exam->examQuestions;
            $questionsCount = $questions->count();
            $approvedCount = $questions->filter(fn ($eq) => $eq->questionBank?->review_status === 'approved')->count();
            $pendingReviewCount = $questionsCount - $approvedCount;

            $readinessStatus = match (true) {
                $questionsCount === 0 => 'empty',
                $pendingReviewCount > 0 => 'needs_review',
                default => 'ready',
            };

            $classId = $exam->courseClass?->class_id;
            $targetStudents = $classId ? (int) ($studentCountsByClass[$classId] ?? 0) : 0;

            /** @var Collection<int, ExamAttempt> $examAttempts */
            $examAttempts = $attemptsByExam->get($exam->id, collect());
            $inProgressCount = $examAttempts->where('status', 'in_progress')->pluck('student_id')->unique()->count();
            $submittedCount = $examAttempts->whereIn('status', ['submitted', 'graded'])->pluck('student_id')->unique()->count();
            $uniqueAttempted = $examAttempts->pluck('student_id')->unique()->count();
            $notStartedCount = max(0, $targetStudents - $uniqueAttempted);
            $flaggedCount = $examAttempts->where('tab_switch_count', '>', 0)->pluck('student_id')->unique()->count();

            $windowState = match (true) {
                ! $exam->is_published => 'closed',
                $exam->start_at && $now->lt($exam->start_at) => 'scheduled',
                $exam->end_at && $now->gt($exam->end_at) => 'ended',
                default => 'open',
            };

            return [
                'exam' => $exam,
                'questions_count' => $questionsCount,
                'approved_questions_count' => $approvedCount,
                'pending_review_count' => $pendingReviewCount,
                'readiness_status' => $readinessStatus,
                'window_state' => $windowState,
                'target_students_count' => $targetStudents,
                'in_progress_count' => $inProgressCount,
                'submitted_count' => $submittedCount,
                'not_started_count' => $notStartedCount,
                'flagged_count' => $flaggedCount,
            ];
        });

        $summary = [
            'total_exams' => $allRows->count(),
            'open_exams' => $allRows->where('window_state', 'open')->count(),
            'ready_exams' => $allRows->where('readiness_status', 'ready')->count(),
            'unready_exams' => $allRows->whereIn('readiness_status', ['empty', 'needs_review'])->count(),
            'active_participants' => (int) $allRows->sum('in_progress_count'),
            'finished_participants' => (int) $allRows->sum('submitted_count'),
        ];

        $filteredRows = $allRows->filter(function (array $row) use ($status) {
            return match ($status) {
                'open' => $row['window_state'] === 'open',
                'scheduled' => $row['window_state'] === 'scheduled',
                'closed' => in_array($row['window_state'], ['closed', 'ended'], true),
                'unready' => in_array($row['readiness_status'], ['empty', 'needs_review'], true),
                default => true,
            };
        })->values();

        return [
            'exams' => $filteredRows,
            'summary' => $summary,
            'majors' => Major::orderBy('name')->get(),
            'activeYear' => $activeYear,
            'filters' => [
                'exam_type' => $examType,
                'major_id' => $majorId,
                'grade_level' => $gradeLevel,
                'status' => $status,
                'search' => $search,
            ],
        ];
    }

    public function togglePublish(Exam $exam): Exam
    {
        return DB::transaction(function () use ($exam) {
            $oldPublished = (bool) $exam->is_published;
            $exam->update(['is_published' => ! $oldPublished]);

            $this->audit->record(
                'committee_exam_publish_toggled',
                $exam,
                ['is_published' => $oldPublished],
                ['is_published' => $exam->is_published],
                $exam->school_id
            );

            return $exam->fresh();
        });
    }

    public function updateToken(Exam $exam, ?string $customToken = null): Exam
    {
        return DB::transaction(function () use ($exam, $customToken) {
            $oldToken = $exam->token;
            $newToken = $customToken !== null && trim($customToken) !== ''
                ? Str::upper(trim($customToken))
                : Str::upper(Str::random(6));

            $exam->update(['token' => $newToken]);

            $this->audit->record(
                'committee_exam_token_updated',
                $exam,
                ['token' => $oldToken],
                ['token' => $newToken],
                $exam->school_id
            );

            return $exam->fresh();
        });
    }

    /**
     * Execute a bulk committee action across selected exams in the current school.
     *
     * @param  array<int, int>  $examIds
     */
    public function bulkAction(array $examIds, string $action, ?string $sharedToken = null): int
    {
        $exams = Exam::whereIn('id', $examIds)->get();
        if ($exams->isEmpty()) {
            return 0;
        }

        $resolvedSharedToken = $action === 'sync_token'
            ? ($sharedToken !== null && trim($sharedToken) !== '' ? Str::upper(trim($sharedToken)) : Str::upper(Str::random(6)))
            : null;

        return DB::transaction(function () use ($exams, $action, $resolvedSharedToken) {
            foreach ($exams as $exam) {
                if ($action === 'publish') {
                    $exam->update(['is_published' => true]);
                } elseif ($action === 'unpublish') {
                    $exam->update(['is_published' => false]);
                } elseif ($action === 'regenerate_tokens') {
                    $exam->update(['token' => Str::upper(Str::random(6))]);
                } elseif ($action === 'sync_token') {
                    $exam->update(['token' => $resolvedSharedToken]);
                }
            }

            $this->audit->record(
                'committee_exam_bulk_action',
                $exams->first(),
                ['exam_ids' => $exams->pluck('id')->all()],
                [
                    'action' => $action,
                    'count' => $exams->count(),
                    'shared_token' => $resolvedSharedToken,
                ],
                $exams->first()->school_id
            );

            return $exams->count();
        });
    }
}
