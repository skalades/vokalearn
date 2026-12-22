<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSchedule;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\MaterialProgress;
use App\Models\RemedialRecord;
use App\Models\SchoolAttendance;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $student = auth()->user()->student()->with(['major', 'currentClass'])->firstOrFail();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $todayAttendance = SchoolAttendance::where('student_id', $student->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        $dayOfWeek = now()->dayOfWeekIso;
        $todaySchedules = collect();
        $courses = collect();

        if ($student->current_class_id && ! $student->isAlumni()) {
            $courses = CourseClass::with([
                'subject',
                'teacher.user',
                'modules' => fn ($q) => $q->where('is_published', true)->select('id', 'course_class_id'),
            ])
                ->withCount(['modules' => fn ($q) => $q->where('is_published', true)])
                ->where('class_id', $student->current_class_id)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get();

            $todaySchedules = ClassSchedule::with(['courseClass.subject', 'courseClass.teacher.user', 'startSlot', 'endSlot'])
                ->whereIn('course_class_id', $courses->pluck('id'))
                ->where('day_of_week', $dayOfWeek)
                ->orderBy('start_slot_id')
                ->get();
        }

        $courseIds = $courses->pluck('id');

        $remedials = RemedialRecord::with(['courseClass.subject', 'learningObjective', 'remedialAssignment', 'remedialExam'])
            ->where('student_id', $student->id)
            ->whereIn('status', ['perlu_remedial', 'sedang_remedial'])
            ->get();

        $upcomingAssignments = Assignment::with('module.courseClass.subject')
            ->whereHas('module', fn ($q) => $q->whereIn('course_class_id', $courseIds)->where('is_published', true))
            ->where(fn ($q) => $q->whereNull('due_at')->orWhere('due_at', '>=', now()))
            ->orderBy('due_at')
            ->limit(15)
            ->get()
            ->filter(function (Assignment $a) use ($remedials) {
                if (! $a->is_remedial) {
                    return true;
                }

                return $remedials->contains(
                    fn (RemedialRecord $r) => (int) $r->remedial_assignment_id === (int) $a->id
                        || ((int) $r->course_class_id === (int) $a->module?->course_class_id && $r->remedial_assignment_id === null)
                );
            })
            ->take(10)
            ->values();

        $submittedAssignmentIds = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $upcomingAssignments->pluck('id'))
            ->pluck('assignment_id')
            ->all();

        $pendingAssignmentsCount = $upcomingAssignments
            ->reject(fn ($a) => in_array($a->id, $submittedAssignmentIds, true))
            ->count();

        $publishedExams = Exam::with([
            'courseClass.subject',
            'attempts' => fn ($q) => $q->where('student_id', $student->id),
        ])
            ->whereIn('course_class_id', $courseIds)
            ->where('is_published', true)
            ->latest()
            ->get();

        $openExams = $publishedExams
            ->filter(function (Exam $ex) use ($student, $remedials) {
                if ($student->isAlumni()) {
                    return false;
                }
                if ($ex->exam_type === 'remedial' && $ex->attempts->isEmpty()) {
                    $eligible = $remedials->contains(
                        fn (RemedialRecord $r) => (int) $r->remedial_exam_id === (int) $ex->id
                            || ((int) $r->course_class_id === (int) $ex->course_class_id && $r->remedial_exam_id === null)
                    );
                    if (! $eligible) {
                        return false;
                    }
                }
                $last = $ex->attempts->sortByDesc('id')->first();
                $inProg = $last && $last->status === 'in_progress';

                return $inProg || ($ex->isOpen() && $ex->attempts->count() < $ex->max_attempts);
            })
            ->values();

        $readyExamsCount = $openExams->count();
        $openExams = $openExams->take(4);

        $announcements = Announcement::latest('published_at')->limit(3)->get();

        $completedMaterialIds = MaterialProgress::where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->pluck('material_id')
            ->all();

        $courseMaterialIds = LearningMaterial::whereHas('module', fn ($q) => $q->whereIn('course_class_id', $courseIds)->where('is_published', true))
            ->pluck('id');
        $totalMaterialsCount = $courseMaterialIds->count();
        $completedMaterialsCount = $courseMaterialIds->intersect($completedMaterialIds)->count();

        return view('student.home', compact(
            'student',
            'activeYear',
            'todayAttendance',
            'todaySchedules',
            'courses',
            'upcomingAssignments',
            'submittedAssignmentIds',
            'pendingAssignmentsCount',
            'openExams',
            'readyExamsCount',
            'remedials',
            'announcements',
            'completedMaterialIds',
            'totalMaterialsCount',
            'completedMaterialsCount'
        ));
    }
}
