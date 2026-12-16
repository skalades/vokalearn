<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'created_by',
        'title',
        'body',
        'target_roles',
        'is_pinned',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'target_roles' => 'array',
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
