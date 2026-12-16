<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    /**
     * Only the assigned homeroom teacher or school admin in the same school may manage class rapor/leave.
     */
    public function manageHomeroom(User $user, SchoolClass $schoolClass): bool
    {
        if ((int) $user->school_id !== (int) $schoolClass->school_id) {
            return false;
        }

        if ($user->role === 'admin-sekolah') {
            return true;
        }

        $teacherId = $user->teacher?->id;
        if (! $teacherId) {
            return false;
        }

        return (int) $schoolClass->homeroom_teacher_id === (int) $teacherId;
    }
}
