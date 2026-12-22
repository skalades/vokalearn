<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F3F6FB]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B2D5C">
    <meta name="sw-url" content="{{ asset('sw.js') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>{{ $title ?? 'VokaLearn | LMS SMK Terpadu' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh antialiased text-slate-800 bg-[#F3F6FB] selection:bg-[#FBBF24] selection:text-[#0B2D5C]">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:inline-flex focus:items-center focus:min-h-[44px] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[#0B2D5C] focus:text-[#FBBF24] focus:text-sm focus:font-bold focus:outline-2 focus:outline-offset-2 focus:outline-[#FBBF24]">
        Lewati ke konten utama
    </a>
    @php
        $user = auth()->user();
        $role = $user?->role;
        $isImpersonating = app(\App\Services\ImpersonationService::class)->isImpersonating();
        $activeLink = 'bg-[#FBBF24] text-[#0B2D5C] font-extrabold shadow-xs';
        $inactiveLink = 'text-[#C4D8F0] hover:text-white hover:bg-white/10 font-semibold';
        $initials = collect(explode(' ', trim($user?->name ?? 'VL')))->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp

    <div class="min-h-dvh flex flex-col lg:flex-row" x-data="{ mobileMenuOpen: false }" @keydown.escape.window="mobileMenuOpen = false">
        <!-- Mobile backdrop -->
        <div x-show="mobileMenuOpen" x-cloak @click="mobileMenuOpen = false" class="fixed inset-0 z-40 bg-[#071E3D]/65 lg:hidden"></div>

        <!-- Sidebar -->
        <aside id="sidebar-menu" :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" class="fixed inset-y-0 left-0 z-50 w-68 lg:w-64 bg-[#0B2D5C] text-slate-200 shrink-0 flex flex-col border-r border-white/10 lg:sticky lg:top-0 lg:h-dvh transition-transform duration-200">
            <div class="h-16 flex items-center justify-between gap-2 px-4 bg-[#071E3D] border-b border-white/10">
                <x-brand-mark size="sm" class="min-w-0" />
                <button type="button" aria-label="Tutup Menu" @click="mobileMenuOpen = false" class="lg:hidden min-w-[44px] min-h-[44px] -mr-2 inline-flex items-center justify-center rounded-xl text-[#DAE7F7] hover:text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] cursor-pointer shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Tenant Context -->
            <div class="px-5 py-3.5 bg-[#071E3D]/45 border-b border-white/10 flex items-center gap-3">
                <span class="w-2 h-2 rounded-full bg-[#FBBF24] shrink-0"></span>
                <div class="min-w-0">
                    @if($user?->school)
                        <p class="text-xs font-bold text-white truncate">{{ $user->school->name }}</p>
                        <p class="text-[11px] font-mono text-[#C4D8F0]">NPSN: {{ $user->school->npsn }} &bull; {{ $user->school->timezone }}</p>
                    @else
                        <p class="text-xs font-bold text-white truncate">VokaLearn Platform Cloud</p>
                        <p class="text-[11px] font-mono text-[#FBBF24]">Multi-Tenant Core</p>
                    @endif
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-1 text-xs custom-scrollbar">
                @if($role === 'super-admin')
                    <a href="{{ route('super-admin.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('super-admin.dashboard') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard Platform</span>
                    </a>
                    <a href="{{ route('super-admin.schools.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('super-admin.schools.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>Tenant Sekolah & Kuota</span>
                    </a>
                    <a href="{{ route('super-admin.audit') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('super-admin.audit') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Audit Log Platform</span>
                    </a>
                @endif

                @if($role === 'admin-sekolah')
                    <a href="{{ route('admin.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.dashboard') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3"/></svg>
                        <span>Dashboard Sekolah</span>
                    </a>
                    <a href="{{ route('admin.academic.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.academic.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span>Master Akademik</span>
                    </a>
                    <a href="{{ route('admin.schedules.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.schedules.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Slot JP & Jadwal</span>
                    </a>
                    <a href="{{ route('admin.exams.committee') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.exams.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>Panitia Ujian ASAS</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.users.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Pengguna & Dapodik</span>
                    </a>
                    <a href="{{ route('admin.promotions.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.promotions.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        <span>Kenaikan & Alumni</span>
                    </a>
                    <a href="{{ route('homeroom.leger.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.leger.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M9 3v18"/></svg>
                        <span>Buku Leger Kelas</span>
                    </a>
                    <a href="{{ route('homeroom.p5.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.p5.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Projek &amp; Rapor P5</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('admin.settings.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>Identitas & Libur</span>
                    </a>
                @endif

                @if($role === 'kepala-sekolah')
                    <a href="{{ route('principal.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('principal.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Dashboard Eksekutif</span>
                    </a>
                @endif

                @if($user?->hasRole('kepala-jurusan'))
                    <a href="{{ route('kajur.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('kajur.dashboard') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        <span>Dashboard Kajur</span>
                    </a>
                    <a href="{{ route('kajur.certificates.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('kajur.certificates.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>E-Sertifikat & Review Soal</span>
                    </a>
                @endif

                @if(in_array($role, ['wali-kelas', 'guru-mapel', 'kepala-jurusan', 'guru-piket'], true))
                    @if($user?->hasRole('guru-mapel'))
                        <p class="px-3 pt-3 pb-1 text-[11px] uppercase tracking-wider text-[#C4D8F0] font-bold">Pembelajaran</p>
                        <a href="{{ route('teacher.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('teacher.dashboard') || request()->routeIs('teacher.courses.*') || request()->routeIs('teacher.sessions.*') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13"/></svg>
                            <span>Kelas Diampu</span>
                        </a>
                        <a href="{{ route('teacher.question-bank.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('teacher.question-bank.*') || request()->routeIs('teacher.exams.*') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>Bank Soal & CBT</span>
                        </a>
                        <a href="{{ route('teacher.library.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('teacher.library.*') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                            <span>E-Library Jurusan</span>
                        </a>
                        @if(! $user?->hasRole('wali-kelas'))
                            <a href="{{ route('homeroom.p5.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.p5.*') ? $activeLink : $inactiveLink }}">
                                <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Projek &amp; Rapor P5</span>
                            </a>
                        @endif
                    @endif

                    @if($user?->hasRole('wali-kelas'))
                        <p class="px-3 pt-3 pb-1 text-[11px] uppercase tracking-wider text-[#C4D8F0] font-bold">Wali Kelas</p>
                        <a href="{{ route('homeroom.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.dashboard') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>Presensi 2-Lapis & Izin</span>
                        </a>
                        <a href="{{ route('homeroom.leger.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.leger.*') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M9 3v18"/></svg>
                            <span>Buku Leger (Spreadsheet)</span>
                        </a>
                        <a href="{{ route('homeroom.rapor.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.rapor.*') || request()->routeIs('homeroom.p5.*') || request()->routeIs('homeroom.students.history') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Leger, Rapor & P5</span>
                        </a>
                        <a href="{{ route('homeroom.revisions.index') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('homeroom.revisions.*') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Revisi Data &amp; Nilai</span>
                        </a>
                    @endif

                    @if($user?->hasRole('guru-piket'))
                        <p class="px-3 pt-3 pb-1 text-[11px] uppercase tracking-wider text-[#C4D8F0] font-bold">Piket & BK</p>
                        <a href="{{ route('piket.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('piket.*') ? $activeLink : $inactiveLink }}">
                            <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Izin Keluar & Poin BK</span>
                        </a>
                    @endif
                @endif

                @if($role === 'orang-tua')
                    <a href="{{ route('parent.dashboard') }}" class="min-h-[44px] flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ request()->routeIs('parent.*') ? $activeLink : $inactiveLink }}">
                        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3"/></svg>
                        <span>Monitoring Anak</span>
                    </a>
                @endif
            </nav>

            <!-- User Footer -->
            <div class="p-3.5 border-t border-white/10 bg-[#071E3D]/70">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#123E7A] text-[#FBBF24] border border-[#FBBF24]/30 flex items-center justify-center font-extrabold text-xs shrink-0">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white line-clamp-2 leading-snug">{{ $user?->name }}</p>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[11px] font-bold bg-[#FBBF24]/15 text-[#FBBF24] border border-[#FBBF24]/40 leading-none">
                                {{ $user?->roleLabel() }}
                            </span>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" aria-label="Keluar dari VokaLearn" title="Keluar dari Sistem" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-[#DAE7F7] hover:text-rose-300 rounded-xl hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] transition-colors cursor-pointer">
                            <svg width="18" height="18" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 flex flex-col min-w-0">
            @if($isImpersonating)
                <div class="bg-amber-400 text-slate-950 px-4 sm:px-6 py-2 text-xs font-bold flex items-center justify-between sticky top-0 z-40 border-b border-amber-500">
                    <span>Mode Impersonasi aktif sebagai <strong>{{ $user->name }}</strong> ({{ $user->roleLabel() }})</span>
                    <form action="{{ route('impersonate.leave') }}" method="POST">
                        @csrf
                        <button type="submit" class="min-h-[36px] px-3 py-1 rounded-lg bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold cursor-pointer">
                            Kembali ke Super Admin
                        </button>
                    </form>
                </div>
            @endif

            <!-- Sticky Desktop/Mobile Topbar -->
            <header class="h-14 bg-white border-b border-[#0B2D5C]/12 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" aria-label="Buka Menu" :aria-expanded="mobileMenuOpen.toString()" aria-controls="sidebar-menu" @click="mobileMenuOpen = true" class="lg:hidden min-w-[44px] min-h-[44px] -ml-2 inline-flex items-center justify-center rounded-xl text-[#0B2D5C] hover:bg-[#F3F6FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] cursor-pointer">
                        <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="hidden sm:inline-block w-2 h-2 rounded-full bg-[#0B2D5C] shrink-0" aria-hidden="true"></span>
                        <span class="text-xs font-semibold text-[#0B2D5C] truncate">{{ $user?->school?->name ?? 'VokaLearn Platform Cloud' }}</span>
                        @if($user?->school?->npsn)
                            <span class="hidden md:inline-block text-xs font-mono text-slate-600">&bull; NPSN {{ $user->school->npsn }}</span>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F3F6FB] text-slate-700 text-xs font-semibold">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        {{ now()->isoFormat('D MMM Y') }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-[#EBF2FA] text-[#0B2D5C] border border-[#0B2D5C]/25 text-xs font-extrabold">
                        {{ $user?->roleLabel() }}
                    </span>
                </div>
            </header>

            <main id="main-content" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                <x-flash-alerts />

                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
