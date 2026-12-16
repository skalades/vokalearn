@php
    $todayIso = now()->dayOfWeekIso;
    $todayTeachingSchedules = $courseClasses
        ->flatMap(fn ($cc) => $cc->schedules->where('day_of_week', $todayIso)->map(fn ($sch) => ['course' => $cc, 'schedule' => $sch]))
        ->sortBy(fn ($item) => $item['schedule']->startSlot?->slot_number ?? 99);
@endphp

<x-app-layout title="Dashboard Guru Mapel — VokaLearn">
    <x-page-header
        title="Portal Mengajar Guru"
        :subtitle="'Tahun Ajaran: ' . ($activeYear?->label ?? '-') . ' — Kelola modul pembelajaran, tugas, ujian CBT, dan presensi sesi mapel.'"
    >
        <form method="GET" action="{{ route('teacher.dashboard') }}" class="inline-flex">
            <select name="academic_year_id" aria-label="Pilih Tahun Ajaran" onchange="this.form.submit()" class="rounded-xl border border-white/20 bg-white/10 text-white px-3 py-2 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-[#FBBF24]">
                @foreach($academicYears ?? [] as $ay)
                    <option value="{{ $ay->id }}" class="text-slate-900" @selected($activeYear?->id === $ay->id)>{{ $ay->label }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('teacher.question-bank.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs">
            <span>Bank Soal CBT</span>
        </a>
        <a href="{{ route('teacher.library.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-bold transition-colors">
            <span>E-Library</span>
        </a>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card title="Kelas Diampu" :value="$courseClasses->count()" subtitle="Rombel aktif" color="forest" iconName="book" />
        <x-stat-card title="Tugas Belum Dinilai" :value="$pendingSubmissions" subtitle="Pengumpulan siswa" color="amber" iconName="clipboard" />
        <x-stat-card title="Esai CBT Menunggu" :value="$pendingEssays ?? 0" subtitle="Butuh koreksi manual" color="indigo" iconName="check-circle" />
        <x-stat-card title="Perlu Remedial (KKTP)" :value="$activeRemedials" subtitle="Tindak lanjut nilai" color="rose" iconName="alert" />
    </div>

    <div class="grid lg:grid-cols-12 gap-6" x-data="{ filterCategory: 'all' }">
        <!-- Left 8 cols: Course Classes -->
        <div class="lg:col-span-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold font-space text-slate-900">Kelas Pembelajaran Diampu</h2>
                    <p class="text-xs text-slate-500">Pilih kelas untuk mengelola materi, presensi QR, tugas &amp; nilai akhir.</p>
                </div>
                <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 text-[11px] font-bold">
                    <button type="button" @click="filterCategory = 'all'" :class="filterCategory === 'all' ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Semua</button>
                    <button type="button" @click="filterCategory = 'kejuruan'" :class="filterCategory === 'kejuruan' ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Kejuruan</button>
                    <button type="button" @click="filterCategory = 'umum'" :class="filterCategory === 'umum' ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer">Umum</button>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                @forelse($courseClasses as $cc)
                    <div x-show="filterCategory === 'all' || filterCategory === '{{ $cc->subject->category }}'"
                         class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs hover-lift flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <x-badge :variant="$cc->subject->category === 'kejuruan' ? 'forest' : 'info'" :dot="false">
                                    {{ ucfirst($cc->subject->category) }} &bull; KKTP {{ $cc->subject->kktp }}
                                </x-badge>
                                <span class="px-2 py-0.5 rounded-lg bg-[#F8FAF6] border border-slate-200/80 text-[11px] font-mono font-bold text-slate-600">
                                    {{ $cc->weekly_jp }} JP
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold font-space text-slate-900 leading-snug">{{ $cc->subject->name }}</h3>
                            <p class="text-xs font-bold text-[#0B2D5C] mt-1">
                                {{ $cc->schoolClass->name }} &bull; <span class="text-slate-500">{{ $cc->schoolClass->major->code }}</span>
                            </p>

                            <div class="grid grid-cols-3 gap-2 mt-3.5 pt-3 border-t border-slate-100 text-center">
                                <div class="p-2 rounded-xl bg-[#F8FAF6]">
                                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">{{ $cc->modules_count }}</p>
                                    <p class="text-[10px] font-semibold text-slate-500">Modul</p>
                                </div>
                                <div class="p-2 rounded-xl bg-[#F8FAF6]">
                                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">{{ $cc->exams_count }}</p>
                                    <p class="text-[10px] font-semibold text-slate-500">Ujian CBT</p>
                                </div>
                                <div class="p-2 rounded-xl bg-[#F8FAF6]">
                                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">{{ $cc->sessions_count }}</p>
                                    <p class="text-[10px] font-semibold text-slate-500">Sesi</p>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('teacher.courses.show', $cc) }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold transition-colors">
                            <span>Kelola Kelas &amp; Nilai</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                @empty
                    <div class="col-span-full">
                        <x-card><x-empty-state title="Belum ada kelas diampu" description="Hubungi Admin Sekolah untuk penugasan kelas dan jadwal mengajar." /></x-card>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right 4 cols: Today Schedule & Quick Tools -->
        <div class="lg:col-span-4 space-y-5">
            <x-card title="Jadwal Mengajar Hari Ini" :subtitle="now()->isoFormat('dddd, D MMMM Y')">
                <div class="space-y-2.5">
                    @forelse($todayTeachingSchedules as $item)
                        @php
                            $cc = $item['course'];
                            $sch = $item['schedule'];
                        @endphp
                        <a href="{{ route('teacher.courses.show', $cc) }}" class="group p-3 rounded-xl bg-[#F8FAF6] hover:bg-[#EBF2FA]/70 border border-slate-200/70 hover:border-[#0B2D5C]/30 flex items-center gap-3 transition-all">
                            <div class="px-2.5 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-center shrink-0 min-w-[68px]">
                                <p class="text-[11px] font-mono font-bold leading-none">{{ substr($sch->startSlot?->start_time ?? '00:00', 0, 5) }}</p>
                                <p class="text-[9px] font-mono text-[#B8CFE8] mt-1">s/d {{ substr($sch->endSlot?->end_time ?? '00:00', 0, 5) }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-900 truncate group-hover:text-[#0B2D5C]">{{ $cc->subject->name }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $cc->schoolClass->name }} &bull; {{ $sch->room_name }}</p>
                            </div>
                        </a>
                    @empty
                        <x-empty-state title="Tidak ada jadwal hari ini" description="Anda tidak memiliki sesi tatap muka terjadwal hari ini." />
                    @endforelse
                </div>
            </x-card>

            <x-card title="Perangkat Guru" subtitle="Akses cepat bank soal & bahan ajar">
                <div class="space-y-2.5">
                    <x-quick-action :href="route('teacher.question-bank.index')" title="Bank Soal & Token CBT" subtitle="Buat soal PG/Esai & atur token ujian" variant="forest">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </x-slot:icon>
                    </x-quick-action>
                    <x-quick-action :href="route('teacher.library.index')" title="E-Library Jurusan" subtitle="Repositori modul, video & jobsheet" variant="lime">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                        </x-slot:icon>
                    </x-quick-action>
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
