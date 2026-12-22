<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ExamAttempt;
use App\Models\LearningMaterial;
use App\Models\LibraryResource;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\StudentRevisionRequest;
use App\Models\Teacher;
use App\Models\User;
use App\Services\SchoolStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureFileController extends Controller
{
    private const SAFE_INLINE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function show(Request $request, string $path, SchoolStorageService $storage): StreamedResponse
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            abort(403);
        }

        if (! preg_match('#^schools/(\d+)/([a-z0-9_-]+)/.+$#i', $normalized, $matches)) {
            abort(403);
        }

        $schoolId = (int) $matches[1];
        $folder = strtolower($matches[2]);
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if (! $user->isSuperAdmin() && (int) $user->school_id !== $schoolId) {
            abort(403);
        }

        if (! $this->canAccess($user, $folder, $normalized)) {
            abort(403, 'Anda tidak memiliki izin mengakses berkas ini.');
        }

        $diskName = $storage->diskFor($normalized);
        if (! $diskName) {
            abort(404);
        }

        $disk = Storage::disk($diskName);
        $mime = (string) ($disk->mimeType($normalized) ?: 'application/octet-stream');
        $inlineRequested = $request->boolean('inline');
        $canInline = $inlineRequested && in_array(strtolower($mime), self::SAFE_INLINE_MIMES, true);
        $disposition = $canInline ? 'inline' : 'attachment';
        $filename = basename($normalized);

        return $disk->response($normalized, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    protected function canAccess(User $user, string $folder, string $path): bool
    {
        if ($user->isSuperAdmin() || $user->role === 'admin-sekolah') {
            return true;
        }

        return match ($folder) {
            'rapor' => $this->canAccessReportCard($user, $path),
            'certificates' => $this->canAccessCertificate($user, $path),
            'attendances' => $this->canAccessAttendancePhoto($user, $path),
            'leave-requests' => $this->canAccessLeaveAttachment($user, $path),
            'submissions' => $this->canAccessSubmission($user, $path),
            'materials' => $this->canAccessMaterial($user, $path),
            'library' => $this->canAccessLibrary($user, $path),
            'question-bank' => $this->canAccessQuestionMedia($user, $path),
            'revisions' => $this->canAccessRevisionAttachment($user, $path),
            'signatures' => $this->canAccessTeacherSignature($user, $path),
            'branding' => $this->canAccessBrandingAsset($user, $path),
            default => false,
        };
    }

    protected function canAccessReportCard(User $user, string $path): bool
    {
        $reportCard = ReportCard::with(['schoolClass', 'academicYear', 'student.currentClass'])
            ->where('pdf_path', $path)
            ->first();

        if (! $reportCard) {
            return false;
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        if ($user->can('viewPdf', $reportCard)) {
            return true;
        }

        if ($user->role === 'siswa') {
            return (int) $user->student?->id === (int) $reportCard->student_id && $reportCard->isReleased();
        }

        if ($user->role === 'orang-tua') {
            return (int) $reportCard->student?->parent_user_id === (int) $user->id && $reportCard->isReleased();
        }

        return false;
    }

    protected function canAccessRevisionAttachment(User $user, string $path): bool
    {
        $rev = StudentRevisionRequest::withoutGlobalScopes()
            ->with('student.currentClass')
            ->where('attachment_path', $path)
            ->first();

        if (! $rev || ! $rev->student) {
            return false;
        }

        if ($user->role === 'siswa') {
            return (int) $user->student?->id === (int) $rev->student_id;
        }

        if ($user->role === 'orang-tua') {
            return (int) $rev->student->parent_user_id === (int) $user->id;
        }

        return $user->can('viewHistory', $rev->student);
    }

    protected function canAccessTeacherSignature(User $user, string $path): bool
    {
        $teacher = Teacher::withoutGlobalScopes()
            ->where('signature_path', $path)
            ->first();

        if (! $teacher) {
            return false;
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        if ($user->teacher && (int) $user->teacher->id === (int) $teacher->id) {
            return true;
        }

        // Allow current homeroom teacher to preview signature of previous homeroom teacher of their students
        if ($user->teacher) {
            $myClassIds = $user->teacher->homeroomClasses()->pluck('id');
            if ($myClassIds->isNotEmpty()) {
                return ReportCard::withoutGlobalScopes()
                    ->where('homeroom_teacher_id', $teacher->id)
                    ->whereHas('student', fn ($q) => $q->whereIn('current_class_id', $myClassIds))
                    ->exists();
            }
        }

        return false;
    }

    protected function canAccessBrandingAsset(User $user, string $path): bool
    {
        if (! $user->hasRole(['wali-kelas', 'kepala-sekolah', 'kepala-jurusan'])) {
            return false;
        }

        $matchesSchoolAsset = School::where('id', $user->school_id)
            ->where(function ($q) use ($path) {
                $q->where('headmaster_signature_path', $path)
                    ->orWhere('stamp_path', $path)
                    ->orWhere('logo_path', $path);
            })
            ->exists();

        if ($matchesSchoolAsset) {
            return true;
        }

        $reportCard = ReportCard::withoutGlobalScopes()
            ->where('school_id', $user->school_id)
            ->where('headmaster_signature_path', $path)
            ->first();

        return $reportCard !== null && $user->can('viewPdf', $reportCard);
    }

    protected function canAccessCertificate(User $user, string $path): bool
    {
        $cert = Certificate::with(['major', 'student.currentClass'])->where('file_path', $path)->first();
        if (! $cert) {
            return false;
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        if ($user->teacher && $cert->major && (int) $cert->major->head_teacher_id === (int) $user->teacher->id) {
            return true;
        }

        if ($user->teacher && (int) $cert->student?->currentClass?->homeroom_teacher_id === (int) $user->teacher->id) {
            return true;
        }

        if ($user->role === 'siswa') {
            return (int) $user->student?->id === (int) $cert->student_id;
        }

        if ($user->role === 'orang-tua') {
            return (int) $cert->student?->parent_user_id === (int) $user->id;
        }

        return false;
    }

    protected function canAccessAttendancePhoto(User $user, string $path): bool
    {
        $att = SchoolAttendance::with('student.currentClass')
            ->where(fn ($q) => $q->where('checkin_photo_path', $path)->orWhere('checkout_photo_path', $path))
            ->first();

        if (! $att) {
            return false;
        }

        if (in_array($user->role, ['kepala-sekolah', 'guru-piket'], true)) {
            return true;
        }

        if ($user->teacher && (int) $att->student?->currentClass?->homeroom_teacher_id === (int) $user->teacher->id) {
            return true;
        }

        if ($user->role === 'orang-tua') {
            return (int) $att->student?->parent_user_id === (int) $user->id;
        }

        return $user->role === 'siswa' && (int) $user->student?->id === (int) $att->student_id;
    }

    protected function canAccessLeaveAttachment(User $user, string $path): bool
    {
        $att = SchoolAttendance::with('student.currentClass')
            ->where('attachment_path', $path)
            ->first();

        if (! $att) {
            return false;
        }

        if (in_array($user->role, ['kepala-sekolah', 'guru-piket'], true)) {
            return true;
        }

        if ($user->teacher && (int) $att->student?->currentClass?->homeroom_teacher_id === (int) $user->teacher->id) {
            return true;
        }

        if ($user->role === 'siswa') {
            return (int) $user->student?->id === (int) $att->student_id;
        }

        return $user->role === 'orang-tua' && (int) $att->student?->parent_user_id === (int) $user->id;
    }

    protected function canAccessSubmission(User $user, string $path): bool
    {
        $submission = AssignmentSubmission::with('assignment.module.courseClass.schoolClass.major')
            ->where('file_path', $path)
            ->first();

        if (! $submission) {
            return false;
        }

        if ($user->role === 'siswa') {
            return (int) $user->student?->id === (int) $submission->student_id;
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        $courseClass = $submission->assignment?->module?->courseClass;
        if (! $courseClass) {
            return false;
        }

        if ($user->role === 'kepala-jurusan' && $user->teacher) {
            $majorHeadId = $courseClass->schoolClass?->major?->head_teacher_id;
            if ($majorHeadId && (int) $majorHeadId === (int) $user->teacher->id) {
                return true;
            }
        }

        if ($user->teacher) {
            return (int) $courseClass->teacher_id === (int) $user->teacher->id
                || (int) $courseClass->co_teacher_id === (int) $user->teacher->id;
        }

        return false;
    }

    protected function canAccessMaterial(User $user, string $path): bool
    {
        $material = LearningMaterial::with('module.courseClass.schoolClass.major')->where('file_path', $path)->first();
        if (! $material || ! $material->module?->courseClass) {
            return false;
        }

        $courseClass = $material->module->courseClass;
        if ($user->role === 'siswa') {
            $student = $user->student;

            return $student
                && $user->can('viewAsStudent', $courseClass)
                && $material->module->isUnlockedFor($student);
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        if ($user->role === 'kepala-jurusan' && $user->teacher) {
            $majorHeadId = $courseClass->schoolClass?->major?->head_teacher_id;
            if ($majorHeadId && (int) $majorHeadId === (int) $user->teacher->id) {
                return true;
            }
        }

        if ($user->teacher) {
            return (int) $courseClass->teacher_id === (int) $user->teacher->id
                || (int) $courseClass->co_teacher_id === (int) $user->teacher->id;
        }

        return false;
    }

    protected function canAccessLibrary(User $user, string $path): bool
    {
        $resource = LibraryResource::where('file_path', $path)->first();
        if (! $resource) {
            return false;
        }

        if ($user->role === 'siswa') {
            $student = $user->student;

            return $student && ($resource->major_id === null || (int) $resource->major_id === (int) $student->major_id);
        }

        return $user->teacher !== null || in_array($user->role, ['kepala-sekolah', 'kepala-jurusan'], true);
    }

    protected function canAccessQuestionMedia(User $user, string $path): bool
    {
        $question = QuestionBank::where('media_path', $path)->first();
        if (! $question) {
            return false;
        }

        if ($user->teacher !== null || in_array($user->role, ['kepala-sekolah', 'kepala-jurusan'], true)) {
            return true;
        }

        if ($user->role === 'siswa' && $user->student) {
            return ExamAttempt::where('student_id', $user->student->id)
                ->whereHas('exam.questions', fn ($q) => $q->where('question_bank_id', $question->id))
                ->exists();
        }

        return false;
    }
}
