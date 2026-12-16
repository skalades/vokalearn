@php
    $days = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];
    $dayKeys = array_keys($days);
    $tzAbbr = $student->school?->timezoneAbbreviation() ?? 'WIB';
    $tzIana = $student->school?->timezone ?: 'Asia/Jakarta';
@endphp

<x-student-mobile-layout title="Jadwal Pelajaran | VokaLearn">
    <div x-data="{
            selectedDay: {{ $defaultDay }},
            todayIso: {{ $todayIso }},
            nowMinutes: {{ (int) now()->format('H') * 60 + (int) now()->format('i') }},
            timeLabel: '{{ now()->format('H.i') }}',
            schoolTz: @js($tzIana),
            tzAbbr: @js($tzAbbr),
            init() {
                const fmt = new Intl.DateTimeFormat('en-GB', { timeZone: this.schoolTz, hour: '2-digit', minute: '2-digit', hour12: false });
                const tick = () => {
                    const parts = fmt.format(new Date()).split(':');
                    const hh = parts[0] || '00';
                    const mm = parts[1] || '00';
                    this.nowMinutes = parseInt(hh, 10) * 60 + parseInt(mm, 10);
                    this.timeLabel = `${hh}.${mm}`;
                };
                tick();
                setInterval(tick, 15000);
            },
            sessionState(dayNum, startMin, endMin) {
                if (dayNum !== this.todayIso) return 'scheduled';
                if (this.nowMinutes >= startMin && this.nowMinutes <= endMin) return 'live';
                if (this.nowMinutes < startMin) return 'upcoming';
                return 'done';
            },
            moveDay(delta) {
                const keys = @js($dayKeys);
                const idx = keys.indexOf(this.selectedDay);
                const nextKey = keys[(idx + delta + keys.length) % keys.length];
                this.selectedDay = nextKey;
                this.$nextTick(() => document.getElementById('day-tab-' + nextKey)?.focus());
            }
         }">
        <x-student.page-hero
            :backHref="route('student.home')"
            backLabel="Kembali"
            title="Jadwal Pelajaran"
            :subtitle="($student->currentClass?->name ?? 'Alumni') . ' • ' . ($activeYear?->label ?? 'Tahun Ajaran Aktif')"
        >
            <div class="rounded-xl bg-white/10 border border-white/15 px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs">
                <span class="text-[#C4D8F0] font-medium">Waktu sekolah saat ini</span>
                <span class="font-space font-extrabold text-[#FBBF24] tabular-nums" x-text="timeLabel + ' ' + tzAbbr">{{ now()->format('H.i') }} {{ $tzAbbr }}</span>
            </div>
        </x-student.page-hero>

        <div class="px-4 py-5 sm:px-0 space-y-4">
            <!-- Day Selector Tabs (44px tap targets + keyboard arrow navigation) -->
            <div role="tablist"
                 aria-label="Pilih hari jadwal pelajaran"
                 @keydown.arrow-right.prevent="moveDay(1)"
                 @keydown.arrow-left.prevent="moveDay(-1)"
                 class="vl-stu-enter vl-stu-d1 flex items-center gap-2 overflow-x-auto custom-scrollbar pb-1">
                @foreach($days as $dayNum => $dayLabel)
                    @php
                        $dayCount = ($schedulesByDay->get($dayNum) ?? collect())->count();
                        $isToday = $dayNum === $todayIso;
                    @endphp
                    <button type="button"
                            role="tab"
                            id="day-tab-{{ $dayNum }}"
                            :aria-selected="(selectedDay === {{ $dayNum }}).toString()"
                            :tabindex="selectedDay === {{ $dayNum }} ? 0 : -1"
                            @click="selectedDay = {{ $dayNum }}"
                            :class="selectedDay === {{ $dayNum }}
                                ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C] shadow-xs'
                                : 'bg-white text-slate-700 border-slate-300 hover:border-[#0B2D5C]/60'"
                            class="min-h-[44px] px-4 py-2 rounded-xl border text-xs sm:text-[13px] font-extrabold whitespace-nowrap inline-flex items-center gap-2 transition-all active:scale-[0.98] shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        <span>{{ $dayLabel }}</span>
                        @if($isToday)
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="selectedDay === {{ $dayNum }} ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'bg-[#EBF2FA] text-[#0B2D5C]'">
                                Hari ini
                            </span>
                        @endif
                        @if($dayCount > 0)
                            <span class="px-1.5 py-0.5 rounded-md text-[11px] font-bold tabular-nums"
                                  :class="selectedDay === {{ $dayNum }} ? 'bg-white/15 text-white' : 'bg-[#F3F6FB] text-slate-700'">
                                {{ $dayCount }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>

            <!-- Schedules for Selected Day -->
            @foreach($days as $dayNum => $dayLabel)
                @php $dayItems = $schedulesByDay->get($dayNum) ?? collect(); @endphp
                <div x-show="selectedDay === {{ $dayNum }}"
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-1.5"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     role="tabpanel"
                     aria-labelledby="day-tab-{{ $dayNum }}"
                     class="space-y-3">
                    @if($dayItems->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($dayItems as $sch)
                                @php
                                    $startHm = substr($sch->startSlot->start_time, 0, 5);
                                    $endHm = substr($sch->endSlot->end_time, 0, 5);
                                    [$sh, $sm] = array_map('intval', explode(':', $startHm));
                                    [$eh, $em] = array_map('intval', explode(':', $endHm));
                                    $startMin = $sh * 60 + $sm;
                                    $endMin = $eh * 60 + $em;
                                @endphp
                                <a href="{{ route('student.courses.show', $sch->course_class_id) }}"
                                   :class="sessionState({{ $dayNum }}, {{ $startMin }}, {{ $endMin }}) === 'live'
                                       ? 'bg-[#FEF9E7] border-[#0B2D5C]/55'
                                       : 'bg-white border-slate-300/80 hover:border-[#0B2D5C]/55'"
                                   class="vl-tile group rounded-2xl border p-4 hover:shadow-md hover:shadow-[#0B2D5C]/6 flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="px-3 py-2.5 rounded-xl text-center shrink-0 min-w-[78px] transition-colors"
                                             :class="sessionState({{ $dayNum }}, {{ $startMin }}, {{ $endMin }}) === 'live' ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'bg-[#0B2D5C] text-[#FBBF24]'">
                                            <p class="text-xs font-mono font-bold leading-none tabular-nums">{{ $startHm }}</p>
                                            <p class="text-[11px] font-mono mt-1 tabular-nums"
                                               :class="sessionState({{ $dayNum }}, {{ $startMin }}, {{ $endMin }}) === 'live' ? 'text-[#0B2D5C]/85' : 'text-[#C4D8F0]'">
                                                s/d {{ $endHm }}
                                            </p>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                                <x-badge :variant="$sch->session_mode" size="xs" :dot="false">{{ ucfirst($sch->session_mode) }}</x-badge>
                                                <span class="text-xs font-mono font-bold text-slate-600 tabular-nums">{{ $sch->jp_count }} JP</span>
                                                <span x-show="sessionState({{ $dayNum }}, {{ $startMin }}, {{ $endMin }}) === 'live'" x-cloak
                                                      class="px-2 py-0.5 rounded-md bg-[#0B2D5C] text-[#FBBF24] text-[11px] font-extrabold">
                                                    Berlangsung
                                                </span>
                                            </div>
                                            <p class="text-sm font-extrabold font-space text-[#0B2D5C] truncate group-hover:underline">
                                                {{ $sch->courseClass->subject->name }}
                                            </p>
                                            <p class="text-xs text-slate-600 mt-0.5 truncate">
                                                {{ $sch->courseClass->teacher->user->name }} &bull; Ruang <span class="font-semibold text-slate-800">{{ $sch->room_name }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="w-10 h-10 rounded-xl bg-[#F3F6FB] text-[#0B2D5C] flex items-center justify-center shrink-0 group-hover:bg-[#FBBF24] transition-colors" aria-hidden="true">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-slate-300/80 p-5">
                            <x-empty-state :title="'Tidak ada jadwal hari ' . $dayLabel" description="Pilih hari lain di atas untuk melihat jadwal pelajaran mingguanmu." />
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-student-mobile-layout>
