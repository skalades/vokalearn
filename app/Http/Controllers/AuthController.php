<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\ImpersonationService;
use App\Services\VokaTrackIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRouteName());
        }

        return view('auth.login', [
            'modules' => $this->loginModules(),
            'demoAccounts' => app()->isLocal() ? $this->localDemoAccounts() : [],
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $identifier = trim((string) $credentials['email']);
        $password = (string) $credentials['password'];
        $throttleKey = 'login:'.Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $user = $this->authenticateByIdentifier($identifier, $password, $request->boolean('remember'));

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'email' => 'NIS/NISN, email, atau kata sandi tidak sesuai. Periksa kembali lalu coba lagi.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        if (! $user->is_active) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin Sekolah untuk aktivasi.',
            ])->onlyInput('email');
        }

        if (! $user->isSuperAdmin() && (! $user->school || ! $user->school->is_active)) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Sekolah Anda sedang non-aktif. Hubungi pengelola platform.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route($user->dashboardRouteName());
    }

    /**
     * Authenticate using email (all roles) or NIS/NISN (students).
     */
    private function authenticateByIdentifier(string $identifier, string $password, bool $remember): ?User
    {
        if (str_contains($identifier, '@')) {
            $matched = Auth::attempt([
                'email' => Str::lower($identifier),
                'password' => $password,
            ], $remember);

            return $matched ? Auth::user() : null;
        }

        $candidates = Student::withoutGlobalScopes()
            ->with(['user.school'])
            ->where(function ($q) use ($identifier) {
                $q->where('nisn', $identifier)
                    ->orWhere('nis', $identifier);
            })
            ->limit(10)
            ->get();

        foreach ($candidates as $student) {
            $user = $student->user;
            if (! $user || ! Hash::check($password, $user->password)) {
                continue;
            }

            Auth::login($user, $remember);

            return $user;
        }

        return null;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function leaveImpersonation(ImpersonationService $impersonation): RedirectResponse
    {
        $original = $impersonation->leave();
        if (! $original) {
            return redirect()->route('login');
        }

        return redirect()->route($original->dashboardRouteName())->with('success', 'Berhasil kembali ke akun Super Admin.');
    }

    public function ssoVokaTrack(Request $request, VokaTrackIntegrationService $vokaTrack): RedirectResponse
    {
        $token = (string) $request->input('token', '');
        $user = $vokaTrack->consumeSsoToken($token);

        if (! $user || ! $user->is_active || (! $user->isSuperAdmin() && (! $user->school || ! $user->school->is_active))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Token SSO VokaTrack tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRouteName())->with('success', 'Masuk melalui SSO VokaTrack.');
    }

    public function launchVokaTrackSso(Request $request, VokaTrackIntegrationService $vokaTrack): RedirectResponse
    {
        if ($request->user()?->isSuperAdmin()) {
            abort(403, 'Akun Super Admin tidak diizinkan membuka sesi SSO sekolah.');
        }

        $apiUrl = rtrim((string) config('vokalearn.vokatrack.api_url'), '/');
        if ($apiUrl === '' || (string) config('vokalearn.vokatrack.sso_secret', '') === '') {
            return back()->with('error', 'Integrasi SSO VokaTrack belum dikonfigurasi pada server.');
        }

        $token = $vokaTrack->generateSsoToken($request->user());

        return redirect()->away("{$apiUrl}/sso/vokalearn?token=".urlencode($token));
    }

    /**
     * @return array<int, array{index: string, short_label: string, title: string, description: string}>
     */
    private function loginModules(): array
    {
        return [
            [
                'index' => '01',
                'short_label' => 'Presensi',
                'title' => 'Presensi Dua Lapis',
                'description' => 'Kehadiran gerbang dan ruang kelas dengan verifikasi lokasi serta QR sesi.',
            ],
            [
                'index' => '02',
                'short_label' => 'Ujian CBT',
                'title' => 'Ujian CBT & Remedial',
                'description' => 'Asesmen daring terpantau dengan deteksi otomatis KKTP dan tindak lanjut remedial.',
            ],
            [
                'index' => '03',
                'short_label' => 'Rapor & P5',
                'title' => 'Rapor Merdeka & Proyek P5',
                'description' => 'Rekap nilai kejuruan, capaian kompetensi, serta penilaian proyek profil pelajar.',
            ],
            [
                'index' => '04',
                'short_label' => 'Sertifikat',
                'title' => 'E-Sertifikat & Portofolio',
                'description' => 'Arsip karya kompetensi siswa dengan verifikasi QR publik untuk DUDI dan orang tua.',
            ],
        ];
    }

    /**
     * @return array<int, array{role: string, email: string, target_module: int}>
     */
    private function localDemoAccounts(): array
    {
        return [
            ['role' => 'Super Admin', 'email' => 'superadmin@vokalearn.id', 'target_module' => 0],
            ['role' => 'Admin Sekolah', 'email' => 'admin@smkn2garut.vokalearn.id', 'target_module' => 0],
            ['role' => 'Guru Mapel', 'email' => 'herdi@smkn2garut.vokalearn.id', 'target_module' => 1],
            ['role' => 'Wali Kelas', 'email' => 'walikelas@smkn2garut.vokalearn.id', 'target_module' => 2],
            ['role' => 'Siswa', 'email' => 'siswa@smkn2garut.vokalearn.id', 'target_module' => 1],
            ['role' => 'Orang Tua', 'email' => 'ortu@smkn2garut.vokalearn.id', 'target_module' => 3],
        ];
    }
}
