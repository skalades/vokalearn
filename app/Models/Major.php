<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Major extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'code',
        'name',
        'program_duration_years',
        'head_teacher_id',
    ];

    protected function casts(): array
    {
        return [
            'program_duration_years' => 'integer',
        ];
    }

    public function headTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'head_teacher_id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function maxGradeLevel(): int
    {
        return $this->program_duration_years === 4 ? 13 : 12;
    }
}
