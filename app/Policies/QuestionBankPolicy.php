<?php

namespace App\Policies;

use App\Models\QuestionBank;
use App\Models\User;

class QuestionBankPolicy
{
    public function manage(User $user, QuestionBank $question): bool
    {
        if ((int) $user->school_id !== (int) $question->school_id) {
            return false;
        }

        if ($user->role === 'admin-sekolah') {
            return true;
        }

        $teacherId = $user->teacher?->id;

        return $teacherId !== null && (int) $question->teacher_id === (int) $teacherId;
    }

    public function review(User $user, QuestionBank $question): bool
    {
        if ((int) $user->school_id !== (int) $question->school_id) {
            return false;
        }

        if ($user->role === 'admin-sekolah') {
            return true;
        }

        if (! $user->hasRole('kepala-jurusan') || ! $user->teacher) {
            return false;
        }

        $subject = $question->subject;
        if (! $subject || $subject->category !== 'kejuruan') {
            return false;
        }

        $major = $subject->major;

        return $major !== null && (int) $major->head_teacher_id === (int) $user->teacher->id;
    }
}
