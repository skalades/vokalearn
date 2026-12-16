<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ExamAttempt;
use App\Models\LearningMaterial;
use App\Models\LibraryResource;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\SchoolAttendance;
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
            'branding' => false,
            default => false,
        };
    }

    protected function canAccessReportCard(User $user, string $path): bool
    {
        $reportCard = ReportCard::with(['schoolClass', 'academicYear', 'student'])
            ->where('pdf_path', $path)
            ->first();

        if (! $reportCard) {
            return false;
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        if ($user->teacher && (int) $reportCard->schoolClass?->homeroom_teacher_id === (int) $user->teacher->id) {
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

    protected function canAccessCertificate(User $user, string $path): bool
    {
        $cert = Certificate::with('major')->where('file_path', $path)->first();
        if (! $cert) {
            return false;
        }

        if ($user->role === 'kepala-sekolah') {
            return true;
        }

        if ($user->teacher && $cert->major && (int) $cert->major->head_teacher_id === (int) $user->teacher->id) {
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
        $submission = AssignmentSubmission::with('assignment.module.courseClass')
            ->where('file_path', $path)
            ->first();

        if (! $submission) {
            return false;
        }

        if ($user->role === 'siswa') {
            return (int) $user->student?->id === (int) $submission->student_id;
        }

        $courseClass = $submission->assignment?->module?->courseClass;
        if ($user->teacher && $courseClass) {
            return (int) $courseClass->teacher_id === (int) $user->teacher->id
                || (int) $courseClass->co_teacher_id === (int) $user->teacher->id;
        }

        return in_array($user->role, ['kepala-sekolah', 'kepala-jurusan'], true);
    }

    protected function canAccessMaterial(User $user, string $path): bool
    {
        $material = LearningMaterial::with('module.courseClass')->where('file_path', $path)->first();
        if (! $material || ! $material->module?->courseClass) {
            return false;
        }

        $courseClass = $material->module->courseClass;
        if ($user->role === 'siswa') {
            $student = $user->student;

            return $student
                && (int) $student->current_class_id === (int) $courseClass->class_id
                && $material->module->isUnlockedFor($student);
        }

        if ($user->teacher) {
            return (int) $courseClass->teacher_id === (int) $user->teacher->id
                || (int) $courseClass->co_teacher_id === (int) $user->teacher->id;
        }

        return in_array($user->role, ['kepala-sekolah', 'kepala-jurusan'], true);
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
