<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSchedule extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'course_class_id',
        'day_of_week',
        'start_slot_id',
        'end_slot_id',
        'jp_count',
        'room_name',
        'session_mode',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'jp_count' => 'integer',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function startSlot(): BelongsTo
    {
        return $this->belongsTo(LessonSlot::class, 'start_slot_id');
    }

    public function endSlot(): BelongsTo
    {
        return $this->belongsTo(LessonSlot::class, 'end_slot_id');
    }

    public function dayName(): string
    {
        return match ((int) $this->day_of_week) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => '-',
        };
    }
}
