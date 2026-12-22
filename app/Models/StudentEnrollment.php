<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrollment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'student_id',
        'class_id',
        'status',
        'promoted_at',
    ];

    protected function casts(): array
    {
        return [
            'promoted_at' => 'datetime',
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

    public function scopeChronologicalDesc(Builder $query): Builder
    {
        return $query->orderByDesc(
            AcademicYear::withoutGlobalScopes()
                ->select('name')
                ->whereColumn('academic_years.id', 'student_enrollments.academic_year_id')
                ->limit(1)
        )->orderByDesc(
            AcademicYear::withoutGlobalScopes()
                ->selectRaw("CASE WHEN semester = 'genap' THEN 2 ELSE 1 END")
                ->whereColumn('academic_years.id', 'student_enrollments.academic_year_id')
                ->limit(1)
        )->orderByDesc('student_enrollments.id');
    }

    public function scopeChronologicalAsc(Builder $query): Builder
    {
        return $query->orderBy(
            AcademicYear::withoutGlobalScopes()
                ->select('name')
                ->whereColumn('academic_years.id', 'student_enrollments.academic_year_id')
                ->limit(1)
        )->orderBy(
            AcademicYear::withoutGlobalScopes()
                ->selectRaw("CASE WHEN semester = 'genap' THEN 2 ELSE 1 END")
                ->whereColumn('academic_years.id', 'student_enrollments.academic_year_id')
                ->limit(1)
        )->orderBy('student_enrollments.id');
    }
}
