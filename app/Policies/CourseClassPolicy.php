<?php

namespace App\Policies;

use App\Models\CourseClass;
use App\Models\User;

class CourseClassPolicy
{
    /**
     * Only assigned teacher, co-teacher, or school admin in the same school may manage a course class.
     */
    public function manage(User $user, CourseClass $courseClass): bool
    {
        if ((int) $user->school_id !== (int) $courseClass->school_id) {
            return false;
        }

        if ($user->role === 'admin-sekolah') {
            return true;
        }

        $teacherId = $user->teacher?->id;
        if (! $teacherId) {
            return false;
        }

        return (int) $courseClass->teacher_id === (int) $teacherId
            || (int) $courseClass->co_teacher_id === (int) $teacherId;
    }

    /**
     * Student may access a course class if currently placed in it or previously enrolled (alumni/history).
     */
    public function viewAsStudent(User $user, CourseClass $courseClass): bool
    {
        $student = $user->student;
        if (! $student || (int) $student->school_id !== (int) $courseClass->school_id) {
            return false;
        }

        if ((int) $student->current_class_id === (int) $courseClass->class_id) {
            return true;
        }

        return $student->enrollments()
            ->where('class_id', $courseClass->class_id)
            ->where('academic_year_id', $courseClass->academic_year_id)
            ->exists();
    }
}
