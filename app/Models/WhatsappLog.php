<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class WhatsappLog extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'recipient_phone',
        'recipient_name',
        'category',
        'dedup_key',
        'message',
        'status',
        'provider_response',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
