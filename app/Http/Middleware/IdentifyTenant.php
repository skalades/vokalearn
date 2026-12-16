<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = app(TenantContext::class);

        if (! Auth::check()) {
            $tenant->clear();

            return $next($request);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
            ]);
        }

        if ($user->isSuperAdmin()) {
            $tenant->clear();

            return $next($request);
        }

        $school = $user->school;

        if (! $school || ! $school->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Sekolah Anda sedang non-aktif atau tidak ditemukan.',
            ]);
        }

        $tenant->setSchool($school);

        $tz = $school->timezone ?: 'Asia/Jakarta';
        config(['app.timezone' => $tz]);
        @date_default_timezone_set($tz);

        return $next($request);
    }
}
