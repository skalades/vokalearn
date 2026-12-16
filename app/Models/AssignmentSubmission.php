<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'assignment_id',
        'student_id',
        'submission_text',
        'file_path',
        'media_meta',
        'notes',
        'rubric_scores',
        'final_score',
        'teacher_feedback',
        'is_portfolio',
        'portfolio_title',
        'submitted_at',
        'graded_at',
        'graded_by',
    ];

    protected function casts(): array
    {
        return [
            'media_meta' => 'array',
            'rubric_scores' => 'array',
            'final_score' => 'float',
            'is_portfolio' => 'boolean',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
