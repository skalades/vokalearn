<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class LessonSlot extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'day_group',
        'slot_number',
        'label',
        'start_time',
        'end_time',
        'is_break',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'is_break' => 'boolean',
        ];
    }

    public function getDisplayLabelAttribute(): string
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return ($this->label ?: "JP {$this->slot_number}")." ({$start}-{$end})";
    }
}
