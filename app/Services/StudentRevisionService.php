<?php

namespace App\Services;

use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentRevisionRequest;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentRevisionService
{
    public const BIODATA_FIELDS = [
        'name' => ['label' => 'Nama Lengkap', 'target' => 'user', 'type' => 'string'],
        'gender' => ['label' => 'Jenis Kelamin (L/P)', 'target' => 'student', 'type' => 'gender'],
        'birth_place' => ['label' => 'Tempat Lahir', 'target' => 'student', 'type' => 'string'],
        'birth_date' => ['label' => 'Tanggal Lahir', 'target' => 'student', 'type' => 'date'],
        'religion' => ['label' => 'Agama', 'target' => 'student', 'type' => 'string'],
        'family_status' => ['label' => 'Status dalam Keluarga', 'target' => 'student', 'type' => 'string'],
        'child_order' => ['label' => 'Anak Ke', 'target' => 'student', 'type' => 'integer'],
        'address' => ['label' => 'Alamat Siswa', 'target' => 'student', 'type' => 'string'],
        'phone' => ['label' => 'Nomor Telepon Siswa', 'target' => 'student', 'type' => 'string'],
        'origin_school' => ['label' => 'Sekolah Asal', 'target' => 'student', 'type' => 'string'],
        'father_name' => ['label' => 'Nama Ayah', 'target' => 'student', 'type' => 'string'],
        'father_occupation' => ['label' => 'Pekerjaan Ayah', 'target' => 'student', 'type' => 'string'],
        'mother_name' => ['label' => 'Nama Ibu', 'target' => 'student', 'type' => 'string'],
        'mother_occupation' => ['label' => 'Pekerjaan Ibu', 'target' => 'student', 'type' => 'string'],
        'parent_address' => ['label' => 'Alamat Orang Tua', 'target' => 'student', 'type' => 'string'],
        'parent_phone_wa' => ['label' => 'Nomor WhatsApp Orang Tua', 'target' => 'student', 'type' => 'string'],
        'guardian_name' => ['label' => 'Nama Wali', 'target' => 'student', 'type' => 'string'],
        'guardian_address' => ['label' => 'Alamat Wali', 'target' => 'student', 'type' => 'string'],
        'guardian_phone' => ['label' => 'Nomor Telepon Wali', 'target' => 'student', 'type' => 'string'],
        'guardian_occupation' => ['label' => 'Pekerjaan Wali', 'target' => 'student', 'type' => 'string'],
    ];

    public function __construct(
        protected AuditService $audit,
        protected SchoolStorageService $storage
    ) {}

    public function getCurrentBiodataValue(Student $student, string $field): ?string
    {
        $student->loadMissing('user');
        $meta = self::BIODATA_FIELDS[$field] ?? null;
        if (! $meta) {
            return null;
        }

        $raw = $meta['target'] === 'user'
            ? $student->user?->{$field}
            : $student->{$field};

        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        return $raw !== null ? (string) $raw : null;
    }

    public function submitBiodataRevision(
        Student $student,
        User $requester,
        string $field,
        string $proposedValue,
        string $reason,
        ?UploadedFile $attachment = null
    ): StudentRevisionRequest {
        if (! isset(self::BIODATA_FIELDS[$field])) {
            throw ValidationException::withMessages(['target_field' => 'Kolom biodata tidak valid untuk diajukan perbaikannya.']);
        }

        $normalized = $this->normalizeFieldValue($field, $proposedValue);
        $oldValue = $this->getCurrentBiodataValue($student, $field);

        $attachmentPath = $attachment
            ? $this->storage->storeFile($attachment, $student->school_id, 'revisions', false)
            : null;

        $revision = StudentRevisionRequest::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'requested_by_user_id' => $requester->id,
            'request_type' => 'biodata',
            'target_field' => $field,
            'old_value' => $oldValue,
            'proposed_value' => $normalized,
            'reason' => trim($reason),
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        $this->audit->record(
            action: 'revision.biodata_requested',
            model: $revision,
            oldValues: [$field => $oldValue],
            newValues: [$field => $normalized, 'reason' => $revision->reason],
            schoolId: $student->school_id
        );

        return $revision;
    }

    public function submitGradeRevision(
        Student $student,
        User $requester,
        SubjectFinalGrade $grade,
        string $proposedValue,
        string $reason,
        string $field = 'numeric_score',
        ?UploadedFile $attachment = null
    ): StudentRevisionRequest {
        if ((int) $grade->student_id !== (int) $student->id || (int) $grade->school_id !== (int) $student->school_id) {
            throw ValidationException::withMessages(['subject_final_grade_id' => 'Data nilai tidak sesuai dengan akun siswa.']);
        }

        if (! in_array($field, ['numeric_score', 'competency_strength', 'competency_guidance'], true)) {
            throw ValidationException::withMessages(['target_field' => 'Bagian nilai yang diajukan tidak valid.']);
        }

        $grade->loadMissing(['courseClass.schoolClass', 'courseClass.subject', 'academicYear']);
        $normalized = $field === 'numeric_score'
            ? $this->normalizeScoreValue($proposedValue)
            : trim($proposedValue);

        $oldValue = $grade->{$field} !== null ? (string) $grade->{$field} : null;

        $attachmentPath = $attachment
            ? $this->storage->storeFile($attachment, $student->school_id, 'revisions', false)
            : null;

        $revision = StudentRevisionRequest::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'requested_by_user_id' => $requester->id,
            'request_type' => 'grade',
            'subject_final_grade_id' => $grade->id,
            'academic_year_id' => $grade->academic_year_id,
            'school_class_id' => $grade->courseClass?->class_id,
            'target_field' => $field,
            'old_value' => $oldValue,
            'proposed_value' => $normalized,
            'reason' => trim($reason),
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        $this->audit->record(
            action: 'revision.grade_requested',
            model: $revision,
            oldValues: [
                'subject' => $grade->courseClass?->subject?->name,
                'academic_year' => $grade->academicYear?->label,
                'class' => $grade->courseClass?->schoolClass?->name,
                $field => $oldValue,
            ],
            newValues: [
                $field => $normalized,
                'reason' => $revision->reason,
            ],
            schoolId: $student->school_id
        );

        return $revision;
    }

    public function approve(
        StudentRevisionRequest $revision,
        User $reviewer,
        ?string $approvedValue = null,
        ?string $reviewerNotes = null
    ): StudentRevisionRequest {
        return DB::transaction(function () use ($revision, $reviewer, $approvedValue, $reviewerNotes) {
            $revision = StudentRevisionRequest::withoutGlobalScopes()->lockForUpdate()->findOrFail($revision->id);
            if (! $revision->isPending()) {
                throw ValidationException::withMessages(['status' => 'Pengajuan perbaikan ini sudah diproses sebelumnya.']);
            }

            $finalValue = ($approvedValue !== null && trim($approvedValue) !== '')
                ? trim($approvedValue)
                : $revision->proposed_value;

            if ($revision->request_type === 'biodata') {
                $finalValue = $this->normalizeFieldValue($revision->target_field, $finalValue);
                $student = Student::withoutGlobalScopes()->with('user')->findOrFail($revision->student_id);
                $meta = self::BIODATA_FIELDS[$revision->target_field] ?? null;

                if (! $meta) {
                    throw ValidationException::withMessages(['target_field' => 'Kolom biodata tidak didukung.']);
                }

                $before = $this->getCurrentBiodataValue($student, $revision->target_field);

                if ($meta['target'] === 'user') {
                    $student->user->update([$revision->target_field => $finalValue]);
                } else {
                    $student->update([$revision->target_field => $finalValue]);
                }

                // Invalidate cached PDF paths so regenerated PDFs reflect corrected biodata
                ReportCard::withoutGlobalScopes()
                    ->where('student_id', $student->id)
                    ->whereNotNull('pdf_path')
                    ->update(['pdf_path' => null]);

                $revision->update([
                    'status' => 'approved',
                    'approved_value' => $finalValue,
                    'reviewed_by_user_id' => $reviewer->id,
                    'reviewed_at' => now(),
                    'reviewer_notes' => $reviewerNotes ? trim($reviewerNotes) : null,
                    'applied_at' => now(),
                ]);

                $this->audit->record(
                    action: 'revision.biodata_approved',
                    model: $student,
                    oldValues: [$revision->target_field => $before, 'revision_id' => $revision->id],
                    newValues: [$revision->target_field => $finalValue, 'reviewer_notes' => $reviewerNotes],
                    schoolId: $revision->school_id
                );
            } else {
                $grade = SubjectFinalGrade::withoutGlobalScopes()
                    ->with(['academicYear', 'courseClass.subject', 'courseClass.schoolClass'])
                    ->findOrFail($revision->subject_final_grade_id);

                $finalValue = $revision->target_field === 'numeric_score'
                    ? $this->normalizeScoreValue($finalValue)
                    : trim($finalValue);

                $before = $grade->{$revision->target_field};

                $updateData = [
                    $revision->target_field => $revision->target_field === 'numeric_score'
                        ? (float) $finalValue
                        : $finalValue,
                ];

                if ($revision->target_field !== 'numeric_score') {
                    $strength = $revision->target_field === 'competency_strength' ? $finalValue : (string) $grade->competency_strength;
                    $guidance = $revision->target_field === 'competency_guidance' ? $finalValue : (string) $grade->competency_guidance;
                    $updateData['competency_description'] = trim($strength.' '.$guidance);
                }

                $grade->update($updateData);

                // Invalidate PDF cache for that historical semester report card without altering old signatories
                ReportCard::withoutGlobalScopes()
                    ->where('student_id', $revision->student_id)
                    ->where('academic_year_id', $grade->academic_year_id)
                    ->update(['pdf_path' => null]);

                $revision->update([
                    'status' => 'approved',
                    'approved_value' => $finalValue,
                    'reviewed_by_user_id' => $reviewer->id,
                    'reviewed_at' => now(),
                    'reviewer_notes' => $reviewerNotes ? trim($reviewerNotes) : null,
                    'applied_at' => now(),
                ]);

                $this->audit->record(
                    action: 'revision.grade_approved',
                    model: $grade,
                    oldValues: [
                        'revision_id' => $revision->id,
                        'subject' => $grade->courseClass?->subject?->name,
                        'academic_year' => $grade->academicYear?->label,
                        'historical_class' => $grade->courseClass?->schoolClass?->name,
                        $revision->target_field => $before,
                    ],
                    newValues: [
                        $revision->target_field => $finalValue,
                        'reviewer_notes' => $reviewerNotes,
                    ],
                    schoolId: $revision->school_id
                );
            }

            return $revision->fresh();
        });
    }

    public function reject(StudentRevisionRequest $revision, User $reviewer, string $reviewerNotes): StudentRevisionRequest
    {
        return DB::transaction(function () use ($revision, $reviewer, $reviewerNotes) {
            $revision = StudentRevisionRequest::withoutGlobalScopes()->lockForUpdate()->findOrFail($revision->id);
            if (! $revision->isPending()) {
                throw ValidationException::withMessages(['status' => 'Pengajuan perbaikan ini sudah diproses sebelumnya.']);
            }

            $revision->update([
                'status' => 'rejected',
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
                'reviewer_notes' => trim($reviewerNotes),
            ]);

            $this->audit->record(
                action: 'revision.rejected',
                model: $revision,
                oldValues: ['status' => 'pending'],
                newValues: ['status' => 'rejected', 'reviewer_notes' => trim($reviewerNotes)],
                schoolId: $revision->school_id
            );

            return $revision->fresh();
        });
    }

    protected function normalizeFieldValue(string $field, string $value): string
    {
        $trimmed = trim($value);
        $meta = self::BIODATA_FIELDS[$field] ?? null;

        if ($trimmed === '') {
            throw ValidationException::withMessages(['proposed_value' => 'Nilai perbaikan tidak boleh kosong.']);
        }

        if (($meta['type'] ?? null) === 'gender') {
            $upper = strtoupper(substr($trimmed, 0, 1));
            if (! in_array($upper, ['L', 'P'], true)) {
                throw ValidationException::withMessages(['proposed_value' => 'Jenis kelamin harus diisi L atau P.']);
            }

            return $upper;
        }

        if (($meta['type'] ?? null) === 'date') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
            if (! $dt || $dt->format('Y-m-d') !== $trimmed) {
                throw ValidationException::withMessages(['proposed_value' => 'Format tanggal harus YYYY-MM-DD (mis. 2007-09-25).']);
            }

            return $trimmed;
        }

        if (($meta['type'] ?? null) === 'integer') {
            if (! ctype_digit($trimmed) || (int) $trimmed < 1 || (int) $trimmed > 30) {
                throw ValidationException::withMessages(['proposed_value' => 'Harus berupa angka bulat antara 1 sampai 30.']);
            }

            return (string) (int) $trimmed;
        }

        return $trimmed;
    }

    protected function normalizeScoreValue(string $value): string
    {
        $cleaned = str_replace(',', '.', trim($value));
        if (! is_numeric($cleaned)) {
            throw ValidationException::withMessages(['proposed_value' => 'Nilai akhir harus berupa angka antara 0 sampai 100.']);
        }

        $score = (float) $cleaned;
        if ($score < 0 || $score > 100) {
            throw ValidationException::withMessages(['proposed_value' => 'Nilai akhir harus berada di rentang 0 sampai 100.']);
        }

        return number_format(round($score, 2), $score == floor($score) ? 0 : 2, '.', '');
    }
}
