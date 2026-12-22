<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningModule extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'course_class_id',
        'learning_objective_id',
        'title',
        'description',
        'order_index',
        'is_sequential',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'order_index' => 'integer',
            'is_sequential' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function learningObjective(): BelongsTo
    {
        return $this->belongsTo(LearningObjective::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class, 'module_id')->orderBy('order_index');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'module_id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'module_id');
    }

    public function isUnlockedFor(Student $student): bool
    {
        if (! $this->is_published) {
            return false;
        }

        if (! $this->is_sequential || $this->order_index <= 1) {
            return true;
        }

        $previousModules = self::where('course_class_id', $this->course_class_id)
            ->where('is_published', true)
            ->where('order_index', '<', $this->order_index)
            ->orderByDesc('order_index')
            ->get();

        if ($previousModules->isEmpty()) {
            return true;
        }

        $kktp = (float) ($this->courseClass?->subject?->kktp ?? 75);

        foreach ($previousModules as $previousModule) {
            $materialIds = $previousModule->materials()->pluck('id');
            if ($materialIds->isNotEmpty()) {
                $completedCount = MaterialProgress::where('student_id', $student->id)
                    ->whereIn('material_id', $materialIds)
                    ->whereNotNull('completed_at')
                    ->count();

                if ($completedCount < $materialIds->count()) {
                    return false;
                }
            }

            $previousQuizzes = $previousModule->exams()
                ->where('is_published', true)
                ->where('exam_type', '!=', 'remedial')
                ->get();

            if ($previousQuizzes->isNotEmpty()) {
                foreach ($previousQuizzes as $quiz) {
                    $passed = ExamAttempt::where('exam_id', $quiz->id)
                        ->where('student_id', $student->id)
                        ->where('status', 'graded')
                        ->where('score', '>=', $kktp)
                        ->exists();

                    if (! $passed) {
                        $passed = RemedialRecord::where('course_class_id', $this->course_class_id)
                            ->where('student_id', $student->id)
                            ->where('source_type', 'exam')
                            ->where('source_id', $quiz->id)
                            ->where('status', 'tuntas')
                            ->exists();
                    }

                    if (! $passed) {
                        return false;
                    }
                }
            }

            // Stop walking backwards once we reach an unlocked/non-sequential entry-point module
            if (! $previousModule->is_sequential) {
                break;
            }
        }

        return true;
    }
}
