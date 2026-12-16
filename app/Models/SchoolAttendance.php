<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolAttendance extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'attendance_date',
        'checkin_at',
        'checkout_at',
        'checkin_lat',
        'checkin_lng',
        'checkout_lat',
        'checkout_lng',
        'checkin_photo_path',
        'checkout_photo_path',
        'face_match_score',
        'gate_status',
        'final_status',
        'attended_sessions_count',
        'total_sessions_count',
        'request_reason',
        'attachment_path',
        'approval_status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date:Y-m-d',
            'checkin_at' => 'datetime',
            'checkout_at' => 'datetime',
            'checkin_lat' => 'float',
            'checkin_lng' => 'float',
            'checkout_lat' => 'float',
            'checkout_lng' => 'float',
            'face_match_score' => 'float',
            'attended_sessions_count' => 'integer',
            'total_sessions_count' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
