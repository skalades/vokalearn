<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'course_class_id',
        'module_id',
        'title',
        'description',
        'exam_type',
        'is_makeup',
        'token',
        'duration_minutes',
        'start_at',
        'end_at',
        'shuffle_questions',
        'shuffle_options',
        'max_attempts',
        'is_published',
    ];

    protected $hidden = [
        'token',
    ];

    protected function casts(): array
    {
        return [
            'is_makeup' => 'boolean',
            'duration_minutes' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'max_attempts' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return config("vokalearn.exam_types.{$this->exam_type}", strtoupper($this->exam_type));
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class, 'module_id');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('order_index');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(QuestionBank::class, 'exam_questions', 'exam_id', 'question_bank_id')
            ->withPivot(['order_index', 'points_override'])
            ->orderBy('exam_questions.order_index');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isOpen(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        $now = now();
        if ($this->start_at && $now->lt($this->start_at)) {
            return false;
        }
        if ($this->end_at && $now->gt($this->end_at)) {
            return false;
        }

        return true;
    }
}
