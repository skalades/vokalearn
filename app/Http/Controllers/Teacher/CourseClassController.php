<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Jobs\RecalculateCourseGradesJob;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\Discussion;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\LearningObjective;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Services\AuditService;
use App\Services\GradeCalculationService;
use App\Services\SchoolStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseClassController extends Controller
{
    public function show(CourseClass $courseClass): View
    {
        $this->authorize('manage', $courseClass);

        $courseClass->load([
            'schoolClass.major',
            'subject',
            'teacher.user',
            'coTeacher.user',
            'modules.learningObjective',
            'modules.materials',
            'modules.assignments.submissions.student.user',
            'exams.attempts.student.user',
            'sessions.attendances',
            'discussions.user',
            'discussions.module',
            'discussions.replies.user',
        ]);

        $students = Student::with('user')
            ->where('current_class_id', $courseClass->class_id)
            ->where('status', 'aktif')
            ->get();

        $objectives = LearningObjective::where('subject_id', $courseClass->subject_id)->get();
        $finalGrades = SubjectFinalGrade::with('student.user')
            ->where('course_class_id', $courseClass->id)
            ->where('academic_year_id', $courseClass->academic_year_id)
            ->get();

        $remedials = RemedialRecord::with(['student.user', 'learningObjective', 'remedialAssignment', 'remedialExam'])
            ->where('course_class_id', $courseClass->id)
            ->get();

        $remedialAssignments = $courseClass->modules->flatMap->assignments->where('is_remedial', true)->values();
        $remedialExams = $courseClass->exams->where('exam_type', 'remedial')->values();

        $availableQuestions = QuestionBank::where('subject_id', $courseClass->subject_id)
            ->where('grade_level', $courseClass->schoolClass->grade_level)
            ->where('review_status', 'approved')
            ->orderByDesc('id')
            ->get();

        $teacherId = auth()->user()->teacher?->id;
        $parallelCourseClasses = CourseClass::with('schoolClass')
            ->where('academic_year_id', $courseClass->academic_year_id)
            ->where('subject_id', $courseClass->subject_id)
            ->where('id', '!=', $courseClass->id)
            ->when($teacherId, fn ($q) => $q->where(fn ($sub) => $sub->where('teacher_id', $teacherId)->orWhere('co_teacher_id', $teacherId)))
            ->get();

        return view('teacher.courses.show', compact(
            'courseClass',
            'students',
            'objectives',
            'finalGrades',
            'remedials',
            'remedialAssignments',
            'remedialExams',
            'availableQuestions',
            'parallelCourseClasses'
        ));
    }

    public function storeModule(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $this->authorize('manage', $courseClass);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'learning_objective_id' => ['nullable', Rule::exists('learning_objectives', 'id')->where('school_id', $courseClass->school_id)->where('subject_id', $courseClass->subject_id)],
            'order_index' => ['required', 'integer', 'min:1'],
            'is_sequential' => ['nullable', 'boolean'],
        ]);

        LearningModule::create([
            'course_class_id' => $courseClass->id,
            'learning_objective_id' => $data['learning_objective_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'order_index' => $data['order_index'],
            'is_sequential' => $request->boolean('is_sequential'),
            'is_published' => true,
        ]);

        return back()->with('success', 'Bab/Modul pembelajaran ditambahkan.');
    }

    public function updateModule(Request $request, LearningModule $module): RedirectResponse
    {
        $this->authorize('manage', $module->courseClass);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'learning_objective_id' => ['nullable', Rule::exists('learning_objectives', 'id')->where('school_id', $module->school_id)->where('subject_id', $module->courseClass->subject_id)],
            'order_index' => ['required', 'integer', 'min:1'],
            'is_sequential' => ['nullable', 'boolean'],
        ]);

        $module->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'learning_objective_id' => $data['learning_objective_id'] ?? null,
            'order_index' => $data['order_index'],
            'is_sequential' => $request->boolean('is_sequential'),
        ]);

        return back()->with('success', 'Bab/Modul berhasil diperbarui.');
    }

    public function destroyModule(LearningModule $module, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $module->courseClass);

        $hasGradedSubmissions = AssignmentSubmission::whereNotNull('final_score')
            ->whereHas('assignment', fn ($q) => $q->where('module_id', $module->id))
            ->exists();
        $hasExamAttempts = $module->exams()->whereHas('attempts')->exists();

        if ($hasGradedSubmissions || $hasExamAttempts) {
            return back()->with('error', 'Bab/Modul sudah memiliki nilai tugas atau riwayat pengerjaan ujian siswa sehingga tidak dapat dihapus.');
        }

        $module->loadMissing(['materials', 'assignments.submissions']);
        foreach ($module->materials as $material) {
            $storage->deleteFile($material->file_path);
        }
        foreach ($module->assignments as $assignment) {
            foreach ($assignment->submissions as $sub) {
                $storage->deleteFile($sub->file_path);
            }
        }

        $module->delete();

        return back()->with('success', 'Bab/Modul berhasil dihapus.');
    }

    public function destroyMaterial(LearningMaterial $material, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $material->module->courseClass);
        $storage->deleteFile($material->file_path);
        $material->delete();

        return back()->with('success', 'Sub-materi berhasil dihapus.');
    }

    public function destroyAssignment(Assignment $assignment, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $assignment->module->courseClass);

        if ($assignment->submissions()->whereNotNull('final_score')->exists()) {
            return back()->with('error', 'Tugas sudah memiliki nilai siswa sehingga tidak dapat dihapus.');
        }

        foreach ($assignment->submissions()->whereNotNull('file_path')->get(['id', 'file_path']) as $sub) {
            $storage->deleteFile($sub->file_path);
        }

        $assignment->delete();

        return back()->with('success', 'Tugas berhasil dihapus.');
    }

    public function storeMaterial(Request $request, LearningModule $module, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $module->courseClass);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content_type' => ['required', 'in:text,pdf,slide,video,link'],
            'body' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url:http,https'],
            'external_url' => ['nullable', 'url:http,https'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,jpg,jpeg,png,webp,mp4', 'max:20480'],
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $storage->storeFile($request->file('file'), $module->school_id, 'materials');
        }

        LearningMaterial::create([
            'module_id' => $module->id,
            'title' => $data['title'],
            'content_type' => $data['content_type'],
            'body' => $data['body'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'external_url' => $data['external_url'] ?? null,
            'file_path' => $filePath,
            'order_index' => $module->materials()->count() + 1,
        ]);

        return back()->with('success', 'Sub-materi berhasil ditambahkan.');
    }

    public function updateMaterial(Request $request, LearningMaterial $material, SchoolStorageService $storage): RedirectResponse
    {
        $this->authorize('manage', $material->module->courseClass);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content_type' => ['required', 'in:text,pdf,slide,video,link'],
            'body' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url:http,https'],
            'external_url' => ['nullable', 'url:http,https'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,jpg,jpeg,png,webp,mp4', 'max:20480'],
        ]);

        $filePath = $material->file_path;
        if ($request->hasFile('file')) {
            $newFilePath = $storage->storeFile($request->file('file'), $material->school_id, 'materials');
            $storage->deleteFile($material->file_path);
            $filePath = $newFilePath;
        }

        $material->update([
            'title' => $data['title'],
            'content_type' => $data['content_type'],
            'body' => $data['body'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'external_url' => $data['external_url'] ?? null,
            'file_path' => $filePath,
        ]);

        return back()->with('success', 'Sub-materi berhasil diperbarui.');
    }

    public function updateAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->authorize('manage', $assignment->module->courseClass);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['nullable', 'string'],
            'type' => ['required', 'in:teori,praktik'],
            'due_at' => ['nullable', 'date'],
            'allow_late' => ['nullable', 'boolean'],
            'late_penalty_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_remedial' => ['nullable', 'boolean'],
            'rubric_criteria' => ['nullable', 'string'],
        ]);

        $rubric = $assignment->rubric_schema;
        if ($data['type'] === 'praktik') {
            $lines = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['rubric_criteria'] ?? '')))));
            if (! empty($lines)) {
                $weight = round(100 / count($lines), 2);
                $rubric = array_map(fn ($c) => ['criterion' => $c, 'weight' => $weight], $lines);
            } elseif (empty($rubric)) {
                $lines = ['Persiapan Alat & Bahan', 'Keselamatan Kerja (K3)', 'Proses Kerja', 'Hasil Akhir'];
                $rubric = array_map(fn ($c) => ['criterion' => $c, 'weight' => 25], $lines);
            }
        } else {
            $rubric = null;
        }

        $assignment->update([
            'title' => $data['title'],
            'instructions' => $data['instructions'] ?? null,
            'type' => $data['type'],
            'rubric_schema' => $rubric,
            'due_at' => $data['due_at'] ?? null,
            'allow_late' => $request->boolean('allow_late', true),
            'late_penalty_percent' => $data['late_penalty_percent'] ?? 0,
            'is_remedial' => $request->boolean('is_remedial'),
        ]);

        return back()->with('success', "Tugas {$data['title']} berhasil diperbarui.");
    }

    public function storeAssignment(Request $request, LearningModule $module): RedirectResponse
    {
        $this->authorize('manage', $module->courseClass);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['nullable', 'string'],
            'type' => ['required', 'in:teori,praktik'],
            'due_at' => ['nullable', 'date'],
            'allow_late' => ['nullable', 'boolean'],
            'late_penalty_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_remedial' => ['nullable', 'boolean'],
            'rubric_criteria' => ['nullable', 'string'],
        ]);

        $rubric = null;
        if ($data['type'] === 'praktik') {
            $lines = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['rubric_criteria'] ?? '')))));
            if (empty($lines)) {
                $lines = ['Persiapan Alat & Bahan', 'Keselamatan Kerja (K3)', 'Proses Kerja', 'Hasil Akhir'];
            }
            $weight = round(100 / count($lines), 2);
            $rubric = array_map(fn ($c) => ['criterion' => $c, 'weight' => $weight], $lines);
        }

        Assignment::create([
            'module_id' => $module->id,
            'learning_objective_id' => $module->learning_objective_id,
            'title' => $data['title'],
            'instructions' => $data['instructions'] ?? null,
            'type' => $data['type'],
            'rubric_schema' => $rubric,
            'due_at' => $data['due_at'] ?? null,
            'allow_late' => $request->boolean('allow_late', true),
            'late_penalty_percent' => $data['late_penalty_percent'] ?? 0,
            'is_remedial' => $request->boolean('is_remedial'),
        ]);

        return back()->with('success', "Tugas {$data['type']} berhasil dibuat.");
    }

    public function gradeSubmission(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $this->authorize('manage', $submission->assignment->module->courseClass);
        $data = $request->validate([
            'final_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rubric_scores' => ['nullable', 'array'],
            'teacher_feedback' => ['nullable', 'string'],
            'is_portfolio' => ['nullable', 'boolean'],
            'portfolio_title' => ['nullable', 'string', 'max:180'],
        ]);

        $assignment = $submission->assignment()->with('module.courseClass.subject')->first();
        $rubricScores = $data['rubric_scores'] ?? null;
        $finalScore = $data['final_score'] ?? null;

        if (is_array($rubricScores) && count($rubricScores) > 0) {
            $schema = is_array($assignment->rubric_schema) ? $assignment->rubric_schema : [];
            $weightMap = [];
            foreach ($schema as $criterion) {
                if (is_array($criterion)) {
                    $key = (string) ($criterion['aspect'] ?? $criterion['criterion'] ?? '');
                    if ($key !== '') {
                        $weightMap[$key] = (float) ($criterion['weight'] ?? 0);
                    }
                }
            }

            $weightedSum = 0.0;
            $appliedWeight = 0.0;
            foreach ($rubricScores as $aspectKey => $rawVal) {
                $w = $weightMap[(string) $aspectKey] ?? 0.0;
                if ($w > 0) {
                    $weightedSum += ((float) $rawVal) * $w;
                    $appliedWeight += $w;
                }
            }

            $finalScore = $appliedWeight > 0
                ? round($weightedSum / $appliedWeight, 2)
                : round(array_sum(array_map('floatval', $rubricScores)) / count($rubricScores), 2);
        }

        $finalScore = (float) ($finalScore ?? 0);

        if ($assignment->due_at && $submission->submitted_at && $submission->submitted_at->gt($assignment->due_at) && $assignment->late_penalty_percent > 0) {
            $finalScore = max(0, round($finalScore * (1 - ($assignment->late_penalty_percent / 100)), 2));
        }

        $submission->update([
            'rubric_scores' => $rubricScores,
            'final_score' => $finalScore,
            'teacher_feedback' => $data['teacher_feedback'] ?? null,
            'is_portfolio' => $request->boolean('is_portfolio'),
            'portfolio_title' => ($data['portfolio_title'] ?? null) ?: $assignment->title,
            'graded_at' => now(),
            'graded_by' => auth()->id(),
        ]);

        // Auto-evaluate KKTP remedial
        $this->syncAssignmentRemedial($assignment, $submission->student_id, $finalScore);

        return back()->with('success', 'Nilai tugas siswa tersimpan.');
    }

    public function bulkGradeSubmissions(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->authorize('manage', $assignment->module->courseClass);
        $data = $request->validate([
            'bulk_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'bulk_feedback' => ['nullable', 'string'],
            'submission_ids' => ['required', 'array', 'min:1'],
            'submission_ids.*' => ['integer', Rule::exists('assignment_submissions', 'id')->where('assignment_id', $assignment->id)->where('school_id', $assignment->school_id)],
        ]);

        $assignment->load('module.courseClass.subject');
        $count = 0;

        DB::transaction(function () use ($data, $assignment, &$count) {
            $submissions = AssignmentSubmission::where('assignment_id', $assignment->id)
                ->whereIn('id', $data['submission_ids'])
                ->get();

            foreach ($submissions as $sub) {
                $score = (float) $data['bulk_score'];
                if ($assignment->due_at && $sub->submitted_at && $sub->submitted_at->gt($assignment->due_at) && $assignment->late_penalty_percent > 0) {
                    $score = max(0, round($score * (1 - ($assignment->late_penalty_percent / 100)), 2));
                }

                $sub->update([
                    'final_score' => $score,
                    'teacher_feedback' => $data['bulk_feedback'] ?: $sub->teacher_feedback,
                    'graded_at' => now(),
                    'graded_by' => auth()->id(),
                ]);

                $this->syncAssignmentRemedial($assignment, $sub->student_id, $score);
                $count++;
            }
        });

        return back()->with('success', "Bulk grading selesai untuk {$count} pengumpulan tugas.");
    }

    protected function syncAssignmentRemedial(Assignment $assignment, int $studentId, float $finalScore): void
    {
        $courseClass = $assignment->module->courseClass;
        $kktp = (float) $courseClass->subject->kktp;

        if ($assignment->is_remedial) {
            $remedials = RemedialRecord::where('course_class_id', $courseClass->id)
                ->where('student_id', $studentId)
                ->whereIn('status', ['perlu_remedial', 'sedang_remedial'])
                ->where(function ($q) use ($assignment) {
                    $q->where('remedial_assignment_id', $assignment->id)
                        ->orWhereNull('remedial_assignment_id');
                })
                ->get();

            foreach ($remedials as $rem) {
                $rem->update([
                    'remedial_assignment_id' => $rem->remedial_assignment_id ?: $assignment->id,
                    'remedial_score' => $finalScore,
                    'status' => $finalScore >= $kktp ? 'tuntas' : 'perlu_remedial',
                ]);
            }

            return;
        }

        if ($finalScore < $kktp) {
            RemedialRecord::updateOrCreate(
                [
                    'school_id' => $courseClass->school_id,
                    'course_class_id' => $courseClass->id,
                    'student_id' => $studentId,
                    'source_type' => 'assignment',
                    'source_id' => $assignment->id,
                ],
                [
                    'learning_objective_id' => $assignment->learning_objective_id,
                    'initial_score' => $finalScore,
                    'kktp' => $kktp,
                    'status' => 'perlu_remedial',
                ]
            );
        } else {
            RemedialRecord::where('course_class_id', $courseClass->id)
                ->where('student_id', $studentId)
                ->where('source_type', 'assignment')
                ->where('source_id', $assignment->id)
                ->update(['status' => 'tuntas', 'remedial_score' => $finalScore]);
        }
    }

    public function storeDiscussion(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $this->authorize('manage', $courseClass);
        $data = $request->validate([
            'body' => ['required', 'string'],
            'parent_id' => ['nullable', Rule::exists('discussions', 'id')->where('course_class_id', $courseClass->id)->where('school_id', $courseClass->school_id)],
            'module_id' => ['nullable', Rule::exists('learning_modules', 'id')->where('course_class_id', $courseClass->id)->where('school_id', $courseClass->school_id)],
        ]);

        Discussion::create([
            'course_class_id' => $courseClass->id,
            'module_id' => $data['module_id'] ?? null,
            'user_id' => auth()->id(),
            'parent_id' => $data['parent_id'] ?? null,
            'body' => $data['body'],
        ]);

        return back()->with('success', 'Pesan diskusi diposting.');
    }

    public function recalculateGrades(CourseClass $courseClass, GradeCalculationService $calc): RedirectResponse
    {
        $this->authorize('manage', $courseClass);
        $activeCount = Student::where('current_class_id', $courseClass->class_id)->where('status', 'aktif')->count();
        if ($activeCount > 50) {
            RecalculateCourseGradesJob::dispatch($courseClass->id, $courseClass->school_id);

            return back()->with('success', "Kalkulasi nilai {$activeCount} siswa dijadwalkan di antrean latar belakang.");
        }

        $count = $calc->recalculateForCourseClass($courseClass);

        return back()->with('success', "Nilai akhir bobot dihitung ulang untuk {$count} siswa.");
    }

    public function lockGrades(CourseClass $courseClass, GradeCalculationService $calc): RedirectResponse
    {
        $this->authorize('manage', $courseClass);
        $calc->recalculateForCourseClass($courseClass);
        $count = $calc->lockCourseGrades($courseClass, auth()->id());

        return back()->with('success', "{$count} nilai mapel berhasil dikunci dan disetor ke Wali Kelas.");
    }

    public function updateWeights(Request $request, CourseClass $courseClass, AuditService $audit): RedirectResponse
    {
        $this->authorize('manage', $courseClass);

        if ($request->filled('preset')) {
            $presetKey = (string) $request->input('preset');
            $presetWeights = config("vokalearn.grading_weight_presets.{$presetKey}.weights");
            if (! is_array($presetWeights)) {
                return back()->with('error', 'Preset bobot penilaian tidak ditemukan.');
            }
            $data = $presetWeights;
        } else {
            $data = $request->validate([
                'formative' => ['required', 'integer', 'min:0', 'max:100'],
                'summative' => ['required', 'integer', 'min:0', 'max:100'],
                'pts' => ['required', 'integer', 'min:0', 'max:100'],
                'pas' => ['required', 'integer', 'min:0', 'max:100'],
                'attendance' => ['required', 'integer', 'min:0', 'max:100'],
            ]);
        }

        $total = array_sum($data);
        if ($total !== 100) {
            return back()->with('error', "Total bobot penilaian harus 100% (saat ini {$total}%).");
        }

        $old = $courseClass->resolvedWeights();
        $courseClass->update(['grading_weights' => $data]);

        $audit->record('grades.weights_updated', $courseClass, $old, $data, $courseClass->school_id);

        return back()->with('success', 'Bobot penilaian kelas berhasil diperbarui.');
    }

    public function overrideGrade(Request $request, SubjectFinalGrade $finalGrade, AuditService $audit): RedirectResponse
    {
        $this->authorize('manage', $finalGrade->courseClass);
        if ($finalGrade->status !== 'locked') {
            return back()->with('error', 'Hanya nilai berstatus terkunci (locked) yang dapat di-override.');
        }

        $data = $request->validate([
            'numeric_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'competency_description' => ['nullable', 'string'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $oldValues = [
            'numeric_score' => $finalGrade->numeric_score,
            'competency_description' => $finalGrade->competency_description,
            'status' => $finalGrade->status,
        ];

        $updates = [
            'numeric_score' => $data['numeric_score'],
            'competency_description' => ! empty($data['competency_description']) ? $data['competency_description'] : $finalGrade->competency_description,
        ];
        if (! empty($data['competency_description'])) {
            $updates['competency_strength'] = null;
            $updates['competency_guidance'] = null;
        }

        $finalGrade->update($updates);

        ReportCard::where('student_id', $finalGrade->student_id)
            ->where('academic_year_id', $finalGrade->academic_year_id)
            ->whereNotNull('pdf_path')
            ->update(['pdf_path' => null]);

        $audit->record(
            action: 'grades.locked_overridden',
            model: $finalGrade,
            oldValues: $oldValues,
            newValues: [
                'numeric_score' => $finalGrade->numeric_score,
                'competency_description' => $finalGrade->competency_description,
                'reason' => $data['reason'],
            ],
            schoolId: $finalGrade->school_id
        );

        return back()->with('success', 'Perubahan nilai terkunci disimpan dan dicatat ke Audit Log.');
    }

    public function assignRemedial(Request $request, RemedialRecord $remedial): RedirectResponse
    {
        $this->authorize('manage', $remedial->courseClass);
        $moduleIds = $remedial->courseClass->modules()->pluck('id');
        $data = $request->validate([
            'remedial_assignment_id' => ['nullable', Rule::exists('assignments', 'id')->whereIn('module_id', $moduleIds)->where('school_id', $remedial->school_id)],
            'remedial_exam_id' => ['nullable', Rule::exists('exams', 'id')->where('course_class_id', $remedial->course_class_id)->where('school_id', $remedial->school_id)],
        ]);

        $remedial->update([
            'remedial_assignment_id' => $data['remedial_assignment_id'] ?? null,
            'remedial_exam_id' => $data['remedial_exam_id'] ?? null,
            'status' => ($data['remedial_assignment_id'] || $data['remedial_exam_id']) ? 'sedang_remedial' : 'perlu_remedial',
        ]);

        return back()->with('success', 'Materi/penugasan remedial berhasil ditautkan ke siswa.');
    }
}
