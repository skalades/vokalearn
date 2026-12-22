@php
    $studentName = auth()->user()->name ?? 'Siswa';
    $parts = explode(' ', trim($studentName));
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    $firstName = $parts[0];

    $hasCheckin = (bool) $todayAttendance?->checkin_at;
    $hasCheckout = (bool) $todayAttendance?->checkout_at;
    $isLeaveToday = in_array($todayAttendance?->final_status, ['izin', 'sakit'], true);

    $overallProgressPct = $totalMaterialsCount > 0
        ? (int) round(($completedMaterialsCount / $totalMaterialsCount) * 100)
        : 0;

    $tzAbbr = $student->school?->timezoneAbbreviation() ?? 'WIB';
    $tzIana = $student->school?->timezone ?: 'Asia/Jakarta';
    $isAlumni = $student->isAlumni();

    $statusBadgeText = 'Belum check-in';
    $statusBadgeClass = 'bg-[#071E3D] text-[#FBBF24] border border-[#FBBF24]/70';
    if ($isAlumni) {
        $statusBadgeText = 'Mode Alumni';
        $statusBadgeClass = 'bg-[#071E3D] text-emerald-200 border border-emerald-300/65';
    } elseif ($student->is_on_pkl) {
        $statusBadgeText = 'Mode PKL';
        $statusBadgeClass = 'bg-[#071E3D] text-teal-200 border border-teal-300/65';
    } elseif ($isLeaveToday) {
        $statusBadgeText = ucfirst($todayAttendance->final_status);
        $statusBadgeClass = 'bg-[#071E3D] text-sky-200 border border-sky-300/65';
    } elseif ($hasCheckin && $hasCheckout) {
        $statusBadgeText = 'Presensi lengkap';
        $statusBadgeClass = 'bg-[#071E3D] text-emerald-200 border border-emerald-300/65';
    } elseif ($hasCheckin) {
        $statusBadgeText = 'Masuk ' . $todayAttendance->checkin_at->format('H.i');
        $statusBadgeClass = 'bg-[#071E3D] text-[#FBBF24] border border-[#FBBF24]/70';
    }

    $ctaTitle = 'Check-in sekarang';
    $ctaSubtitle = 'Selfie dan lokasi sekolah';
    $ctaHref = route('student.attendance.index');
    if ($isAlumni) {
        $ctaTitle = 'Arsip Transkrip & E-Sertifikat';
        $ctaSubtitle = 'Akses read-only alumni untuk mengunduh rapor, sertifikat, dan portofolio';
        $ctaHref = route('student.portfolio');
    } elseif ($student->is_on_pkl) {
        $ctaTitle = 'Mode PKL aktif';
        $ctaSubtitle = $student->pkl_company_name ?: 'Presensi gerbang otomatis dibebaskan';
    } elseif ($isLeaveToday) {
        $ctaTitle = 'Pengajuan ' . ucfirst($todayAttendance->final_status);
        $ctaSubtitle = 'Ketuk untuk lihat status presensi hari ini';
    } elseif ($hasCheckin && ! $hasCheckout) {
        $ctaTitle = 'Scan QR mapel atau check-out';
        $ctaSubtitle = 'Masuk ' . $todayAttendance->checkin_at->format('H.i') . ' ' . $tzAbbr . ', lanjut sesi kelas';
        $ctaHref = route('student.attendance.index', ['tab' => 'qr']);
    } elseif ($hasCheckin && $hasCheckout) {
        $ctaTitle = 'Presensi hari ini lengkap';
        $ctaSubtitle = 'Masuk ' . $todayAttendance->checkin_at->format('H.i') . ', pulang ' . $todayAttendance->checkout_at->format('H.i') . ' ' . $tzAbbr;
    }

    $hasRemedials = $remedials->isNotEmpty();
    $hasOpenExams = $openExams->isNotEmpty();
    $remedialClickAction = $hasRemedials
        ? "openRemedial = true; \$nextTick(() => document.getElementById('remedial-banner')?.scrollIntoView({ behavior: 'smooth', block: 'center' }))"
        : 'void 0';

    $defaultFeedTab = $todaySchedules->isNotEmpty()
        ? 'jadwal'
        : ($upcomingAssignments->isNotEmpty() ? 'tugas' : 'info');

    $feedTabs = [
        ['id' => 'jadwal', 'label' => 'Jadwal', 'count' => $todaySchedules->count()],
        ['id' => 'tugas', 'label' => 'Tugas', 'count' => $pendingAssignmentsCount],
        ['id' => 'info', 'label' => 'Info', 'count' => $announcements->count()],
    ];
@endphp

<x-student-mobile-layout title="Beranda | VokaLearn Siswa">
    <div x-data="{
            openRemedial: false,
            feedTab: @js($defaultFeedTab),
            time: '{{ now()->format('H.i') }}',
            seconds: '{{ now()->format('s') }}',
            showSeconds: false,
            nowMinutes: {{ (int) now()->format('H') * 60 + (int) now()->format('i') }},
            schoolTz: @js($tzIana),
            targetPct: {{ $overallProgressPct }},
            animatedPct: 0,
            init() {
                const fmt = new Intl.DateTimeFormat('en-GB', { timeZone: this.schoolTz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
                const tick = () => {
                    const parts = fmt.format(new Date()).split(':');
                    const hh = parts[0] || '00';
                    const mm = parts[1] || '00';
                    const ss = parts[2] || '00';
                    this.time = `${hh}.${mm}`;
                    this.seconds = ss;
                    this.nowMinutes = parseInt(hh, 10) * 60 + parseInt(mm, 10);
                };
                tick();
                setInterval(() => {
                    if (document.visibilityState === 'visible') tick();
                }, 1000);

                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    this.animatedPct = this.targetPct;
                } else {
                    const start = performance.now();
                    const duration = 680;
                    const step = (now) => {
                        const t = Math.min(1, (now - start) / duration);
                        const eased = 1 - Math.pow(1 - t, 3);
                        this.animatedPct = Math.round(this.targetPct * eased);
                        if (t < 1) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }
            },
            greetingLabel() {
                if (this.nowMinutes < 660) return 'Selamat Pagi';
                if (this.nowMinutes < 900) return 'Selamat Siang';
                if (this.nowMinutes < 1110) return 'Selamat Sore';
                return 'Selamat Malam';
            },
            jumpToFeed(tabId) {
                this.feedTab = tabId;
                this.$nextTick(() => {
                    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    document.getElementById('daily-feed-heading')?.scrollIntoView({
                        behavior: reduced ? 'auto' : 'smooth',
                        block: 'start',
                    });
                });
            },
            onHeroPointer(event) {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                const rect = event.currentTarget.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const nx = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
                const ny = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
                event.currentTarget.style.setProperty('--hero-px', nx.toFixed(3));
                event.currentTarget.style.setProperty('--hero-py', ny.toFixed(3));
            },
            resetHeroPointer(event) {
                event.currentTarget.style.setProperty('--hero-px', '0');
                event.currentTarget.style.setProperty('--hero-py', '0');
            },
            sessionState(startMin, endMin) {
                if (this.nowMinutes >= startMin && this.nowMinutes <= endMin) return 'live';
                if (this.nowMinutes < startMin) return 'upcoming';
                return 'done';
            }
         }"
         class="w-full flex flex-col">

        <!-- Hero Command Deck (ENERGY 2 / MOTION 2: Srimandata Architectural Telemetry) -->
        <section
            aria-label="Ringkasan Siswa"
            @pointermove="onHeroPointer($event)"
            @pointerleave="resetHeroPointer($event)"
            class="vl-stu-enter relative px-4 pt-5 pb-5 sm:px-6 sm:py-6 lg:px-8 lg:py-7 bg-[#0B2D5C] rounded-b-2xl sm:rounded-2xl overflow-hidden text-white shadow-md shadow-[#0B2D5C]/15"
        >
            <x-hero-crest-backdrop variant="full" />

            <div class="relative z-10 space-y-5">
                <!-- Zone 1: Identity, Animated Mastery Ring & School Context -->
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="relative w-13 h-13 sm:w-14 sm:h-14 shrink-0 flex items-center justify-center">
                            <svg width="56" height="56" viewBox="0 0 56 56" class="absolute inset-0 w-full h-full -rotate-90" aria-hidden="true">
                                <circle cx="28" cy="28" r="25" fill="none" stroke="#7CA5D6" stroke-opacity="0.28" stroke-width="2.5" />
                                <circle
                                    cx="28"
                                    cy="28"
                                    r="25"
                                    fill="none"
                                    pathLength="100"
                                    stroke="#FBBF24"
                                    stroke-width="2.75"
                                    stroke-linecap="round"
                                    stroke-dasharray="100"
                                    :stroke-dashoffset="100 - animatedPct"
                                    class="vl-ring-progress"
                                />
                            </svg>
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-[#FBBF24] text-[#0B2D5C] flex items-center justify-center font-space font-extrabold text-sm sm:text-base shadow-xs">
                                {{ $initials }}
                            </div>
                            @if(file_exists(public_path('images/vokalearn-logo.png')))
                                <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full bg-white p-0.5 shadow-xs ring-2 ring-[#0B2D5C] flex items-center justify-center" aria-hidden="true">
                                    <img src="{{ asset('images/vokalearn-logo.png') }}" alt="" width="16" height="16" class="w-full h-full object-contain">
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md bg-[#071E3D] border border-[#7CA5D6]/45 px-2 py-0.5 text-[11px] font-bold text-[#FBBF24]" x-text="greetingLabel()">
                                    Selamat Datang
                                </span>
                                @if($student->major?->code)
                                    <span class="hidden sm:inline-flex items-center rounded-md bg-white/10 px-2 py-0.5 text-[11px] font-bold text-[#DAE7F7]">
                                        {{ $student->major->code }}
                                    </span>
                                @endif
                            </div>
                            <h1 class="font-extrabold font-space text-[clamp(1.25rem,2.4vw,1.7rem)] leading-tight text-white truncate mt-1">
                                Halo, {{ $firstName }}
                            </h1>
                            <p class="text-[13px] text-[#C4D8F0] font-medium truncate mt-0.5">
                                {{ $student->currentClass?->name ?? 'Alumni' }} &bull; {{ $activeYear?->label ?? 'Tahun Ajaran Aktif' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <div class="hidden lg:flex items-center gap-2.5 rounded-xl bg-[#071E3D]/85 border border-white/15 px-3.5 py-2">
                            <svg width="16" height="16" class="w-4 h-4 text-[#FBBF24] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12v5c3 3 9 3 12 0v-5" />
                            </svg>
                            <div class="text-xs leading-tight">
                                <p class="font-bold text-white">{{ $student->major?->name ?? 'Kompetensi Keahlian SMK' }}</p>
                                <p class="text-[11px] text-[#C4D8F0]">NISN {{ $student->nisn ?? '-' }}</p>
                            </div>
                        </div>

                        <form action="{{ route('logout') }}" method="POST" class="shrink-0 lg:hidden">
                            @csrf
                            <button type="submit" aria-label="Keluar dari VokaLearn" title="Keluar"
                                    class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-[#071E3D]/90 border border-[#7CA5D6]/50 hover:border-[#FBBF24] hover:bg-[#123E7A] active:scale-95 flex items-center justify-center text-white transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <path d="m16 17 5-5-5-5M21 12H9"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Zone 2: Live Clock + Quick Agenda Jumps (Left) & Tactile Gold CTA + 3-Step Pipeline (Right) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:items-center">
                    <div class="lg:col-span-6 space-y-3">
                        <div>
                            <p class="text-xs text-[#DAE7F7] font-semibold">{{ now()->isoFormat('dddd, D MMMM Y') }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    @click="showSeconds = !showSeconds"
                                    :aria-pressed="showSeconds.toString()"
                                    aria-label="Tampilkan atau sembunyikan detik jam sekolah"
                                    class="group inline-flex items-baseline gap-1.5 min-h-[44px] rounded-xl pr-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]"
                                >
                                    <span class="font-space font-extrabold text-[36px] sm:text-[40px] leading-none text-white tracking-tight tabular-nums group-hover:text-[#FBBF24] transition-colors" x-text="time">{{ now()->format('H.i') }}</span>
                                    <span x-show="showSeconds" x-cloak class="font-space font-bold text-lg text-[#FBBF24] tabular-nums" x-text="'.' + seconds"></span>
                                    <span class="text-xs font-extrabold text-[#C4D8F0] uppercase">{{ $tzAbbr }}</span>
                                </button>

                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 {{ $statusBadgeClass }}">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                                    </svg>
                                    <span>{{ $statusBadgeText }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Interactive Quick-Jump Agenda Pills (Real Controller Counts) --}}
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pintasan agenda hari ini">
                            <button
                                type="button"
                                @click="jumpToFeed('jadwal')"
                                class="inline-flex items-center gap-2 min-h-[44px] px-3 py-2 rounded-xl bg-[#071E3D]/90 border border-[#7CA5D6]/50 hover:border-[#FBBF24] hover:bg-[#123E7A] active:scale-[0.98] text-xs font-bold text-white transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]"
                            >
                                <span class="font-space font-extrabold text-[#FBBF24] tabular-nums">{{ $todaySchedules->count() }}</span>
                                <span class="text-[#DAE7F7]">Sesi Hari Ini</span>
                            </button>

                            <button
                                type="button"
                                @click="jumpToFeed('tugas')"
                                class="inline-flex items-center gap-2 min-h-[44px] px-3 py-2 rounded-xl bg-[#071E3D]/90 border {{ $pendingAssignmentsCount > 0 ? 'border-[#FBBF24]/70' : 'border-[#7CA5D6]/50' }} hover:border-[#FBBF24] hover:bg-[#123E7A] active:scale-[0.98] text-xs font-bold text-white transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]"
                            >
                                <span class="font-space font-extrabold text-[#FBBF24] tabular-nums">{{ $pendingAssignmentsCount }}</span>
                                <span class="text-[#DAE7F7]">Tugas Aktif</span>
                            </button>

                            <a
                                href="{{ route('student.exams.index') }}"
                                class="inline-flex items-center gap-2 min-h-[44px] px-3 py-2 rounded-xl bg-[#071E3D]/90 border {{ $readyExamsCount > 0 ? 'border-[#FBBF24]' : 'border-[#7CA5D6]/50' }} hover:border-[#FBBF24] hover:bg-[#123E7A] active:scale-[0.98] text-xs font-bold text-white transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]"
                            >
                                <span class="font-space font-extrabold text-[#FBBF24] tabular-nums">{{ $readyExamsCount }}</span>
                                <span class="text-[#DAE7F7]">CBT Siap</span>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-6 space-y-2.5">
                        <!-- Primary Gold CTA with Finite Sheen Sweep -->
                        <a href="{{ $ctaHref }}"
                           class="vl-tile vl-cta-sheen group flex items-center justify-between gap-3 rounded-2xl bg-[#FBBF24] hover:bg-[#F59E0B] px-4 py-3.5 shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-11 h-11 rounded-xl bg-[#0B2D5C] text-[#FBBF24] flex items-center justify-center shrink-0 shadow-2xs" aria-hidden="true">
                                    @if($hasCheckin && !$hasCheckout)
                                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h5v5H4zM15 4h5v5h-5zM4 15h5v5H4zM15 15h2v2h-2zM19 15h1v5h-5v-1"/>
                                        </svg>
                                    @elseif($hasCheckin && $hasCheckout)
                                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.25 2.25L15.75 9.75"/>
                                        </svg>
                                    @else
                                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s7-5.5 7-12a7 7 0 1 0-14 0c0 6.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>
                                        </svg>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm sm:text-base font-extrabold font-space text-[#0B2D5C] leading-snug truncate">
                                        {{ $ctaTitle }}
                                    </p>
                                    <p class="text-xs text-[#0B2D5C]/90 font-semibold truncate mt-0.5">
                                        {{ $ctaSubtitle }}
                                    </p>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold shrink-0 group-hover:translate-x-0.5 transition-transform" aria-hidden="true">
                                <span class="hidden sm:inline">Buka</span>
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                                </svg>
                            </span>
                        </a>

                        @if(!$isAlumni)
                            {{-- 3-Step Daily Attendance Flow Strip --}}
                            <div class="rounded-xl bg-[#071E3D]/90 border border-white/15 px-3.5 py-2 flex items-center justify-between gap-2 text-xs">
                                <span class="inline-flex items-center gap-1.5 font-bold {{ $hasCheckin || $isLeaveToday ? 'text-[#FBBF24]' : 'text-white' }}">
                                    @if($hasCheckin || $isLeaveToday)
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        <span class="w-2 h-2 rounded-full bg-[#FBBF24]" aria-hidden="true"></span>
                                    @endif
                                    <span>1. Gerbang</span>
                                </span>

                                <span class="h-px flex-1 max-w-8 bg-white/20" aria-hidden="true"></span>

                                <span class="inline-flex items-center gap-1.5 font-bold {{ $hasCheckin && !$hasCheckout ? 'text-[#FBBF24]' : 'text-[#C4D8F0]' }}">
                                    <span>2. QR Mapel</span>
                                </span>

                                <span class="h-px flex-1 max-w-8 bg-white/20" aria-hidden="true"></span>

                                <span class="inline-flex items-center gap-1.5 font-bold {{ $hasCheckout ? 'text-[#FBBF24]' : 'text-[#C4D8F0]' }}">
                                    @if($hasCheckout)
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    @endif
                                    <span>3. Pulang</span>
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Zone 3: Animated Semester Mastery Progress Strip (Fixed Full-Width Mobile Track) -->
                <div class="pt-3.5 border-t border-white/15 space-y-2">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-[#DAE7F7] font-semibold">Progres materi semester</span>
                            <span class="hidden sm:inline text-[#7CA5D6]" aria-hidden="true">&bull;</span>
                            <a href="{{ route('student.courses.index') }}" class="hidden sm:inline font-bold text-[#FBBF24] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] rounded-xs">
                                Lanjut belajar
                            </a>
                        </div>
                        <span class="font-space font-extrabold text-[#FBBF24] tabular-nums shrink-0">
                            {{ $completedMaterialsCount }}/{{ $totalMaterialsCount }} (<span x-text="animatedPct">{{ $overallProgressPct }}</span>%)
                        </span>
                    </div>

                    <div
                        class="w-full h-2.5 rounded-full bg-[#071E3D] border border-white/15 p-0.5 overflow-hidden"
                        role="progressbar"
                        aria-valuenow="{{ $overallProgressPct }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-label="Progres materi semester"
                    >
                        <div class="vl-progress-fill h-full rounded-full bg-[#FBBF24]" style="width: {{ $overallProgressPct }}%"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Workspace -->
        <div class="px-4 py-5 sm:px-0 space-y-5">
            <!-- Conditional Priority Strip: Active Open CBT Exams (Real $openExams) -->
            @if($hasOpenExams)
                <section aria-label="Ujian CBT Terbuka" class="vl-stu-enter vl-stu-d1 rounded-2xl bg-[#EBF2FA] border border-[#0B2D5C]/35 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-[#0B2D5C] text-[#FBBF24] flex items-center justify-center shrink-0">
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="13" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4l2.5 1.5M9 2h6"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold font-space text-[#0B2D5C] leading-snug">
                                {{ $readyExamsCount }} ujian CBT siap dikerjakan
                            </p>
                            <p class="text-xs text-slate-700 font-medium truncate mt-0.5">
                                {{ $openExams->first()->title }} ({{ $openExams->first()->courseClass->subject->name }} &bull; {{ $openExams->first()->duration_minutes }} menit)
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('student.exams.index') }}"
                       class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] active:scale-[0.98] text-[#FBBF24] text-xs font-extrabold shrink-0 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        Buka Ujian CBT
                    </a>
                </section>
            @endif

            <!-- Conditional Priority Strip: Remedial Alert Accordion -->
            @if($hasRemedials)
                <div id="remedial-banner" class="vl-stu-enter vl-stu-d1 rounded-2xl bg-[#FDF6E7] border border-amber-700 overflow-hidden scroll-mt-4">
                    <button type="button"
                            @click="openRemedial = !openRemedial"
                            :aria-expanded="openRemedial ? 'true' : 'false'"
                            aria-controls="remedial-list"
                            class="w-full min-h-[56px] p-3.5 sm:p-4 flex items-center justify-between gap-3 text-left hover:bg-[#FAF0D7] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] rounded-2xl">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-amber-700 text-white flex items-center justify-center shrink-0">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-extrabold font-space text-[#0B2D5C] leading-snug">Perlu remedial ({{ $remedials->count() }} mapel)</p>
                                <p class="text-xs text-amber-900 font-medium truncate">
                                    Nilai di bawah KKTP, ketuk untuk melihat daftar tindakan
                                </p>
                            </div>
                        </div>
                        <svg width="18" height="18" class="text-amber-900 shrink-0 transition-transform duration-200" :class="openRemedial ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.3" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>

                    <div id="remedial-list"
                         x-show="openRemedial"
                         x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="px-4 pb-3 border-t border-amber-700/30 divide-y divide-amber-700/20">
                        @foreach($remedials as $rem)
                            <div class="py-3 flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <p class="font-extrabold text-[#0B2D5C] text-sm truncate">{{ $rem->courseClass->subject->name }}</p>
                                    <p class="text-xs text-amber-900 font-semibold mt-0.5">
                                        Skor: {{ $rem->initial_score }} <span class="text-slate-700">(KKTP {{ $rem->kktp }})</span>
                                    </p>
                                </div>
                                @if($rem->remedialExam)
                                    <a href="{{ route('student.exams.index') }}" class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                        Kuis Remedial
                                    </a>
                                @elseif($rem->remedialAssignment)
                                    <a href="{{ route('student.courses.show', $rem->course_class_id) }}" class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                        Tugas Remedial
                                    </a>
                                @else
                                    <span class="text-xs font-semibold text-slate-700 shrink-0">Menunggu penugasan</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Asymmetric Two-Zone Workspace (RHYTHM 2) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Left Zone: Priority Featured Cards + Compact Action Hub -->
                <section aria-labelledby="student-menu-heading" class="vl-stu-enter vl-stu-d2 lg:col-span-7 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="student-menu-heading" class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Menu Aktivitas</h2>
                        <span class="text-xs font-semibold text-slate-600">Pilih tujuan belajarmu</span>
                    </div>

                    <!-- Featured Pair (Primary Daily Flows) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-student.menu-tile
                            :href="route('student.courses.index')"
                            title="Materi Belajar"
                            :subtitle="$completedMaterialsCount . ' dari ' . $totalMaterialsCount . ' materi selesai'"
                            :featured="true"
                            :progress="$overallProgressPct"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="route('student.attendance.index', ['tab' => 'qr'])"
                            title="Presensi QR"
                            subtitle="Pindai atau tempel kode sesi dari guru"
                            :featured="true"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h5v5H4zM15 4h5v5h-5zM4 15h5v5H4zM15 15h2v2h-2zM19 15h1v5h-5v-1"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>
                    </div>

                    <!-- Secondary Compact Action Grid (7 destinations) -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 gap-2.5 sm:gap-3">
                        <x-student.menu-tile
                            :href="route('student.schedule')"
                            title="Jadwal"
                            :subtitle="$todaySchedules->count() . ' sesi hari ini'"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2.5"/>
                                    <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="route('student.courses.index', ['tab' => 'tugas'])"
                            title="Tugas"
                            :subtitle="$pendingAssignmentsCount . ' belum dikumpulkan'"
                            :badge="$pendingAssignmentsCount"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <rect x="5" y="4" width="14" height="17" rx="2"/>
                                    <path stroke-linecap="round" d="M9 4.5h6M9 10h6M9 14h4"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="route('student.exams.index')"
                            title="Ujian CBT"
                            :subtitle="$readyExamsCount . ' terbuka'"
                            :badge="$readyExamsCount"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <circle cx="12" cy="13" r="8"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4l2.5 1.5M9 2h6"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="route('student.portfolio', ['tab' => 'nilai'])"
                            title="Nilai"
                            subtitle="Rekap semua mapel"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" d="M18 20V10M12 20V4M6 20v-6"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="$hasRemedials ? null : route('student.portfolio', ['tab' => 'nilai'])"
                            title="Remedial"
                            :subtitle="$remedials->count() . ' mapel'"
                            :badge="$remedials->count()"
                            x-on:click="{!! $remedialClickAction !!}"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 0 0-15.5-6.3L3 8m0-5v5h5M3 12a9 9 0 0 0 15.5 6.3L21 16m0 5v-5h-5"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="route('student.courses.index', ['tab' => 'forum'])"
                            title="Forum"
                            subtitle="Tanya jawab kelas"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                    <path stroke-linecap="round" d="M8 9h8M8 13h5"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>

                        <x-student.menu-tile
                            :href="route('student.portfolio', ['tab' => 'karya'])"
                            title="Portofolio"
                            subtitle="Karya praktik pilihan"
                            class="col-span-2 sm:col-span-3"
                        >
                            <x-slot:icon>
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9" aria-hidden="true">
                                    <rect x="2" y="7" width="20" height="14" rx="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                                </svg>
                            </x-slot:icon>
                        </x-student.menu-tile>
                    </div>
                </section>

                <!-- Right Zone: Unified Interactive Daily Agenda (Flattened Hairline List, Zero Nested Boxes) -->
                <section aria-labelledby="daily-feed-heading" class="vl-stu-enter vl-stu-d3 lg:col-span-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="daily-feed-heading" class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Pantauan Hari Ini</h2>
                        <a href="{{ route('student.portfolio', ['tab' => 'karya']) }}"
                           class="inline-flex items-center min-h-[44px] px-2 -my-2 rounded-lg text-xs font-extrabold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Lihat Portofolio
                        </a>
                    </div>

                    <x-student.tab-bar :tabs="$feedTabs" model="feedTab" :mobileOnly="false" label="Ringkasan Harian Siswa" />

                    <div class="bg-white rounded-2xl border border-slate-300/80 shadow-xs overflow-hidden">
                        <!-- Panel 1: Jadwal Hari Ini -->
                        <div role="tabpanel"
                             x-show="feedTab === 'jadwal'"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1.5"
                             x-transition:enter-end="opacity-100 translate-y-0">
                            <div class="px-4 py-3 border-b border-slate-200/80 flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-600">Ketuk mapel untuk membuka materi</p>
                                <a href="{{ route('student.schedule') }}"
                                   class="inline-flex items-center min-h-[44px] px-2 -my-2 rounded-lg text-xs font-extrabold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                    Semua Hari
                                </a>
                            </div>

                            @if($todaySchedules->isNotEmpty())
                                <div class="divide-y divide-slate-200/80">
                                    @foreach($todaySchedules as $sch)
                                        @php
                                            $startHm = substr($sch->startSlot->start_time, 0, 5);
                                            $endHm = substr($sch->endSlot->end_time, 0, 5);
                                            [$sh, $sm] = array_map('intval', explode(':', $startHm));
                                            [$eh, $em] = array_map('intval', explode(':', $endHm));
                                            $startMin = $sh * 60 + $sm;
                                            $endMin = $eh * 60 + $em;
                                        @endphp
                                        <a href="{{ route('student.courses.show', $sch->course_class_id) }}"
                                           class="vl-row-interactive group px-4 py-3.5 hover:bg-[#FEF9E7]/70 flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#0B2D5C]">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="px-2.5 py-2 rounded-xl text-center shrink-0 min-w-[68px] transition-colors"
                                                     :class="sessionState({{ $startMin }}, {{ $endMin }}) === 'live' ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'bg-[#0B2D5C] text-[#FBBF24]'">
                                                    <p class="text-xs font-mono font-bold leading-none tabular-nums">{{ $startHm }}</p>
                                                    <p class="text-[11px] font-mono mt-1 tabular-nums"
                                                       :class="sessionState({{ $startMin }}, {{ $endMin }}) === 'live' ? 'text-[#0B2D5C]/85' : 'text-[#C4D8F0]'">
                                                        {{ $endHm }}
                                                    </p>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <p class="text-sm font-extrabold text-[#0B2D5C] truncate group-hover:underline">{{ $sch->courseClass->subject->name }}</p>
                                                        <span x-show="sessionState({{ $startMin }}, {{ $endMin }}) === 'live'" x-cloak
                                                              class="px-1.5 py-0.5 rounded-md bg-[#0B2D5C] text-[#FBBF24] text-[10px] font-extrabold shrink-0">
                                                            Aktif
                                                        </span>
                                                    </div>
                                                    <p class="text-xs text-slate-600 mt-0.5 truncate">
                                                        {{ $sch->courseClass->teacher->user->name }} &bull; Ruang <span class="font-semibold text-slate-800">{{ $sch->room_name }}</span>
                                                    </p>
                                                </div>
                                            </div>
                                            <x-badge :variant="$sch->session_mode" size="xs" :dot="false">{{ ucfirst($sch->session_mode) }}</x-badge>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-4">
                                    <x-empty-state title="Tidak ada sesi tatap muka hari ini" description="Buka jadwal mingguan atau lanjutkan materi belajarmu." />
                                </div>
                            @endif
                        </div>

                        <!-- Panel 2: Tugas Aktif -->
                        <div role="tabpanel"
                             x-show="feedTab === 'tugas'"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1.5"
                             x-transition:enter-end="opacity-100 translate-y-0">
                            <div class="px-4 py-3 border-b border-slate-200/80 flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-600">Pantau tenggat waktu pengumpulan</p>
                                <a href="{{ route('student.courses.index', ['tab' => 'tugas']) }}"
                                   class="inline-flex items-center min-h-[44px] px-2 -my-2 rounded-lg text-xs font-extrabold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                    Semua Tugas
                                </a>
                            </div>

                            @if($upcomingAssignments->isNotEmpty())
                                <div class="divide-y divide-slate-200/80">
                                    @foreach($upcomingAssignments->take(5) as $asg)
                                        @php $isSubmitted = in_array($asg->id, $submittedAssignmentIds ?? [], true); @endphp
                                        <a href="{{ route('student.courses.show', $asg->module->course_class_id) }}"
                                           class="vl-row-interactive block px-4 py-3.5 hover:bg-[#FEF9E7]/70 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#0B2D5C]">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                                        <x-badge :variant="$asg->type" size="xs" :dot="false">{{ ucfirst($asg->type) }}</x-badge>
                                                        @if($isSubmitted)
                                                            <x-badge variant="success" size="xs" :dot="false">Terkumpul</x-badge>
                                                        @else
                                                            <x-badge variant="warning" size="xs" :dot="false">Belum</x-badge>
                                                        @endif
                                                    </div>
                                                    <p class="text-sm font-bold text-[#0B2D5C] truncate">{{ $asg->title }}</p>
                                                    <p class="text-xs text-slate-600 mt-0.5 truncate">{{ $asg->module->courseClass->subject->name }}</p>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="text-xs font-semibold text-slate-600 block">Tenggat</span>
                                                    <span class="text-xs font-mono font-bold text-[#0B2D5C] tabular-nums">
                                                        {{ $asg->due_at?->format('d M H:i') ?? 'Fleksibel' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-4">
                                    <x-empty-state title="Tidak ada tugas mendesak" description="Semua tugas aktif sudah beres untuk saat ini." />
                                </div>
                            @endif
                        </div>

                        <!-- Panel 3: Pengumuman Sekolah -->
                        <div role="tabpanel"
                             x-show="feedTab === 'info'"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1.5"
                             x-transition:enter-end="opacity-100 translate-y-0">
                            <div class="px-4 py-3 border-b border-slate-200/80">
                                <p class="text-xs font-semibold text-slate-600">Pengumuman terbaru dari sekolah</p>
                            </div>

                            @if($announcements->isNotEmpty())
                                <div class="divide-y divide-slate-200/80">
                                    @foreach($announcements as $ann)
                                        @php $isLongAnn = mb_strlen((string) $ann->body) > 110; @endphp
                                        <div x-data="{ expanded: false }" class="px-4 py-3.5 space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-sm font-bold text-[#0B2D5C] truncate">{{ $ann->title }}</p>
                                                @if($ann->published_at)
                                                    <span class="text-xs font-mono text-slate-600 shrink-0 tabular-nums">{{ $ann->published_at->format('d M') }}</span>
                                                @endif
                                            </div>
                                            <p class="text-xs sm:text-[13px] text-slate-700 leading-relaxed" :class="expanded ? '' : 'line-clamp-2'">{{ $ann->body }}</p>
                                            @if($isLongAnn)
                                                <button type="button" @click="expanded = !expanded"
                                                        class="inline-flex items-center min-h-[44px] py-1 text-xs font-extrabold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] rounded-lg">
                                                    <span x-text="expanded ? 'Sembunyikan' : 'Baca selengkapnya'"></span>
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-4">
                                    <x-empty-state title="Belum ada pengumuman sekolah" description="Informasi resmi dari sekolah akan tampil di bagian ini." />
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-student-mobile-layout>
