<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\ExamAttempt;
use App\Models\RemedialRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $teacher = auth()->user()->teacher;
        $academicYears = AcademicYear::chronologicalDesc()->get();
        $activeYear = $request->filled('academic_year_id')
            ? ($academicYears->firstWhere('id', $request->integer('academic_year_id')) ?? $academicYears->firstWhere('is_active', true))
            : $academicYears->firstWhere('is_active', true);

        $courseClasses = collect();
        if ($teacher) {
            $courseClasses = CourseClass::with(['schoolClass.major', 'subject', 'schedules.startSlot', 'schedules.endSlot'])
                ->withCount(['modules', 'exams', 'sessions'])
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->where(fn ($q) => $q->where('teacher_id', $teacher->id)->orWhere('co_teacher_id', $teacher->id))
                ->get();
        }

        $courseIds = $courseClasses->pluck('id');

        $pendingSubmissions = AssignmentSubmission::whereNull('graded_at')
            ->whereHas('assignment.module', fn ($q) => $q->whereIn('course_class_id', $courseIds))
            ->count();

        $pendingEssays = ExamAttempt::where('needs_manual_grading', true)
            ->where('status', 'submitted')
            ->whereHas('exam', fn ($q) => $q->whereIn('course_class_id', $courseIds))
            ->count();

        $activeRemedials = RemedialRecord::whereIn('course_class_id', $courseIds)
            ->where('status', 'perlu_remedial')
            ->count();

        return view('teacher.dashboard', compact('courseClasses', 'activeYear', 'academicYears', 'pendingSubmissions', 'pendingEssays', 'activeRemedials'));
    }
}
