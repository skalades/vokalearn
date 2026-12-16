<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AcademicHoliday extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'holiday_date',
        'name',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
        ];
    }
}
