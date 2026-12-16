<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'module_id',
        'learning_objective_id',
        'title',
        'instructions',
        'type',
        'rubric_schema',
        'max_score',
        'due_at',
        'allow_late',
        'late_penalty_percent',
        'is_remedial',
    ];

    protected function casts(): array
    {
        return [
            'rubric_schema' => 'array',
            'max_score' => 'float',
            'due_at' => 'datetime',
            'allow_late' => 'boolean',
            'late_penalty_percent' => 'integer',
            'is_remedial' => 'boolean',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class, 'module_id');
    }

    public function learningObjective(): BelongsTo
    {
        return $this->belongsTo(LearningObjective::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->greaterThan($this->due_at);
    }
}
