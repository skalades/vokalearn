<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassSchedule;
use App\Models\CourseClass;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __invoke(): View
    {
        $student = auth()->user()->student()->with(['major', 'currentClass'])->firstOrFail();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $schedulesByDay = collect();
        if ($student->current_class_id && ! $student->isAlumni()) {
            $courseIds = CourseClass::where('class_id', $student->current_class_id)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('id');

            $schedulesByDay = ClassSchedule::with(['courseClass.subject', 'courseClass.teacher.user', 'startSlot', 'endSlot'])
                ->whereIn('course_class_id', $courseIds)
                ->orderBy('day_of_week')
                ->orderBy('start_slot_id')
                ->get()
                ->groupBy('day_of_week');
        }

        $todayIso = now()->dayOfWeekIso;
        $defaultDay = $todayIso <= 6 ? $todayIso : 1;

        return view('student.schedule', compact('student', 'activeYear', 'schedulesByDay', 'todayIso', 'defaultDay'));
    }
}
