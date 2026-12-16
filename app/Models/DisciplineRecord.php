<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineRecord extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'recorded_by',
        'record_date',
        'category',
        'points',
        'notes',
        'counseling_action',
        'parent_summon_issued_at',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'points' => 'integer',
            'parent_summon_issued_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
