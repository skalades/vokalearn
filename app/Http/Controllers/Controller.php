<?php

namespace App\Http\Controllers;

use App\Services\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Build an `exists` validation rule scoped to the active tenant school.
     */
    protected function tenantExists(string $table, string $column = 'id'): Exists
    {
        $schoolId = app(TenantContext::class)->schoolId();
        $rule = Rule::exists($table, $column);

        return $schoolId !== null ? $rule->where('school_id', $schoolId) : $rule;
    }
}
