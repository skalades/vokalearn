<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class P5Project extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'grade_level',
        'theme',
        'title',
        'description',
        'dimensions',
        'elements',
        'coordinator_id',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'dimensions' => 'array',
            'elements' => 'array',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'coordinator_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(P5Assessment::class);
    }
}
