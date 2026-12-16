<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\Discussion;
use App\Models\LearningMaterial;
use App\Models\LibraryResource;
use App\Models\MaterialProgress;
use App\Models\RemedialRecord;
use App\Services\SchoolStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $student = auth()->user()->student()->with(['major', 'currentClass'])->firstOrFail();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $courses = $student->current_class_id && ! $student->isAlumni()
            ? CourseClass::with(['subject', 'teacher.user', 'modules.materials:id,module_id'])
                ->withCount('modules')
                ->where('class_id', $student->current_class_id)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get()
            : collect();

        $completedMaterialIds = MaterialProgress::where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->pluck('material_id')
            ->all();

        $courseIds = $courses->pluck('id');

        $assignments = Assignment::with(['module.courseClass.subject'])
            ->whereHas('module', fn ($q) => $q->whereIn('course_class_id', $courseIds))
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')
            ->latest('id')
            ->get();

        $assignmentSubmissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        $discussions = Discussion::with(['user', 'courseClass.subject', 'module'])
            ->withCount('replies')
            ->whereIn('course_class_id', $courseIds)
            ->whereNull('parent_id')
            ->latest('id')
            ->limit(25)
            ->get();

        $libraryResources = LibraryResource::with('major')
            ->where(fn ($q) => $q->whereNull('major_id')->orWhere('major_id', $student->major_id))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->when($request->filled('grade_level'), fn ($q) => $q->where(fn ($g) => $g->whereNull('grade_level')->orWhere('grade_level', $request->integer('grade_level'))))
            ->when($request->filled('lib_q'), fn ($q) => $q->where('title', 'like', '%'.trim((string) $request->input('lib_q')).'%'))
            ->latest()
            ->paginate(12, ['*'], 'lib_page')
            ->withQueryString();

        return view('student.courses.index', compact(
            'student',
            'courses',
            'completedMaterialIds',
            'assignments',
            'assignmentSubmissions',
            'discussions',
            'libraryResources'
        ));
    }

    public function show(CourseClass $courseClass): View
    {
        $this->authorize('viewAsStudent', $courseClass);
        $student = auth()->user()->student;
        $courseClass->load([
            'subject',
            'teacher.user',
            'modules.learningObjective',
            'modules.materials',
            'modules.assignments',
            'discussions.user',
            'discussions.module',
            'discussions.replies.user',
        ]);

        $completedMaterialIds = MaterialProgress::where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->pluck('material_id')
            ->all();

        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $courseClass->modules->flatMap->assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        $remedials = RemedialRecord::with(['learningObjective', 'remedialAssignment', 'remedialExam'])
            ->where('course_class_id', $courseClass->id)
            ->where('student_id', $student->id)
            ->whereIn('status', ['perlu_remedial', 'sedang_remedial'])
            ->get();

        return view('student.courses.show', compact('student', 'courseClass', 'completedMaterialIds', 'submissions', 'remedials'));
    }

    public function completeMaterial(LearningMaterial $material): RedirectResponse
    {
        $courseClass = $material->module->courseClass;
        $this->authorize('viewAsStudent', $courseClass);

        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        if (! $material->module->isUnlockedFor($student)) {
            return back()->with('error', 'Modul ini masih terkunci. Selesaikan modul sebelumnya terlebih dahulu.');
        }

        MaterialProgress::updateOrCreate(
            ['material_id' => $material->id, 'student_id' => $student->id],
            ['school_id' => $student->school_id, 'completed_at' => now()]
        );

        return back()->with('success', "Materi \"{$material->title}\" ditandai selesai.");
    }

    public function submitAssignment(Request $request, Assignment $assignment, SchoolStorageService $storage): RedirectResponse
    {
        $courseClass = $assignment->module->courseClass;
        $this->authorize('viewAsStudent', $courseClass);

        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        if (! $assignment->module->isUnlockedFor($student)) {
            return back()->with('error', 'Modul tugas ini masih terkunci.');
        }

        if ($assignment->isPastDue() && ! $assignment->allow_late) {
            return back()->with('error', 'Batas waktu pengumpulan tugas sudah berakhir.');
        }

        $data = $request->validate([
            'submission_text' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,csv,zip,rar,jpg,jpeg,png,webp,mp4,webm', 'max:25600'],
        ]);

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $storage->storeFile($request->file('file'), $student->school_id, 'submissions');
            if ($existing?->file_path) {
                $storage->deleteFile($existing->file_path);
            }
        }

        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            [
                'school_id' => $student->school_id,
                'submission_text' => $data['submission_text'] ?? $existing?->submission_text,
                'notes' => $data['notes'] ?? $existing?->notes,
                'file_path' => $filePath ?? $existing?->file_path,
                'submitted_at' => now(),
            ]
        );

        return back()->with('success', 'Tugas berhasil dikumpulkan.');
    }

    public function storeDiscussion(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $this->authorize('viewAsStudent', $courseClass);
        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        $data = $request->validate([
            'body' => ['required', 'string'],
            'parent_id' => ['nullable', Rule::exists('discussions', 'id')->where('course_class_id', $courseClass->id)->where('school_id', $courseClass->school_id)],
            'module_id' => ['nullable', Rule::exists('learning_modules', 'id')->where('course_class_id', $courseClass->id)->where('school_id', $courseClass->school_id)],
        ]);

        Discussion::create([
            'course_class_id' => $courseClass->id,
            'module_id' => $data['module_id'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'user_id' => auth()->id(),
            'body' => $data['body'],
        ]);

        return back()->with('success', 'Pertanyaan/komentar terkirim.');
    }
}
