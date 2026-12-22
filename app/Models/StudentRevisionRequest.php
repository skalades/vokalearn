<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRevisionRequest extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'requested_by_user_id',
        'request_type',
        'subject_final_grade_id',
        'academic_year_id',
        'school_class_id',
        'target_field',
        'old_value',
        'proposed_value',
        'approved_value',
        'reason',
        'attachment_path',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'reviewer_notes',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function subjectFinalGrade(): BelongsTo
    {
        return $this->belongsTo(SubjectFinalGrade::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => 'Menunggu',
        };
    }

    public function fieldLabel(): string
    {
        $map = [
            'numeric_score' => 'Nilai Akhir Mapel',
            'competency_strength' => 'Deskripsi Penguasaan',
            'competency_guidance' => 'Deskripsi Pendampingan',
            'name' => 'Nama Lengkap',
            'gender' => 'Jenis Kelamin',
            'birth_place' => 'Tempat Lahir',
            'birth_date' => 'Tanggal Lahir',
            'religion' => 'Agama',
            'family_status' => 'Status dalam Keluarga',
            'child_order' => 'Anak Ke',
            'address' => 'Alamat Siswa',
            'phone' => 'Nomor Telepon Siswa',
            'origin_school' => 'Sekolah Asal',
            'father_name' => 'Nama Ayah',
            'father_occupation' => 'Pekerjaan Ayah',
            'mother_name' => 'Nama Ibu',
            'mother_occupation' => 'Pekerjaan Ibu',
            'parent_address' => 'Alamat Orang Tua',
            'parent_phone_wa' => 'Nomor WhatsApp Orang Tua',
            'guardian_name' => 'Nama Wali',
            'guardian_address' => 'Alamat Wali',
            'guardian_phone' => 'Nomor Telepon Wali',
            'guardian_occupation' => 'Pekerjaan Wali',
        ];

        return $map[$this->target_field] ?? ucwords(str_replace('_', ' ', $this->target_field));
    }
}
