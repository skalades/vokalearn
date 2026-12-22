<?php

namespace App\Http\Controllers\Teacher;

use App\Exports\QuestionBankTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\QuestionBankImport;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\LearningObjective;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Services\AuditService;
use App\Services\ExamGradingService;
use App\Services\ExamProctorService;
use App\Services\SchoolStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionBankController extends Controller
{
    public function index(Request $request): View
    {
        $teacherId = auth()->user()->teacher?->id;
        $taughtSubjectIds = $this->taughtSubjectIds($teacherId);

        $questions = QuestionBank::with(['subject', 'learningObjective', 'teacher.user'])
            ->whereIn('subject_id', $taughtSubjectIds)
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('question_type'), fn ($q) => $q->where('question_type', $request->input('question_type')))
            ->when($request->filled('grade_level'), fn ($q) => $q->where('grade_level', $request->integer('grade_level')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $exams = $teacherId
            ? Exam::with(['courseClass.schoolClass', 'courseClass.subject'])
                ->withCount('attempts')
                ->whereHas('courseClass', fn ($q) => $q->where('teacher_id', $teacherId)->orWhere('co_teacher_id', $teacherId))
                ->latest()
                ->get()
            : collect();

        return view('teacher.question-bank.index', [
            'questions' => $questions,
            'exams' => $exams,
            'subjects' => Subject::whereIn('id', $taughtSubjectIds)->orderBy('name')->get(),
            'objectives' => LearningObjective::with('subject')->whereIn('subject_id', $taughtSubjectIds)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, SchoolStorageService $storage): RedirectResponse
    {
        $teacher = auth()->user()->teacher;
        if (! $teacher) {
            return back()->with('error', 'Profil guru tidak ditemukan.');
        }

        $data = $this->validateQuestionPayload($request);
        $this->ensureTeachesSubject($teacher->id, (int) $data['subject_id']);

        $mediaPath = null;
        if ($request->hasFile('media')) {
            $mediaPath = $storage->storeFile($request->file('media'), $teacher->school_id, 'question-bank');
        }

        [$options, $correct] = QuestionBank::buildOptionsAndAnswer($data['question_type'], $data, $data['correct_answer'] ?? null);

        QuestionBank::create([
            'subject_id' => $data['subject_id'],
            'learning_objective_id' => $data['learning_objective_id'] ?? null,
            'teacher_id' => $teacher->id,
            'grade_level' => $data['grade_level'],
            'question_type' => $data['question_type'],
            'question_text' => $data['question_text'],
            'code_snippet' => $data['code_snippet'] ?? null,
            'media_path' => $mediaPath,
            'options' => $options,
            'correct_answer' => $correct,
            'points' => $data['points'],
            'review_status' => $request->boolean('needs_review') ? 'draft' : 'approved',
        ]);

        return back()->with('success', 'Soal berhasil ditambahkan ke Bank Soal.');
    }

    public function update(Request $request, QuestionBank $question, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $question);

        $teacher = auth()->user()->teacher;
        $data = $this->validateQuestionPayload($request);

        if ($teacher && auth()->user()->role !== 'admin-sekolah') {
            $this->ensureTeachesSubject($teacher->id, (int) $data['subject_id']);
        }

        $mediaPath = $question->media_path;
        if ($request->boolean('remove_media') && $mediaPath) {
            $storage->deleteFile($mediaPath);
            $mediaPath = null;
        }
        if ($request->hasFile('media')) {
            $newMediaPath = $storage->storeFile($request->file('media'), $question->school_id, 'question-bank');
            if ($mediaPath) {
                $storage->deleteFile($mediaPath);
            }
            $mediaPath = $newMediaPath;
        }

        [$options, $correct] = QuestionBank::buildOptionsAndAnswer($data['question_type'], $data, $data['correct_answer'] ?? null);

        $nextReviewStatus = $request->boolean('needs_review') ? 'draft' : 'approved';
        if ($question->review_status === 'revision' && auth()->user()->role !== 'admin-sekolah') {
            $nextReviewStatus = 'draft';
        }

        $question->update([
            'subject_id' => $data['subject_id'],
            'learning_objective_id' => $data['learning_objective_id'] ?? null,
            'grade_level' => $data['grade_level'],
            'question_type' => $data['question_type'],
            'question_text' => $data['question_text'],
            'code_snippet' => $data['code_snippet'] ?? null,
            'media_path' => $mediaPath,
            'options' => $options,
            'correct_answer' => $correct,
            'points' => $data['points'],
            'review_status' => $nextReviewStatus,
        ]);

        return back()->with('success', 'Soal di Bank Soal berhasil diperbarui.');
    }

    public function destroy(QuestionBank $question, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $question);
        if (ExamQuestion::where('question_bank_id', $question->id)->exists()) {
            return back()->with('error', 'Soal sedang digunakan pada paket ujian CBT sehingga tidak dapat dihapus.');
        }
        $storage->deleteFile($question->media_path);
        $question->delete();

        return back()->with('success', 'Soal dihapus dari Bank Soal.');
    }

    public function downloadImportTemplate(Request $request): BinaryFileResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $isCsv = $format === 'csv';
        $ext = $isCsv ? 'csv' : 'xlsx';
        $writerType = $isCsv ? ExcelWriter::CSV : ExcelWriter::XLSX;
        $gradeLevel = in_array($request->integer('grade_level'), [10, 11, 12, 13], true)
            ? $request->integer('grade_level')
            : 10;

        return Excel::download(
            new QuestionBankTemplateExport($gradeLevel),
            "template-import-bank-soal.{$ext}",
            $writerType
        );
    }

    public function importQuestions(Request $request): RedirectResponse
    {
        $teacher = auth()->user()->teacher;
        if (! $teacher) {
            return back()->with('error', 'Profil guru tidak ditemukan.');
        }

        $data = $request->validate([
            'subject_id' => ['required', $this->tenantExists('subjects')],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
            'needs_review' => ['nullable', 'boolean'],
        ]);

        $subjectId = (int) $data['subject_id'];
        $this->ensureTeachesSubject($teacher->id, $subjectId);

        $taughtIds = $this->taughtSubjectIds($teacher->id)->map(fn ($id) => (int) $id)->all();
        $import = new QuestionBankImport(
            schoolId: (int) $teacher->school_id,
            teacherId: (int) $teacher->id,
            defaultSubjectId: $subjectId,
            defaultGradeLevel: (int) $data['grade_level'],
            needsReview: $request->boolean('needs_review'),
            allowedSubjectIds: $taughtIds,
        );

        Excel::import($import, $request->file('file'));

        if ($import->imported === 0 && $import->errors === []) {
            return back()->with('error', 'Berkas tidak berisi baris soal yang dapat diimpor.');
        }

        $message = "Import Bank Soal selesai: {$import->imported} soal berhasil ditambahkan.";
        if ($import->skipped > 0) {
            $message .= " {$import->skipped} baris dilewati karena tidak valid.";
        }

        $redirect = back()->with($import->imported > 0 ? 'success' : 'error', $message);

        if ($import->errors !== []) {
            $redirect = $redirect->with('import_errors', $import->errors);
        }

        return $redirect;
    }

    /**
     * Resolve distinct subject IDs taught by the given teacher (lead or co-teacher).
     */
    private function taughtSubjectIds(?int $teacherId): Collection
    {
        if (! $teacherId) {
            return collect();
        }

        return CourseClass::where(fn ($q) => $q->where('teacher_id', $teacherId)->orWhere('co_teacher_id', $teacherId))
            ->pluck('subject_id')
            ->unique()
            ->values();
    }

    private function ensureTeachesSubject(int $teacherId, int $subjectId): void
    {
        if (! $this->taughtSubjectIds($teacherId)->contains($subjectId)) {
            abort(403, 'Anda hanya dapat mengelola soal untuk mata pelajaran yang Anda ampu.');
        }
    }

    private function validateQuestionPayload(Request $request): array
    {
        $subjectId = $request->integer('subject_id');

        return $request->validate([
            'subject_id' => ['required', $this->tenantExists('subjects')],
            'learning_objective_id' => ['nullable', Rule::exists('learning_objectives', 'id')->where('subject_id', $subjectId)->where('school_id', auth()->user()->school_id)],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'question_type' => ['required', 'in:pg,pg_kompleks,benar_salah,isian_singkat,esai'],
            'question_text' => ['required', 'string'],
            'code_snippet' => ['nullable', 'string'],
            'media' => ['nullable', 'image', 'max:5120'],
            'option_a' => ['nullable', 'string'],
            'option_b' => ['nullable', 'string'],
            'option_c' => ['nullable', 'string'],
            'option_d' => ['nullable', 'string'],
            'option_e' => ['nullable', 'string'],
            'correct_answer' => ['nullable', 'string'],
            'points' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);
    }

    public function storeExam(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $this->authorize('manage', $courseClass);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'module_id' => ['nullable', Rule::exists('learning_modules', 'id')->where('course_class_id', $courseClass->id)->where('school_id', $courseClass->school_id)],
            'exam_type' => ['required', 'in:kuis,asts,asas,pts,pas,ukk,remedial'],
            'is_makeup' => ['nullable', 'boolean'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:5'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after:start_at'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'token' => ['nullable', 'string', 'alpha_num', 'min:4', 'max:6'],
            'shared_token' => ['nullable', 'boolean'],
            'parallel_course_class_ids' => ['nullable', 'array'],
            'parallel_course_class_ids.*' => ['integer', $this->tenantExists('course_classes')],
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', $this->tenantExists('question_banks')],
        ]);

        $validQuestionIds = QuestionBank::whereIn('id', $data['question_ids'])
            ->where('subject_id', $courseClass->subject_id)
            ->where('review_status', 'approved')
            ->pluck('id')
            ->all();

        if (empty($validQuestionIds)) {
            return back()->with('error', 'Pilih minimal 1 soal berstatus Approved untuk mata pelajaran ini.');
        }

        $targetClasses = collect([$courseClass->loadMissing('schoolClass')]);
        $parallelIds = collect($data['parallel_course_class_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === (int) $courseClass->id)
            ->unique()
            ->values();

        if ($parallelIds->isNotEmpty()) {
            $parallels = CourseClass::with('schoolClass')
                ->whereIn('id', $parallelIds)
                ->where('subject_id', $courseClass->subject_id)
                ->where('academic_year_id', $courseClass->academic_year_id)
                ->get();

            foreach ($parallels as $pcc) {
                $this->authorize('manage', $pcc);
                $targetClasses->push($pcc);
            }
        }

        $customToken = ! empty($data['token']) ? Str::upper(trim($data['token'])) : null;
        $sharedToken = $request->boolean('shared_token');
        $sharedRandomToken = $sharedToken ? ($customToken ?? Str::upper(Str::random(6))) : null;

        $createdExams = DB::transaction(function () use ($request, $data, $courseClass, $targetClasses, $validQuestionIds, $customToken, $sharedToken, $sharedRandomToken) {
            $created = [];
            foreach ($targetClasses as $cc) {
                $isPrimary = (int) $cc->id === (int) $courseClass->id;
                $token = $sharedToken
                    ? $sharedRandomToken
                    : ($isPrimary && $customToken ? $customToken : Str::upper(Str::random(6)));

                $exam = Exam::create([
                    'course_class_id' => $cc->id,
                    'module_id' => $isPrimary ? ($data['module_id'] ?? null) : null,
                    'title' => $data['title'],
                    'exam_type' => $data['exam_type'],
                    'is_makeup' => $request->boolean('is_makeup'),
                    'token' => $token,
                    'duration_minutes' => $data['duration_minutes'],
                    'start_at' => $data['start_at'] ?? now()->subMinute(),
                    'end_at' => $data['end_at'] ?? now()->addDays(14),
                    'shuffle_questions' => $request->boolean('shuffle_questions'),
                    'shuffle_options' => $request->boolean('shuffle_options'),
                    'max_attempts' => $data['max_attempts'],
                    'is_published' => true,
                ]);

                foreach (array_values($validQuestionIds) as $idx => $qid) {
                    ExamQuestion::create([
                        'exam_id' => $exam->id,
                        'question_bank_id' => $qid,
                        'order_index' => $idx + 1,
                    ]);
                }

                $created[] = [
                    'exam' => $exam,
                    'class_name' => $cc->schoolClass?->name ?? "Kelas #{$cc->id}",
                ];
            }

            return $created;
        });

        if (count($createdExams) === 1) {
            $only = $createdExams[0]['exam'];

            return back()->with('success', "Ujian CBT \"{$only->title}\" dibuat dengan Token: {$only->token}");
        }

        $summary = collect($createdExams)
            ->map(fn ($item) => "{$item['class_name']}: {$item['exam']->token}")
            ->implode(', ');

        return back()->with('success', "Ujian CBT \"{$data['title']}\" diterbitkan ke ".count($createdExams)." kelas paralel ({$summary}).");
    }

    public function updateExam(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorize('manage', $exam->courseClass);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'module_id' => ['nullable', Rule::exists('learning_modules', 'id')->where('course_class_id', $exam->course_class_id)->where('school_id', $exam->school_id)],
            'exam_type' => ['required', 'in:kuis,asts,asas,pts,pas,ukk,remedial'],
            'is_makeup' => ['nullable', 'boolean'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:5'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after:start_at'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
        ]);

        $exam->update([
            'title' => $data['title'],
            'module_id' => $data['module_id'] ?? null,
            'exam_type' => $data['exam_type'],
            'is_makeup' => $request->boolean('is_makeup', false),
            'duration_minutes' => $data['duration_minutes'],
            'max_attempts' => $data['max_attempts'],
            'start_at' => $data['start_at'] ?? null,
            'end_at' => $data['end_at'] ?? null,
            'shuffle_questions' => $request->boolean('shuffle_questions', $exam->shuffle_questions),
            'shuffle_options' => $request->boolean('shuffle_options', $exam->shuffle_options),
        ]);

        return back()->with('success', "Pengaturan ujian CBT \"{$exam->title}\" berhasil diperbarui.");
    }

    public function destroyExam(Exam $exam): RedirectResponse
    {
        $this->authorize('manage', $exam->courseClass);
        if ($exam->attempts()->exists()) {
            return back()->with('error', 'Ujian CBT sudah memiliki riwayat pengerjaan siswa. Gunakan tombol Tutup Ujian agar histori nilai tetap utuh.');
        }
        $title = $exam->title;
        $exam->delete();

        return back()->with('success', "Ujian CBT \"{$title}\" berhasil dihapus.");
    }

    public function updateExamToken(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorize('manage', $exam->courseClass);

        if ($request->boolean('regenerate')) {
            $newToken = Str::upper(Str::random(6));
        } else {
            $data = $request->validate([
                'token' => ['required', 'string', 'alpha_num', 'min:4', 'max:6'],
            ]);
            $newToken = Str::upper(trim($data['token']));
        }

        $oldToken = $exam->token;
        $exam->update(['token' => $newToken]);
        app(AuditService::class)->record(
            action: 'exam.token_updated',
            model: $exam,
            oldValues: ['token' => $oldToken],
            newValues: ['token' => $newToken],
            schoolId: $exam->school_id
        );

        return back()->with('success', "Token CBT \"{$exam->title}\" diperbarui menjadi: {$newToken}");
    }

    public function toggleExamPublish(Exam $exam): RedirectResponse
    {
        $this->authorize('manage', $exam->courseClass);
        $oldState = $exam->is_published;
        $exam->update(['is_published' => ! $exam->is_published]);
        app(AuditService::class)->record(
            action: 'exam.publish_toggled',
            model: $exam,
            oldValues: ['is_published' => $oldState],
            newValues: ['is_published' => $exam->is_published],
            schoolId: $exam->school_id
        );

        return back()->with('success', $exam->is_published ? "Ujian \"{$exam->title}\" dibuka untuk siswa." : "Ujian \"{$exam->title}\" disembunyikan dari siswa.");
    }

    public function gradeEssayAttempt(Request $request, ExamAttempt $attempt, ExamGradingService $grading): RedirectResponse
    {
        $this->authorize('manage', $attempt->exam->courseClass);

        $data = $request->validate([
            'essay_scores' => ['nullable', 'array'],
            'essay_scores.*' => ['numeric', 'min:0'],
            'final_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        if (! empty($data['essay_scores'])) {
            $grading->gradeEssayScores($attempt, $data['essay_scores']);
        } elseif (isset($data['final_score'])) {
            $attempt->update([
                'score' => $data['final_score'],
                'needs_manual_grading' => false,
                'status' => 'graded',
            ]);
            $grading->evaluateRemedial($attempt->exam, $attempt->student_id, (float) $data['final_score']);
        } else {
            return back()->with('error', 'Masukkan skor esai atau nilai akhir terlebih dahulu.');
        }

        return back()->with('success', 'Nilai ujian CBT (termasuk esai) berhasil difinalisasi.');
    }

    public function monitorExam(Exam $exam): View
    {
        $this->authorize('manage', $exam->courseClass);
        $exam->load(['courseClass.schoolClass', 'courseClass.subject']);

        return view('teacher.exams.monitor', compact('exam'));
    }

    public function exportExamResults(Request $request, Exam $exam, ExamProctorService $proctor): BinaryFileResponse
    {
        $this->authorize('manage', $exam->courseClass);

        return $proctor->downloadResultsExport($exam, (string) $request->query('format', 'xlsx'));
    }
}
