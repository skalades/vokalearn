<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningMaterial extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'module_id',
        'title',
        'content_type',
        'body',
        'file_path',
        'video_url',
        'external_url',
        'order_index',
    ];

    protected function casts(): array
    {
        return [
            'order_index' => 'integer',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class, 'module_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class, 'material_id');
    }

    public function isCompletedBy(Student $student): bool
    {
        return $this->progress()
            ->where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->exists();
    }

    public function embedVideoUrl(): ?string
    {
        $url = $this->video_url;
        if (! $url) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }

        if (preg_match('~drive\.google\.com/file/d/([^/]+)~', $url, $m)) {
            return 'https://drive.google.com/file/d/'.$m[1].'/preview';
        }

        return $url;
    }
}
