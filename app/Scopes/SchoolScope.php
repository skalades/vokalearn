<?php

namespace App\Scopes;

use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // Avoid resolving auth()->user() on the User model itself to prevent infinite recursion.
        if ($model->getTable() === 'users') {
            $contextId = app(TenantContext::class)->schoolId();
            if ($contextId !== null) {
                $builder->where($model->getTable().'.school_id', '=', $contextId);
            }

            return;
        }

        $schoolId = app(TenantContext::class)->schoolId();

        if ($schoolId !== null) {
            $builder->where($model->getTable().'.school_id', '=', $schoolId);
        }
    }
}
