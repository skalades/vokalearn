<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'semester',
        'start_date',
        'end_date',
        'is_active',
        'report_release_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'report_release_at' => 'datetime',
        ];
    }

    public function isReportReleased(): bool
    {
        return $this->report_release_at !== null && now()->gte($this->report_release_at);
    }

    public function courseClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function scopeChronologicalDesc(Builder $query): Builder
    {
        return $query->orderByDesc('academic_years.name')
            ->orderByRaw("CASE WHEN academic_years.semester = 'genap' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('academic_years.id');
    }

    public function scopeChronologicalAsc(Builder $query): Builder
    {
        return $query->orderBy('academic_years.name')
            ->orderByRaw("CASE WHEN academic_years.semester = 'genap' THEN 2 ELSE 1 END ASC")
            ->orderBy('academic_years.id');
    }

    public function getLabelAttribute(): string
    {
        return "{$this->name} (".ucfirst($this->semester).')';
    }
}
