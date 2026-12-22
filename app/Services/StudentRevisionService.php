<?php

namespace App\Services;

use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentRevisionRequest;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentRevisionService
{
    public const BIODATA_GROUPS = [
        'pribadi' => [
            'title' => 'Data Pribadi Siswa',
            'subtitle' => 'Identitas diri sesuai Akta Kelahiran, Kartu Keluarga, dan Ijazah SMP/MTs.',
        ],
        'orang_tua' => [
            'title' => 'Data Orang Tua (Ayah & Ibu)',
            'subtitle' => 'Data orang tua kandung dan nomor WhatsApp aktif untuk informasi akademik.',
        ],
        'wali' => [
            'title' => 'Data Wali (Opsional)',
            'subtitle' => 'Diisi apabila siswa tinggal bersama wali selain orang tua kandung.',
        ],
    ];

    public const BIODATA_FIELDS = [
        'name' => ['label' => 'Nama Lengkap', 'target' => 'user', 'type' => 'string', 'group' => 'pribadi', 'placeholder' => 'Nama lengkap sesuai Ijazah / Akta'],
        'gender' => ['label' => 'Jenis Kelamin', 'target' => 'student', 'type' => 'gender', 'group' => 'pribadi', 'placeholder' => 'Pilih L atau P'],
        'birth_place' => ['label' => 'Tempat Lahir', 'target' => 'student', 'type' => 'string', 'group' => 'pribadi', 'placeholder' => 'Contoh: Garut'],
        'birth_date' => ['label' => 'Tanggal Lahir', 'target' => 'student', 'type' => 'date', 'group' => 'pribadi', 'placeholder' => 'YYYY-MM-DD'],
        'religion' => ['label' => 'Agama', 'target' => 'student', 'type' => 'string', 'group' => 'pribadi', 'placeholder' => 'Contoh: Islam'],
        'family_status' => ['label' => 'Status dalam Keluarga', 'target' => 'student', 'type' => 'string', 'group' => 'pribadi', 'placeholder' => 'Contoh: Anak Kandung'],
        'child_order' => ['label' => 'Anak Ke', 'target' => 'student', 'type' => 'integer', 'group' => 'pribadi', 'placeholder' => 'Contoh: 1'],
        'phone' => ['label' => 'Nomor Telepon Siswa', 'target' => 'student', 'type' => 'string', 'group' => 'pribadi', 'placeholder' => 'Contoh: 0812xxxxxxxx'],
        'origin_school' => ['label' => 'Sekolah Asal (SMP/MTs)', 'target' => 'student', 'type' => 'string', 'group' => 'pribadi', 'placeholder' => 'Contoh: SMPN 1 Garut'],
        'address' => ['label' => 'Alamat Siswa', 'target' => 'student', 'type' => 'text', 'group' => 'pribadi', 'wide' => true, 'placeholder' => 'Jalan / Kampung, RT/RW, Desa/Kelurahan, Kecamatan'],
        'father_name' => ['label' => 'Nama Ayah', 'target' => 'student', 'type' => 'string', 'group' => 'orang_tua', 'placeholder' => 'Nama lengkap ayah'],
        'father_occupation' => ['label' => 'Pekerjaan Ayah', 'target' => 'student', 'type' => 'string', 'group' => 'orang_tua', 'placeholder' => 'Contoh: Wiraswasta'],
        'mother_name' => ['label' => 'Nama Ibu', 'target' => 'student', 'type' => 'string', 'group' => 'orang_tua', 'placeholder' => 'Nama lengkap ibu'],
        'mother_occupation' => ['label' => 'Pekerjaan Ibu', 'target' => 'student', 'type' => 'string', 'group' => 'orang_tua', 'placeholder' => 'Contoh: Mengurus Rumah Tangga'],
        'parent_phone_wa' => ['label' => 'Nomor WhatsApp Orang Tua', 'target' => 'student', 'type' => 'string', 'group' => 'orang_tua', 'placeholder' => 'Contoh: 0813xxxxxxxx'],
        'parent_address' => ['label' => 'Alamat Orang Tua', 'target' => 'student', 'type' => 'text', 'group' => 'orang_tua', 'wide' => true, 'placeholder' => 'Alamat lengkap orang tua sesuai KK'],
        'guardian_name' => ['label' => 'Nama Wali', 'target' => 'student', 'type' => 'string', 'group' => 'wali', 'placeholder' => 'Kosongkan jika tidak ada wali'],
        'guardian_occupation' => ['label' => 'Pekerjaan Wali', 'target' => 'student', 'type' => 'string', 'group' => 'wali', 'placeholder' => 'Pekerjaan wali'],
        'guardian_phone' => ['label' => 'Nomor Telepon Wali', 'target' => 'student', 'type' => 'string', 'group' => 'wali', 'placeholder' => 'Nomor telepon wali'],
        'guardian_address' => ['label' => 'Alamat Wali', 'target' => 'student', 'type' => 'text', 'group' => 'wali', 'wide' => true, 'placeholder' => 'Alamat lengkap wali'],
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

    /**
     * Submit multiple changed biodata fields at once from the inline inspection sheet.
     * Only fields whose normalized value differs from the currently stored value are queued.
     *
     * @param  array<string, mixed>  $proposedFields
     * @return Collection<int, StudentRevisionRequest>
     */
    public function submitBatchBiodataRevisions(
        Student $student,
        User $requester,
        array $proposedFields,
        string $reason,
        ?UploadedFile $attachment = null
    ): Collection {
        $student->loadMissing('user');
        $changes = [];
        $errors = [];

        foreach ($proposedFields as $field => $rawVal) {
            if (! isset(self::BIODATA_FIELDS[$field])) {
                continue;
            }

            $submitted = trim((string) ($rawVal ?? ''));
            $current = trim((string) ($this->getCurrentBiodataValue($student, $field) ?? ''));

            if ($submitted === $current || $submitted === '') {
                continue;
            }

            try {
                $normalized = $this->normalizeFieldValue($field, $submitted);
            } catch (ValidationException $e) {
                $label = self::BIODATA_FIELDS[$field]['label'];
                $msg = collect($e->errors())->flatten()->first() ?? "Format {$label} tidak valid.";
                $errors["biodata.{$field}"] = "{$label}: {$msg}";

                continue;
            }

            if ($normalized === $current) {
                continue;
            }

            $changes[$field] = [
                'old' => $current !== '' ? $current : null,
                'proposed' => $normalized,
            ];
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        if (empty($changes)) {
            throw ValidationException::withMessages([
                'biodata' => 'Belum ada perubahan pada kolom biodata. Silakan ubah minimal satu kolom yang keliru atau masih kosong terlebih dahulu.',
            ]);
        }

        $attachmentPath = $attachment
            ? $this->storage->storeFile($attachment, $student->school_id, 'revisions', false)
            : null;

        return DB::transaction(function () use ($student, $requester, $changes, $reason, $attachmentPath) {
            $created = collect();
            $trimmedReason = trim($reason);

            foreach ($changes as $field => $pair) {
                $existingPending = StudentRevisionRequest::where('student_id', $student->id)
                    ->where('request_type', 'biodata')
                    ->where('target_field', $field)
                    ->where('status', 'pending')
                    ->latest('id')
                    ->first();

                if ($existingPending) {
                    $existingPending->update([
                        'requested_by_user_id' => $requester->id,
                        'old_value' => $pair['old'],
                        'proposed_value' => $pair['proposed'],
                        'reason' => $trimmedReason,
                        'attachment_path' => $attachmentPath ?? $existingPending->attachment_path,
                    ]);
                    $revision = $existingPending->fresh();
                } else {
                    $revision = StudentRevisionRequest::create([
                        'school_id' => $student->school_id,
                        'student_id' => $student->id,
                        'requested_by_user_id' => $requester->id,
                        'request_type' => 'biodata',
                        'target_field' => $field,
                        'old_value' => $pair['old'],
                        'proposed_value' => $pair['proposed'],
                        'reason' => $trimmedReason,
                        'attachment_path' => $attachmentPath,
                        'status' => 'pending',
                    ]);
                }

                $this->audit->record(
                    action: 'revision.biodata_requested',
                    model: $revision,
                    oldValues: [$field => $pair['old']],
                    newValues: [$field => $pair['proposed'], 'reason' => $trimmedReason],
                    schoolId: $student->school_id
                );

                $created->push($revision);
            }

            return $created;
        });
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

    /**
     * Submit multiple subject score corrections across one or more semesters in a single request.
     *
     * @param  array<int|string, mixed>  $proposedScores  Map of [subject_final_grade_id => proposed_score]
     * @return Collection<int, StudentRevisionRequest>
     */
    public function submitBatchGradeRevisions(
        Student $student,
        User $requester,
        Collection $lockedGradesById,
        array $proposedScores,
        string $reason,
        ?UploadedFile $attachment = null
    ): Collection {
        $changes = [];
        $errors = [];

        foreach ($proposedScores as $rawGradeId => $rawScore) {
            $trimmed = trim((string) ($rawScore ?? ''));
            if ($trimmed === '') {
                continue;
            }

            $gradeId = (int) $rawGradeId;
            /** @var SubjectFinalGrade|null $grade */
            $grade = $lockedGradesById->get($gradeId);
            if (! $grade) {
                abort(404);
            }

            try {
                $normalized = $this->normalizeScoreValue($trimmed);
            } catch (ValidationException $e) {
                $subjName = $grade->courseClass?->subject?->name ?? "Mapel #{$gradeId}";
                $msg = collect($e->errors())->flatten()->first() ?? 'Nilai tidak valid.';
                $errors["grades.{$gradeId}"] = "{$subjName}: {$msg}";

                continue;
            }

            $currentFloat = $grade->numeric_score !== null ? round((float) $grade->numeric_score, 2) : null;
            if ($currentFloat !== null && abs($currentFloat - (float) $normalized) < 0.001) {
                continue;
            }

            $changes[$gradeId] = [
                'grade' => $grade,
                'old' => $grade->numeric_score !== null ? (string) $grade->numeric_score : null,
                'proposed' => $normalized,
            ];
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        if (empty($changes)) {
            throw ValidationException::withMessages([
                'grades' => 'Belum ada koreksi nilai yang berbeda dari nilai tercatat. Isi kolom Nilai Seharusnya pada mata pelajaran yang ingin dikoreksi.',
            ]);
        }

        $attachmentPath = $attachment
            ? $this->storage->storeFile($attachment, $student->school_id, 'revisions', false)
            : null;

        return DB::transaction(function () use ($student, $requester, $changes, $reason, $attachmentPath) {
            $created = collect();
            $trimmedReason = trim($reason);

            foreach ($changes as $gradeId => $item) {
                /** @var SubjectFinalGrade $grade */
                $grade = $item['grade'];
                $grade->loadMissing(['courseClass.schoolClass', 'courseClass.subject', 'academicYear']);

                $existingPending = StudentRevisionRequest::where('student_id', $student->id)
                    ->where('request_type', 'grade')
                    ->where('subject_final_grade_id', $gradeId)
                    ->where('target_field', 'numeric_score')
                    ->where('status', 'pending')
                    ->latest('id')
                    ->first();

                if ($existingPending) {
                    $existingPending->update([
                        'requested_by_user_id' => $requester->id,
                        'old_value' => $item['old'],
                        'proposed_value' => $item['proposed'],
                        'reason' => $trimmedReason,
                        'attachment_path' => $attachmentPath ?? $existingPending->attachment_path,
                    ]);
                    $revision = $existingPending->fresh();
                } else {
                    $revision = StudentRevisionRequest::create([
                        'school_id' => $student->school_id,
                        'student_id' => $student->id,
                        'requested_by_user_id' => $requester->id,
                        'request_type' => 'grade',
                        'subject_final_grade_id' => $grade->id,
                        'academic_year_id' => $grade->academic_year_id,
                        'school_class_id' => $grade->courseClass?->class_id,
                        'target_field' => 'numeric_score',
                        'old_value' => $item['old'],
                        'proposed_value' => $item['proposed'],
                        'reason' => $trimmedReason,
                        'attachment_path' => $attachmentPath,
                        'status' => 'pending',
                    ]);
                }

                $this->audit->record(
                    action: 'revision.grade_requested',
                    model: $revision,
                    oldValues: [
                        'subject' => $grade->courseClass?->subject?->name,
                        'academic_year' => $grade->academicYear?->label,
                        'class' => $grade->courseClass?->schoolClass?->name,
                        'numeric_score' => $item['old'],
                    ],
                    newValues: [
                        'numeric_score' => $item['proposed'],
                        'reason' => $trimmedReason,
                    ],
                    schoolId: $student->school_id
                );

                $created->push($revision);
            }

            return $created;
        });
    }

    /**
     * Approve multiple pending revisions in a single transaction.
     *
     * @param  Collection<int, StudentRevisionRequest>  $revisions
     * @param  array<int|string, string|null>  $approvedValues
     */
    public function approveBatch(
        Collection $revisions,
        User $reviewer,
        array $approvedValues = [],
        ?string $reviewerNotes = null
    ): int {
        return DB::transaction(function () use ($revisions, $reviewer, $approvedValues, $reviewerNotes) {
            $count = 0;
            foreach ($revisions as $rev) {
                if (! $rev->isPending()) {
                    continue;
                }
                $overrideVal = $approvedValues[$rev->id] ?? $approvedValues[(string) $rev->id] ?? null;
                $this->approve($rev, $reviewer, $overrideVal, $reviewerNotes, syncWorkbook: false);
                $count++;
            }

            if ($count > 0) {
                $firstSchoolId = (int) ($revisions->first()?->school_id ?? $reviewer->school_id);
                if ($firstSchoolId > 0) {
                    app(RaportLegerSyncService::class)->syncMasterWorkbookIfApplicable($firstSchoolId);
                }
            }

            return $count;
        });
    }

    public function approve(
        StudentRevisionRequest $revision,
        User $reviewer,
        ?string $approvedValue = null,
        ?string $reviewerNotes = null,
        bool $syncWorkbook = true
    ): StudentRevisionRequest {
        $result = DB::transaction(function () use ($revision, $reviewer, $approvedValue, $reviewerNotes) {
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

        if ($syncWorkbook) {
            app(RaportLegerSyncService::class)->syncMasterWorkbookIfApplicable((int) $result->school_id);
        }

        return $result;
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

        if ($syncWorkbook) {
            app(RaportLegerSyncService::class)->syncMasterWorkbookIfApplicable((int) $result->school_id);
        }

        return $result;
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
