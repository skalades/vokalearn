<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'student_id',
        'class_id',
        'homeroom_teacher_id',
        'headmaster_title',
        'headmaster_name',
        'headmaster_nip',
        'headmaster_signature_path',
        'phase',
        'sick_days',
        'permission_days',
        'absent_days',
        'extracurriculars',
        'achievements',
        'pkl_summary',
        'homeroom_notes',
        'promotion_decision',
        'issued_place',
        'issued_date',
        'verification_token',
        'published_at',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'sick_days' => 'integer',
            'permission_days' => 'integer',
            'absent_days' => 'integer',
            'extracurriculars' => 'array',
            'achievements' => 'array',
            'pkl_summary' => 'array',
            'issued_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function scopeReleased(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNotNull('published_at')
                ->orWhereHas('academicYear', fn ($ay) => $ay->whereNotNull('report_release_at')->where('report_release_at', '<=', now()));
        });
    }

    public function scopeChronologicalDesc(Builder $query): Builder
    {
        return $query->orderByDesc(
            AcademicYear::withoutGlobalScopes()
                ->select('name')
                ->whereColumn('academic_years.id', 'report_cards.academic_year_id')
                ->limit(1)
        )->orderByDesc(
            AcademicYear::withoutGlobalScopes()
                ->selectRaw("CASE WHEN semester = 'genap' THEN 2 ELSE 1 END")
                ->whereColumn('academic_years.id', 'report_cards.academic_year_id')
                ->limit(1)
        )->orderByDesc('report_cards.id');
    }

    public function scopeChronologicalAsc(Builder $query): Builder
    {
        return $query->orderBy(
            AcademicYear::withoutGlobalScopes()
                ->select('name')
                ->whereColumn('academic_years.id', 'report_cards.academic_year_id')
                ->limit(1)
        )->orderBy(
            AcademicYear::withoutGlobalScopes()
                ->selectRaw("CASE WHEN semester = 'genap' THEN 2 ELSE 1 END")
                ->whereColumn('academic_years.id', 'report_cards.academic_year_id')
                ->limit(1)
        )->orderBy('report_cards.id');
    }

    public function isReleased(): bool
    {
        return $this->published_at !== null || ($this->academicYear?->isReportReleased() ?? false);
    }
}
