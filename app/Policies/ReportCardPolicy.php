<?php

namespace App\Policies;

use App\Models\ReportCard;
use App\Models\User;

class ReportCardPolicy
{
    /**
     * Allow homeroom teachers (current class of the student, historical class of the report card,
     * or signatory homeroom teacher on the report card), head of major, principal, or school admin
     * in the same school to view and download a report card PDF.
     */
    public function viewPdf(User $user, ReportCard $reportCard): bool
    {
        if ((int) $user->school_id !== (int) $reportCard->school_id) {
            return false;
        }

        if (in_array($user->role, ['admin-sekolah', 'kepala-sekolah'], true)) {
            return true;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        $reportCard->loadMissing(['student.currentClass', 'schoolClass']);

        // Head of the student's major
        if ($reportCard->student?->major_id && $teacher->headedMajors()->where('id', $reportCard->student->major_id)->exists()) {
            return true;
        }

        // Homeroom teacher who originally signed this report card
        if ($reportCard->homeroom_teacher_id && (int) $reportCard->homeroom_teacher_id === (int) $teacher->id) {
            return true;
        }

        // Current homeroom teacher of the class recorded on this report card
        if ($reportCard->schoolClass && (int) $reportCard->schoolClass->homeroom_teacher_id === (int) $teacher->id) {
            return true;
        }

        // Subsequent/current homeroom teacher of the student's active class (X -> XI -> XII -> XIII continuity)
        if ($reportCard->student?->currentClass && (int) $reportCard->student->currentClass->homeroom_teacher_id === (int) $teacher->id) {
            return true;
        }

        // Homeroom teacher of any class where the student has an enrollment record
        $homeroomClassIds = $teacher->homeroomClasses()->pluck('id');
        if ($homeroomClassIds->isNotEmpty() && $reportCard->student?->enrollments()->whereIn('class_id', $homeroomClassIds)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Allow the student's active homeroom teacher (even for prior-grade historical report cards),
     * the homeroom teacher of the report card's own class, or school admin to edit report card
     * metadata and release it without overwriting the original signatory homeroom teacher.
     */
    public function manage(User $user, ReportCard $reportCard): bool
    {
        if ((int) $user->school_id !== (int) $reportCard->school_id) {
            return false;
        }

        if ($user->role === 'admin-sekolah') {
            return true;
        }

        $teacherId = $user->teacher?->id;
        if (! $teacherId) {
            return false;
        }

        $reportCard->loadMissing(['student.currentClass', 'schoolClass']);

        if ($reportCard->schoolClass && (int) $reportCard->schoolClass->homeroom_teacher_id === (int) $teacherId) {
            return true;
        }

        if ($reportCard->student?->currentClass && (int) $reportCard->student->currentClass->homeroom_teacher_id === (int) $teacherId) {
            return true;
        }

        return false;
    }
}
