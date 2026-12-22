<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'course_class_id',
        'schedule_id',
        'session_date',
        'start_time',
        'end_time',
        'topic',
        'qr_token',
        'qr_expires_at',
        'verified_by_teacher_at',
        'verified_by',
    ];

    protected $hidden = [
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'qr_expires_at' => 'datetime',
            'verified_by_teacher_at' => 'datetime',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class, 'schedule_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ClassAttendance::class);
    }

    public function isQrValid(string $token): bool
    {
        return $this->qr_token
            && hash_equals($this->qr_token, $token)
            && ($this->qr_expires_at === null || now()->lte($this->qr_expires_at));
    }
}
