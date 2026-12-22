@php
    $rolePerspectives = $rolePerspectives ?? [];
    $sessionError = session('error');
    $emailError = $errors->first('email');
    $passwordError = $errors->first('password');
    $hasAuthError = filled($sessionError) || $errors->any();

    $summaryItems = [];
    if (filled($sessionError)) {
        $summaryItems[] = ['target' => 'email', 'message' => $sessionError];
    }
    foreach (['email' => $emailError, 'password' => $passwordError] as $field => $msg) {
        if (filled($msg)) {
            $summaryItems[] = ['target' => $field, 'message' => $msg];
        }
    }
    foreach ($errors->all() as $msg) {
        if ($msg !== $emailError && $msg !== $passwordError) {
            $summaryItems[] = ['target' => 'email', 'message' => $msg];
        }
    }

    $emailDescribedBy = $emailError ? 'email-error' : 'email-helper';
    $passwordDescribedBy = $passwordError ? 'password-error' : null;
@endphp

<div
    id="login-card"
    class="vl-animate-enter vl-delay-1 w-full max-w-[448px] sm:max-w-lg lg:max-w-[448px] bg-white rounded-2xl border border-[#0B2D5C]/15 shadow-md shadow-[#0B2D5C]/8 overflow-hidden"
>
    <div class="relative h-1.5 w-full bg-[#0B2D5C]" aria-hidden="true">
        <div class="flex h-full w-full">
            <span class="h-full w-[30%] bg-[#7CA5D6]"></span>
            <span class="h-full w-[70%] bg-[#FBBF24]"></span>
        </div>
        <span
            id="login-readiness-bar"
            class="pointer-events-none absolute inset-0 bg-[#FBBF24] origin-left scale-x-0 transition-transform duration-300 ease-out motion-reduce:transition-none"
        ></span>
    </div>

    <div class="p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-[clamp(1.5rem,1.25rem+0.9vw,1.875rem)] font-extrabold font-space text-[#0B2D5C] tracking-tight leading-tight text-balance">
                Masuk ke Portal
            </h1>
            <p class="text-sm text-slate-600 mt-1.5 leading-relaxed">
                Siswa dapat masuk dengan NIS atau NISN. Guru dan staf menggunakan email sekolah.
            </p>
        </div>

        @if(session('success'))
            <div role="status" class="mb-4 px-3.5 py-3 rounded-xl bg-emerald-50 border border-emerald-700 text-emerald-900 text-sm font-semibold flex items-start gap-2.5">
                <svg width="18" height="18" class="w-[18px] h-[18px] shrink-0 mt-0.5 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.25 2.25L15.75 9.75" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div role="status" class="mb-4 px-3.5 py-3 rounded-xl bg-sky-50 border border-sky-700 text-sky-900 text-sm font-semibold flex items-start gap-2.5">
                <svg width="18" height="18" class="w-[18px] h-[18px] shrink-0 mt-0.5 text-sky-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="M12 11v5m0-8h.01" />
                </svg>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        <div
            id="login-error-summary"
            role="alert"
            tabindex="-1"
            aria-labelledby="login-error-title"
            data-focus-on-load="{{ $hasAuthError ? 'true' : 'false' }}"
            class="{{ $hasAuthError ? 'vl-alert-shake' : 'hidden' }} mb-5 px-4 py-3.5 rounded-xl bg-rose-50 border border-rose-600 text-rose-900 text-sm focus:outline-2 focus:outline-offset-2 focus:outline-rose-700"
        >
            <div class="flex items-start gap-2.5">
                <svg width="18" height="18" class="w-[18px] h-[18px] shrink-0 mt-0.5 text-rose-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="M12 8v5m0 3h.01" />
                </svg>
                <div class="min-w-0 flex-1">
                    <p id="login-error-title" class="font-bold text-rose-900 leading-snug">
                        Periksa kembali data masuk Anda
                    </p>
                    <ul id="login-error-list" class="mt-1.5 space-y-1">
                        @foreach($summaryItems as $item)
                            <li>
                                <a
                                    href="#{{ $item['target'] }}"
                                    class="block w-full py-0.5 font-medium text-rose-800 underline underline-offset-2 hover:text-rose-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700 rounded-xs"
                                >
                                    {{ $item['message'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <form id="login-form" action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-bold text-[#0B2D5C] mb-1.5">
                    NIS / NISN atau Email Sekolah
                </label>
                <div class="relative group">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 group-focus-within:text-[#0B2D5C] transition-colors duration-150">
                        <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7l8.5 6 8.5-6" />
                        </svg>
                    </span>
                    <input
                        id="email"
                        type="text"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        @unless($hasAuthError) autofocus @endunless
                        inputmode="text"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        placeholder="0077127165 atau nama@sekolah.id"
                        data-default-placeholder="0077127165 atau nama@sekolah.id"
                        aria-describedby="{{ $emailDescribedBy }}"
                        @if($emailError) aria-invalid="true" @endif
                        class="w-full min-h-[46px] touch-manipulation rounded-xl border {{ $emailError ? 'border-rose-600 bg-rose-50/40' : 'border-slate-500 bg-white' }} pl-10 pr-3.5 py-2.5 text-base sm:text-sm text-slate-900 placeholder:text-slate-500 transition-colors duration-150 focus:border-[#0B2D5C] focus:outline-2 focus:outline-offset-2 focus:outline-[#0B2D5C]"
                    >
                    <span
                        id="email-valid-badge"
                        hidden
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-emerald-700"
                    >
                        <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.25 2.25L15.75 9.75" />
                        </svg>
                    </span>
                </div>
                <p
                    id="email-error"
                    role="alert"
                    class="{{ $emailError ? '' : 'hidden' }} mt-1.5 text-[13px] font-semibold text-rose-800 leading-snug"
                >
                    {{ $emailError }}
                </p>
                <p
                    id="email-helper"
                    data-default-helper="Siswa cukup ketik NIS atau NISN. Guru, Wali Kelas, Orang Tua, dan Staf tetap pakai email."
                    class="{{ $emailError ? 'hidden' : '' }} mt-1.5 text-[13px] text-slate-600 leading-snug"
                >
                    Siswa cukup ketik NIS atau NISN. Guru, Wali Kelas, Orang Tua, dan Staf tetap pakai email.
                </p>
            </div>

            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="password" class="block text-sm font-bold text-[#0B2D5C]">
                        Kata Sandi
                    </label>
                    <span
                        id="caps-lock-warning"
                        role="status"
                        aria-live="polite"
                        hidden
                        class="inline-flex items-center gap-1 rounded-md bg-amber-50 border border-amber-700 px-2 py-0.5 text-xs font-bold text-amber-900"
                    >
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 text-amber-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4l7 8h-4v5H9v-5H5l7-8z" />
                            <path stroke-linecap="round" d="M9 20h6" />
                        </svg>
                        <span>Caps Lock aktif</span>
                    </span>
                </div>

                <div class="relative group">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 group-focus-within:text-[#0B2D5C] transition-colors duration-150">
                        <svg width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <rect x="4.5" y="10.5" width="15" height="9.5" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10.5V7.5a4 4 0 018 0v3" />
                        </svg>
                    </span>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        @if($passwordDescribedBy) aria-describedby="{{ $passwordDescribedBy }}" @endif
                        @if($passwordError) aria-invalid="true" @endif
                        class="w-full min-h-[46px] touch-manipulation rounded-xl border {{ $passwordError ? 'border-rose-600 bg-rose-50/40' : 'border-slate-500 bg-white' }} pl-10 pr-12 py-2.5 text-base sm:text-sm text-slate-900 placeholder:text-slate-500 transition-colors duration-150 focus:border-[#0B2D5C] focus:outline-2 focus:outline-offset-2 focus:outline-[#0B2D5C]"
                    >
                    <button
                        type="button"
                        id="toggle-password"
                        aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 inline-flex items-center justify-center w-11 min-h-[44px] touch-manipulation rounded-r-xl text-slate-600 hover:text-[#0B2D5C] active:bg-[#F3F6FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] transition-colors duration-150"
                    >
                        <svg id="icon-eye-open" width="18" height="18" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg id="icon-eye-closed" width="18" height="18" class="hidden w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.58 10.58a3 3 0 004.24 4.24" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.77 9.77 0 0112 4.88c6 0 9.75 7.12 9.75 7.12a17.6 17.6 0 01-3.11 3.94" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.23 6.23A17.75 17.75 0 002.25 12s3.75 7.12 9.75 7.12a9.9 9.9 0 004.1-.88" />
                        </svg>
                    </button>
                </div>
                <p
                    id="password-error"
                    role="alert"
                    class="{{ $passwordError ? '' : 'hidden' }} mt-1.5 text-[13px] font-semibold text-rose-800 leading-snug"
                >
                    {{ $passwordError }}
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                <label for="remember" class="inline-flex items-center gap-2.5 min-h-[44px] py-1.5 pr-2 touch-manipulation text-sm font-medium text-slate-700 select-none">
                    <input
                        id="remember"
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="w-5 h-5 rounded-md border border-slate-500 text-[#0B2D5C] accent-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                    >
                    <span>Ingat sesi saya</span>
                </label>

                <button
                    type="button"
                    id="login-help-toggle"
                    aria-expanded="false"
                    aria-controls="login-help-panel"
                    class="inline-flex items-center min-h-[44px] px-1.5 py-2 touch-manipulation text-sm font-semibold text-[#0B2D5C] hover:underline active:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] rounded-lg"
                >
                    Kendala masuk?
                </button>
            </div>

            <div
                id="login-help-panel"
                hidden
                class="vl-panel-enter rounded-xl bg-[#F3F6FB] border border-[#0B2D5C]/15 px-3.5 py-3 text-[13px] text-slate-700 leading-relaxed"
            >
                <p class="font-bold text-[#0B2D5C]">Bantuan Akses Akun</p>
                <p class="mt-1">
                    Siswa dapat masuk dengan NIS atau NISN. Reset kata sandi, cek NIS/NISN, atau aktivasi akun dilakukan melalui Admin Sekolah atau Wali Kelas.
                </p>
            </div>

            <x-button
                id="login-submit-btn"
                type="submit"
                variant="primary"
                size="lg"
                class="w-full min-h-[48px] text-[15px] touch-manipulation"
            >
                <svg id="login-spinner" width="18" height="18" class="hidden w-[18px] h-[18px] animate-spin motion-reduce:animate-none shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
                </svg>
                <span id="login-submit-text">Masuk VokaLearn</span>
            </x-button>
        </form>
    </div>
</div>
