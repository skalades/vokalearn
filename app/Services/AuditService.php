<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public function record(
        string $action,
        ?Model $model = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $schoolId = null
    ): AuditLog {
        $resolvedSchoolId = $schoolId
            ?? ($model && isset($model->school_id) ? (int) $model->school_id : null)
            ?? app(TenantContext::class)->schoolId();

        return AuditLog::create([
            'school_id' => $resolvedSchoolId,
            'actor_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $model ? $model::class : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
