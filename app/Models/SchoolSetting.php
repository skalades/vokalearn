<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $setting) => School::flushSettingsMemo($setting->school_id));
        static::deleted(fn (self $setting) => School::flushSettingsMemo($setting->school_id));
    }
}
