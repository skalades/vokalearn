<?php

namespace App\Traits;

use App\Models\School;
use App\Scopes\SchoolScope;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model) {
            if (empty($model->school_id)) {
                $schoolId = app(TenantContext::class)->schoolId();
                if ($schoolId !== null) {
                    $model->school_id = $schoolId;
                }
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
