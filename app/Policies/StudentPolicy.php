<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * Allow the student's current homeroom teacher, any previous class homeroom teacher
     * via enrollments, head of major, principal, or school admin to inspect full history.
     */
    public function viewHistory(User $user, Student $student): bool
    {
        if ((int) $user->school_id !== (int) $student->school_id) {
            return false;
        }

        if (in_array($user->role, ['admin-sekolah', 'kepala-sekolah'], true)) {
            return true;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        $student->loadMissing('currentClass');

        if ($student->major_id && $teacher->headedMajors()->where('id', $student->major_id)->exists()) {
            return true;
        }

        if ($student->currentClass && (int) $student->currentClass->homeroom_teacher_id === (int) $teacher->id) {
            return true;
        }

        $homeroomClassIds = $teacher->homeroomClasses()->pluck('id');
        if ($homeroomClassIds->isNotEmpty() && $student->enrollments()->whereIn('class_id', $homeroomClassIds)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Only the student's active homeroom teacher (or school admin) may approve/reject
     * biodata and historical grade revision requests.
     */
    public function reviewRevisions(User $user, Student $student): bool
    {
        if ((int) $user->school_id !== (int) $student->school_id) {
            return false;
        }

        if ($user->role === 'admin-sekolah') {
            return true;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        $student->loadMissing('currentClass');

        if ($student->currentClass && (int) $student->currentClass->homeroom_teacher_id === (int) $teacher->id) {
            return true;
        }

        return false;
    }
}
