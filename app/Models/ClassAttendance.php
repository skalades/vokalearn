<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassAttendance extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'class_session_id',
        'student_id',
        'status',
        'is_gate_mismatch',
        'checkin_method',
        'notes',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'is_gate_mismatch' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
