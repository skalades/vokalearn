<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttempt extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'student_id',
        'question_order',
        'started_at',
        'submitted_at',
        'answers',
        'score',
        'needs_manual_grading',
        'tab_switch_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'question_order' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'answers' => 'array',
            'score' => 'float',
            'needs_manual_grading' => 'boolean',
            'tab_switch_count' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function expiresAt(): Carbon
    {
        $minutes = (int) ($this->exam?->duration_minutes ?? 60);

        return $this->started_at->copy()->addMinutes($minutes);
    }

    public function isExpired(): bool
    {
        return now()->gt($this->expiresAt());
    }
}
