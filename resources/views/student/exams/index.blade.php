@php
    $readyCount = 0;
    $doneCount = 0;
    $examGroups = [];
    foreach ($exams as $ex) {
        $last = $ex->attempts->sortByDesc('id')->first();
        $cnt = $ex->attempts->count();
        $inProg = $last && $last->status === 'in_progress';
        $isReady = !$student->isAlumni() && ($inProg || ($ex->isOpen() && $cnt < $ex->max_attempts));
        if ($isReady) {
            $readyCount++;
            $examGroups[] = 'ready';
        } else {
            $doneCount++;
            $examGroups[] = 'done';
        }
    }

    $examTabs = [
        ['id' => 'all', 'label' => 'Semua', 'count' => $exams->count()],
        ['id' => 'ready', 'label' => 'Siap Dikerjakan', 'count' => $readyCount],
        ['id' => 'done', 'label' => 'Selesai / Jadwal', 'count' => $doneCount],
    ];
@endphp

<x-student-mobile-layout title="Ujian CBT | VokaLearn">
    <x-student.page-hero
        :backHref="route('student.home')"
        backLabel="Kembali"
        title="Ujian CBT"
        subtitle="Masukkan token 6 karakter dari guru pengawas untuk memulai ujian."
    >
        <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-2.5 flex items-center justify-between text-xs">
            <span class="text-[#C4D8F0] font-medium">Status ujian aktif</span>
            <div class="flex items-center gap-2 font-extrabold font-space">
                <span class="text-white tabular-nums">{{ $exams->count() }} Terdaftar</span>
                @if($readyCount > 0)
                    <span class="px-2.5 py-0.5 rounded-lg bg-[#FBBF24] text-[#0B2D5C] text-xs tabular-nums">{{ $readyCount }} Siap</span>
                @endif
            </div>
        </div>
    </x-student.page-hero>

    <div class="px-4 py-5 sm:px-0">
        @if($exams->isNotEmpty())
            <div x-data="{
                    filter: 'all',
                    groups: @js($examGroups),
                    visibleCount() {
                        if (this.filter === 'all') return this.groups.length;
                        return this.groups.filter((g) => g === this.filter).length;
                    }
                 }"
                 class="space-y-4">
                <x-student.tab-bar :tabs="$examTabs" model="filter" :mobileOnly="false" :sticky="true" label="Filter Ujian CBT" class="vl-stu-enter vl-stu-d1" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($exams as $exam)
                        @php
                            $lastAttempt = $exam->attempts->sortByDesc('id')->first();
                            $attemptCount = $exam->attempts->count();
                            $isInProgress = $lastAttempt && $lastAttempt->status === 'in_progress';
                            $isOpen = $exam->isOpen();
                            $canStartNew = !$student->isAlumni() && $isOpen && ($attemptCount < $exam->max_attempts);
                            $isReady = !$student->isAlumni() && ($isInProgress || $canStartNew);
                            $filterGroup = $isReady ? 'ready' : 'done';
                            $isUpcoming = $exam->start_at && $exam->start_at->isFuture();
                        @endphp
                        <div x-show="filter === 'all' || filter === '{{ $filterGroup }}'"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1.5"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="h-full">
                            <div class="vl-tile bg-white rounded-2xl border {{ $isReady ? 'border-[#0B2D5C]/45' : 'border-slate-300/80' }} p-4 sm:p-5 shadow-xs hover:shadow-md hover:shadow-[#0B2D5C]/6 flex flex-col justify-between h-full">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge variant="forest" size="xs" :dot="false">{{ $exam->typeLabel() }}</x-badge>
                                            @if($exam->is_makeup)
                                                <x-badge variant="warning" size="xs" :dot="false">Susulan</x-badge>
                                            @endif
                                            @if($isInProgress)
                                                <x-badge variant="warning" size="xs">Sedang Berlangsung</x-badge>
                                            @elseif($isOpen && $canStartNew)
                                                <x-badge variant="success" size="xs">Dibuka</x-badge>
                                            @elseif($attemptCount >= $exam->max_attempts)
                                                <x-badge variant="lime" size="xs" :dot="false">Selesai</x-badge>
                                            @else
                                                <x-badge variant="neutral" size="xs" :dot="false">{{ $isUpcoming ? 'Terjadwal' : 'Ditutup' }}</x-badge>
                                            @endif
                                        </div>
                                        <span class="text-xs font-mono font-bold text-slate-600 tabular-nums">{{ $exam->duration_minutes }} Menit &bull; {{ $attemptCount }}/{{ $exam->max_attempts }}x</span>
                                    </div>

                                    <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">{{ $exam->title }}</h2>
                                    <p class="text-xs text-slate-600 mt-0.5 font-medium">{{ $exam->courseClass->subject->name }}</p>

                                    @if($exam->start_at || $exam->end_at)
                                        <p class="text-xs font-mono text-slate-600 mt-2 tabular-nums">
                                            Jadwal: {{ $exam->start_at?->format('d M H:i') ?? 'Sekarang' }} - {{ $exam->end_at?->format('d M H:i') ?? 'Fleksibel' }}
                                        </p>
                                    @endif

                                    @if($lastAttempt && $lastAttempt->status !== 'in_progress')
                                        <div class="mt-3 p-3 rounded-xl bg-[#EBF2FA] border border-[#0B2D5C]/25 text-xs flex items-center justify-between gap-2">
                                            <span class="font-bold text-[#0B2D5C]">Skor Terakhir</span>
                                            <span class="font-black font-space text-base text-[#0B2D5C] tabular-nums">
                                                {{ $lastAttempt->needs_manual_grading ? 'Menunggu Koreksi Esai' : $lastAttempt->score }}
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                @if($isInProgress)
                                    <div class="mt-4 pt-3 border-t border-slate-200 space-y-2 text-xs">
                                        <a href="{{ route('student.exams.attempt', $lastAttempt) }}"
                                           class="w-full min-h-[46px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] active:scale-[0.98] text-[#0B2D5C] font-extrabold shadow-xs transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                            Lanjutkan Sesi CBT
                                        </a>
                                        <p class="text-xs text-slate-600 text-center">Sesi ujianmu masih aktif. Ketuk untuk melanjutkan pengerjaan.</p>
                                    </div>
                                @elseif($canStartNew)
                                    <form action="{{ route('student.exams.start', $exam) }}" method="POST"
                                          x-data="{ starting: false }" @submit="starting = true"
                                          class="mt-4 pt-3 border-t border-slate-200 space-y-2 text-xs">
                                        @csrf
                                        <label for="cbt-token-{{ $exam->id }}" class="block text-xs font-bold text-[#0B2D5C]">Token Ujian CBT</label>
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <input id="cbt-token-{{ $exam->id }}" type="text" name="token" placeholder="Contoh: VOKA01" required maxlength="16" autocomplete="off" autocapitalize="characters"
                                                   class="flex-1 min-h-[44px] rounded-xl border border-[#647894] bg-white px-3.5 py-2.5 font-mono font-bold uppercase tracking-widest text-sm text-[#0B2D5C] text-center sm:text-left placeholder:font-sans placeholder:font-medium placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                                            <x-button type="submit" size="md" class="shrink-0 min-h-[44px] rounded-xl" x-bind:disabled="starting">
                                                <span x-text="starting ? 'Membuka...' : 'Mulai CBT'"></span>
                                            </x-button>
                                        </div>
                                        <p class="text-xs text-slate-600">Masukkan Token Ujian CBT dari guru (bukan kode QR Presensi).</p>
                                    </form>
                                @else
                                    <div class="mt-4 pt-3 border-t border-slate-200 text-xs font-semibold text-slate-600 flex items-center gap-1.5">
                                        @if($student->isAlumni())
                                            <span>Mode Alumni tidak dapat mengikuti ujian.</span>
                                        @elseif($attemptCount >= $exam->max_attempts)
                                            <span>Batas percobaan ujian ({{ $exam->max_attempts }}x) sudah tercapai.</span>
                                        @elseif($isUpcoming)
                                            <span>Ujian belum dibuka. Silakan tunggu jadwal mulai.</span>
                                        @else
                                            <span>Jadwal ujian sudah berakhir.</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Filtered-Empty State (R-27) -->
                <div x-show="visibleCount() === 0" x-cloak class="bg-white rounded-2xl border border-slate-300/80 p-6 text-center space-y-3">
                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">Tidak ada ujian pada filter ini</p>
                    <p class="text-xs text-slate-600">Pilih tab Semua untuk melihat seluruh daftar ujian CBT.</p>
                    <button type="button" @click="filter = 'all'"
                            class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        Tampilkan semua ujian
                    </button>
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-300/80 p-5">
                <x-empty-state title="Belum ada ujian aktif" description="Ujian atau kuis CBT yang dipublikasikan guru akan tampil di halaman ini." />
            </div>
        @endif
    </div>
</x-student-mobile-layout>
