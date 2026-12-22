<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F3F6FB] scroll-pb-24 lg:scroll-pb-0">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B2D5C">
    <meta name="sw-url" content="{{ asset('sw.js') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>{{ $title ?? 'VokaLearn Siswa' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-[#F3F6FB] text-[#0F1E36] antialiased selection:bg-[#FBBF24] selection:text-[#0B2D5C]">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-[#0B2D5C] focus:text-[#FBBF24] focus:text-sm focus:font-bold focus:outline-2 focus:outline-offset-2 focus:outline-[#FBBF24]">
        Lewati ke konten utama
    </a>

    @php
        $user = auth()->user();
        $student = $user?->student;
        $student?->loadMissing(['major', 'currentClass']);
        $isImpersonating = app(\App\Services\ImpersonationService::class)->isImpersonating();

        $currentRoute = request()->route()?->getName() ?? '';
        $isExamAttempt = $currentRoute === 'student.exams.attempt';
        $isCourseShow = $currentRoute === 'student.courses.show';
        $usesFullBleedHero = in_array($currentRoute, [
            'student.home',
            'student.courses.index',
            'student.attendance.index',
            'student.exams.index',
            'student.portfolio',
            'student.schedule',
        ], true);

        $isHome = $currentRoute === 'student.home';
        $isCourses = str_starts_with($currentRoute, 'student.courses');
        $isAttendance = str_starts_with($currentRoute, 'student.attendance');
        $isExams = str_starts_with($currentRoute, 'student.exams');
        $isPortfolio = in_array($currentRoute, ['student.portfolio', 'student.rapor.pdf', 'student.certificates.pdf'], true);
        $isSchedule = $currentRoute === 'student.schedule';

        $initials = collect(explode(' ', trim($user?->name ?? 'SW')))
            ->filter()
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('') ?: 'SW';

        $activeSideLink = 'bg-[#FBBF24] text-[#0B2D5C] font-extrabold shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]';
        $inactiveSideLink = 'text-[#C9DCF2] hover:text-white hover:bg-white/10 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]';

        $navGroups = [
            [
                'heading' => 'Aktivitas Harian',
                'items' => [
                    [
                        'label' => 'Beranda',
                        'href' => route('student.home'),
                        'active' => $isHome,
                        'icon' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
                    ],
                    [
                        'label' => 'Jadwal Pelajaran',
                        'href' => route('student.schedule'),
                        'active' => $isSchedule,
                        'icon' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
                    ],
                    [
                        'label' => 'Presensi 2-Lapis',
                        'href' => route('student.attendance.index'),
                        'active' => $isAttendance,
                        'icon' => '<path d="M12 22s7-5.5 7-12a7 7 0 1 0-14 0c0 6.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
                    ],
                ],
            ],
            [
                'heading' => 'Akademik & Evaluasi',
                'items' => [
                    [
                        'label' => 'Belajar & Tugas',
                        'href' => route('student.courses.index'),
                        'active' => $isCourses,
                        'icon' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
                    ],
                    [
                        'label' => 'Ujian CBT',
                        'href' => route('student.exams.index'),
                        'active' => $isExams,
                        'icon' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5"/><path d="M9 2h6"/>',
                    ],
                    [
                        'label' => 'Rapor, Nilai & Karya',
                        'href' => route('student.portfolio'),
                        'active' => $isPortfolio,
                        'icon' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
                    ],
                ],
            ],
        ];
    @endphp

    <div x-data="{
            sidebarCollapsed: localStorage.getItem('vl_student_sidebar') === 'collapsed',
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('vl_student_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
            }
         }"
         class="min-h-dvh flex flex-col lg:flex-row">
        <!-- Desktop Collapsible Forest Sidebar -->
        <aside aria-label="Sidebar Portal Siswa"
               :class="sidebarCollapsed ? 'lg:w-[82px]' : 'lg:w-64'"
               class="vl-sidebar-shell hidden lg:flex lg:shrink-0 lg:flex-col bg-[#0B2D5C] text-slate-200 border-r border-white/10 lg:sticky lg:top-0 lg:h-dvh">
            <div class="h-16 flex items-center justify-between gap-2 px-4 bg-[#071E3D] border-b border-white/10">
                <a href="{{ route('student.home') }}"
                   aria-label="Beranda VokaLearn"
                   class="flex items-center gap-2.5 min-w-0 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    <div x-show="sidebarCollapsed" x-cloak class="w-9 h-9 rounded-xl bg-[#FBBF24] text-[#0B2D5C] font-black font-space text-sm flex items-center justify-center shrink-0">
                        VL
                    </div>
                    <div x-show="!sidebarCollapsed">
                        <x-brand-mark theme="dark" size="sm" :showSubtitle="false" />
                    </div>
                </a>

                <button type="button"
                        @click="toggleSidebar()"
                        :aria-expanded="(!sidebarCollapsed).toString()"
                        :aria-label="sidebarCollapsed ? 'Perluas navigasi samping' : 'Ciutkan navigasi samping'"
                        :title="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                        class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl text-[#C4D8F0] hover:text-white hover:bg-white/10 flex items-center justify-center shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                         class="transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M9 4v16"/>
                        <path d="m15 9-3 3 3 3"/>
                    </svg>
                </button>
            </div>

            <!-- School Context -->
            <div x-show="!sidebarCollapsed" class="px-5 py-3.5 bg-[#071E3D]/50 border-b border-white/10">
                <div class="min-w-0">
                    <p class="text-[13px] font-bold text-white truncate">{{ $user?->school?->name ?? 'VokaLearn SMK' }}</p>
                    <p class="text-xs text-[#C4D8F0] truncate mt-0.5">
                        {{ $student?->currentClass?->name ?? 'Alumni' }} &bull; {{ $student?->major?->code ?? 'SMK' }}
                    </p>
                </div>
            </div>

            <!-- Desktop Grouped Navigation -->
            <nav aria-label="Menu Utama Siswa" class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-[13px] custom-scrollbar">
                @foreach($navGroups as $group)
                    <div class="space-y-1">
                        <p x-show="!sidebarCollapsed" class="px-3 pb-1 text-xs text-[#B8CFE8] font-semibold">
                            {{ $group['heading'] }}
                        </p>
                        @foreach($group['items'] as $item)
                            <a href="{{ $item['href'] }}"
                               @if($item['active']) aria-current="page" @endif
                               aria-label="{{ $item['label'] }}"
                               :title="sidebarCollapsed ? '{{ $item['label'] }}' : null"
                               :class="sidebarCollapsed ? 'justify-center px-0' : 'px-3'"
                               class="relative flex items-center gap-3 min-h-[44px] py-2 rounded-xl transition-all duration-150 {{ $item['active'] ? $activeSideLink : $inactiveSideLink }}">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $item['active'] ? '2.2' : '1.9' }}" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">{!! $item['icon'] !!}</svg>
                                <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <!-- Student Identity Footer -->
            <div class="p-3 border-t border-white/10 bg-[#071E3D]">
                <div class="flex items-center gap-2.5" :class="sidebarCollapsed ? 'flex-col justify-center' : 'justify-between'">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#FBBF24] text-[#0B2D5C] flex items-center justify-center font-extrabold text-xs shrink-0">
                            {{ $initials }}
                        </div>
                        <div x-show="!sidebarCollapsed" class="min-w-0">
                            <p class="text-[13px] font-bold text-white truncate">{{ $user?->name }}</p>
                            <p class="text-xs font-mono text-[#C4D8F0] truncate">NISN {{ $student?->nisn ?? '-' }}</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" aria-label="Keluar dari VokaLearn" title="Keluar dari Sistem"
                                class="w-11 h-11 min-w-[44px] min-h-[44px] flex items-center justify-center text-[#C9DCF2] hover:text-rose-200 rounded-xl hover:bg-white/10 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 {{ $isExamAttempt ? 'pb-24 lg:pb-0' : 'pb-24 lg:pb-0' }}">
            @if($isImpersonating)
                <div class="bg-amber-400 text-slate-950 px-4 sm:px-6 py-2 text-xs font-bold flex items-center justify-between gap-2 sticky top-0 z-50 border-b border-amber-600">
                    <span>Mode Impersonasi aktif sebagai <strong>{{ $user->name }}</strong> (Siswa)</span>
                    <form action="{{ route('impersonate.leave') }}" method="POST">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Kembali ke Super Admin
                        </button>
                    </form>
                </div>
            @endif

            <!-- Desktop Solid Topbar (R-10: no unnecessary backdrop blur) -->
            <header class="hidden lg:flex h-14 bg-white border-b border-slate-200 px-6 lg:px-8 items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="text-[13px] font-semibold text-slate-600 truncate">{{ $user?->school?->name ?? 'VokaLearn SMK' }}</span>
                    @if($student?->currentClass)
                        <span class="text-slate-400" aria-hidden="true">/</span>
                        <span class="text-[13px] font-bold text-[#0B2D5C]">{{ $student->currentClass->name }}</span>
                    @endif
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($student?->is_on_pkl)
                        <span class="px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 border border-teal-700/35 text-xs font-bold">Sedang PKL</span>
                    @elseif($student?->isAlumni())
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-700/35 text-xs font-bold">Alumni</span>
                    @endif
                    <span class="px-2.5 py-1 rounded-lg bg-[#EBF2FA] text-[#0B2D5C] border border-[#0B2D5C]/25 text-xs font-bold">
                        Portal Siswa
                    </span>
                </div>
            </header>

            <!-- Mobile Inner Topbar (fallback only for non-hero utility pages) -->
            @if(!$usesFullBleedHero && !$isExamAttempt && !$isCourseShow)
                <header class="lg:hidden sticky top-0 z-30 bg-[#0B2D5C] text-white px-4 py-2.5 flex items-center justify-between border-b border-white/10">
                    <div class="flex items-center gap-3 min-w-0">
                        <a href="{{ route('student.home') }}" aria-label="Kembali ke Beranda"
                           class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-white hover:bg-white/20 transition-colors shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 19l-7-7 7-7"/>
                            </svg>
                        </a>
                        <div class="min-w-0">
                            <p class="text-sm font-bold font-space leading-none truncate">VokaLearn Siswa</p>
                            <p class="text-xs text-[#C4D8F0] truncate mt-0.5">{{ $user?->school?->name }}</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" aria-label="Keluar dari VokaLearn" title="Keluar"
                                class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 border border-white/15 hover:bg-white/20 flex items-center justify-center text-white transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <path d="m16 17 5-5-5-5M21 12H9"/>
                            </svg>
                        </button>
                    </form>
                </header>
            @endif

            <main id="main-content" tabindex="-1"
                  class="flex-1 w-full sm:max-w-3xl lg:max-w-7xl mx-auto focus:outline-none {{ $usesFullBleedHero ? 'sm:px-5 sm:pt-4 lg:p-7' : (($isExamAttempt || $isCourseShow) ? 'px-3.5 pt-3 pb-4 sm:px-6 sm:py-5 lg:p-7 space-y-4 lg:space-y-5' : 'px-4 py-4 sm:px-6 lg:p-7 space-y-5') }}">
                <x-flash-alerts
                    :spacing-class="$usesFullBleedHero ? 'mx-4 mt-3 sm:mx-0 sm:mt-0 sm:mb-4' : ''"
                    padding-class="px-4 py-3"
                />

                {{ $slot }}
            </main>
        </div>

        <!-- Mobile & Tablet Bottom Navigation Bar (single glass accent per R-10) -->
        @if(!$isExamAttempt)
            <nav aria-label="Navigasi Siswa"
                 class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-sm border-t border-slate-300/80 shadow-[0_-6px_20px_rgba(11,45,92,0.06)] pb-[env(safe-area-inset-bottom)]">
                <div class="max-w-2xl mx-auto h-[68px] grid grid-cols-5 items-center px-2 gap-1">
                    @php
                        $bottomItems = [
                            ['label' => 'Beranda', 'href' => route('student.home'), 'active' => $isHome, 'icon' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
                            ['label' => 'Belajar', 'href' => route('student.courses.index'), 'active' => $isCourses, 'icon' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>'],
                            ['label' => 'Presensi', 'href' => route('student.attendance.index'), 'active' => $isAttendance, 'icon' => '<path d="M12 22s7-5.5 7-12a7 7 0 1 0-14 0c0 6.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>'],
                            ['label' => 'Ujian', 'href' => route('student.exams.index'), 'active' => $isExams, 'icon' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5"/><path d="M9 2h6"/>'],
                            ['label' => 'Rapor', 'href' => route('student.portfolio'), 'active' => $isPortfolio, 'icon' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>'],
                        ];
                    @endphp
                    @foreach($bottomItems as $bItem)
                        <a href="{{ $bItem['href'] }}"
                           @if($bItem['active']) aria-current="page" @endif
                           class="group flex flex-col items-center justify-center gap-1 min-h-[52px] py-1 rounded-xl active:scale-95 transition-transform focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            <span class="w-12 h-8 rounded-xl flex items-center justify-center transition-colors {{ $bItem['active'] ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'text-slate-600 group-hover:bg-[#F3F6FB] group-hover:text-[#0B2D5C]' }}">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $bItem['active'] ? '2.2' : '1.9' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    {!! $bItem['icon'] !!}
                                </svg>
                            </span>
                            <span class="text-[11px] leading-none {{ $bItem['active'] ? 'font-extrabold text-[#0B2D5C]' : 'font-semibold text-slate-600' }}">{{ $bItem['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
