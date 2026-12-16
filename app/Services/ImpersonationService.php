<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ImpersonationService
{
    private const SESSION_KEY = 'vokalearn_impersonator_id';

    public function __construct(protected AuditService $audit) {}

    public function start(User $impersonator, User $target): void
    {
        if (! $impersonator->isSuperAdmin() || ! $impersonator->is_active || $this->isImpersonating()) {
            abort(403, 'Sesi impersonasi tidak diizinkan.');
        }

        session([self::SESSION_KEY => $impersonator->id]);

        $this->audit->record(
            action: 'impersonation.started',
            model: $target,
            newValues: ['impersonator_id' => $impersonator->id, 'target_role' => $target->role],
            schoolId: $target->school_id
        );

        Auth::login($target);
        if (request()->hasSession()) {
            request()->session()->regenerate();
            request()->session()->put(self::SESSION_KEY, $impersonator->id);
        }
        app(TenantContext::class)->setSchool($target->school);
    }

    public function leave(): ?User
    {
        $originalId = session()->pull(self::SESSION_KEY);

        if (! $originalId) {
            return null;
        }

        $original = User::find($originalId);
        if (! $original || ! $original->is_active || ! $original->isSuperAdmin()) {
            Auth::logout();

            return null;
        }

        $this->audit->record(
            action: 'impersonation.ended',
            model: Auth::user(),
            newValues: ['restored_user_id' => $original->id],
            schoolId: Auth::user()?->school_id
        );

        Auth::login($original);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }
        app(TenantContext::class)->clear();

        return $original;
    }

    public function isImpersonating(): bool
    {
        return session()->has(self::SESSION_KEY);
    }
}
