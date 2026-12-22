<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'user_id',
        'major_id',
        'current_class_id',
        'parent_user_id',
        'nis',
        'nisn',
        'gender',
        'birth_place',
        'birth_date',
        'religion',
        'family_status',
        'child_order',
        'address',
        'phone',
        'origin_school',
        'accepted_class_name',
        'accepted_date',
        'father_name',
        'mother_name',
        'parent_address',
        'entry_year',
        'status',
        'is_on_pkl',
        'pkl_company_name',
        'pkl_started_at',
        'pkl_ended_at',
        'pkl_result_summary',
        'parent_phone_wa',
        'father_occupation',
        'mother_occupation',
        'guardian_name',
        'guardian_address',
        'guardian_phone',
        'guardian_occupation',
        'lck_register_number',
        'face_descriptor',
    ];

    protected $hidden = [
        'face_descriptor',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'child_order' => 'integer',
            'accepted_date' => 'date',
            'entry_year' => 'integer',
            'is_on_pkl' => 'boolean',
            'pkl_started_at' => 'date',
            'pkl_ended_at' => 'date',
            'pkl_result_summary' => 'array',
            'face_descriptor' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function currentClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'current_class_id');
    }

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function schoolAttendances(): HasMany
    {
        return $this->hasMany(SchoolAttendance::class);
    }

    public function classAttendances(): HasMany
    {
        return $this->hasMany(ClassAttendance::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function remedialRecords(): HasMany
    {
        return $this->hasMany(RemedialRecord::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function gatePasses(): HasMany
    {
        return $this->hasMany(GatePass::class);
    }

    public function disciplineRecords(): HasMany
    {
        return $this->hasMany(DisciplineRecord::class);
    }

    public function revisionRequests(): HasMany
    {
        return $this->hasMany(StudentRevisionRequest::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function subjectFinalGrades(): HasMany
    {
        return $this->hasMany(SubjectFinalGrade::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('status'), 'aktif')
            ->whereHas('user', fn (Builder $u) => $u->where('is_active', true));
    }

    public function isAlumni(): bool
    {
        return $this->status === 'lulus';
    }
}
