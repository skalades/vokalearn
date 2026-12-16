<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class P5Assessment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'p5_project_id',
        'student_id',
        'dimension_scores',
        'predicate',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'dimension_scores' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(P5Project::class, 'p5_project_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
