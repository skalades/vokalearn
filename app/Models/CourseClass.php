<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseClass extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'class_id',
        'subject_id',
        'teacher_id',
        'co_teacher_id',
        'weekly_jp',
        'grading_weights',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weekly_jp' => 'integer',
            'grading_weights' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function coTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'co_teacher_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(LearningModule::class)->orderBy('order_index');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    public function finalGrades(): HasMany
    {
        return $this->hasMany(SubjectFinalGrade::class);
    }

    public function resolvedWeights(): array
    {
        return array_merge(
            config('vokalearn.default_grading_weights'),
            $this->grading_weights ?? []
        );
    }
}
