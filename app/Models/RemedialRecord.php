<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemedialRecord extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'course_class_id',
        'student_id',
        'learning_objective_id',
        'source_type',
        'source_id',
        'initial_score',
        'kktp',
        'remedial_score',
        'status',
        'remedial_exam_id',
        'remedial_assignment_id',
    ];

    protected function casts(): array
    {
        return [
            'initial_score' => 'float',
            'kktp' => 'float',
            'remedial_score' => 'float',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function learningObjective(): BelongsTo
    {
        return $this->belongsTo(LearningObjective::class);
    }

    public function remedialExam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'remedial_exam_id');
    }

    public function remedialAssignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'remedial_assignment_id');
    }
}
