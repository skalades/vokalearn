<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectFinalGrade extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'course_class_id',
        'student_id',
        'formative_score',
        'summative_score',
        'pts_score',
        'pas_score',
        'attendance_score',
        'numeric_score',
        'competency_strength',
        'competency_guidance',
        'competency_description',
        'status',
        'submitted_at',
        'locked_by',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'formative_score' => 'float',
            'summative_score' => 'float',
            'pts_score' => 'float',
            'pas_score' => 'float',
            'attendance_score' => 'float',
            'numeric_score' => 'float',
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
}
