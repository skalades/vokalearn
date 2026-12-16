@php
    $attSegments = [
        ['label' => 'Hadir Penuh', 'value' => $attendanceBreakdown['hadir'] ?? 0, 'color' => 'bg-emerald-500'],
        ['label' => 'Terlambat', 'value' => $attendanceBreakdown['terlambat'] ?? 0, 'color' => 'bg-amber-500'],
        ['label' => 'PKL', 'value' => $attendanceBreakdown['pkl'] ?? 0, 'color' => 'bg-teal-500'],
        ['label' => 'Izin/Sakit', 'value' => $attendanceBreakdown['izin_sakit'] ?? 0, 'color' => 'bg-sky-500'],
        ['label' => 'Bolos Mapel', 'value' => $attendanceBreakdown['bolos'] ?? 0, 'color' => 'bg-rose-500'],
        ['label' => 'Alfa', 'value' => $attendanceBreakdown['alfa'] ?? 0, 'color' => 'bg-slate-400'],
    ];
@endphp

<x-app-layout title="Dashboard Admin Sekolah — VokaLearn">
    <x-page-header
        title="Dashboard Admin Sekolah"
        :subtitle="'Tahun Ajaran Aktif: ' . ($activeYear?->label ?? 'Belum dipilih') . ' — Pusat kendali master akademik, jadwal anti-bentrok, dan sinkronisasi presensi 2-lapis.'"
    >
        <a href="{{ route('admin.academic.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs">
            <span>Master Akademik</span>
        </a>
        <a href="{{ route('admin.schedules.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-bold transition-colors">
            <span>Jadwal Anti-Bentrok</span>
        </a>
    </x-page-header>

    <!-- KPI Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <x-stat-card title="Jurusan" :value="$stats['majors']" subtitle="3 & 4 Tahun" color="forest" iconName="layers" :href="route('admin.academic.index')" />
        <x-stat-card title="Rombel / Kelas" :value="$stats['classes']" subtitle="Kelas aktif" color="lime" iconName="building" :href="route('admin.academic.index')" />
        <x-stat-card title="Siswa Aktif" :value="$stats['students']" subtitle="Terdaftar aktif" color="blue" iconName="academic-cap" :href="route('admin.users.index')" />
        <x-stat-card title="Guru & Tendik" :value="$stats['teachers']" subtitle="Pendidik & Wali" color="indigo" iconName="users" :href="route('admin.users.index')" />
        <x-stat-card title="Mata Pelajaran" :value="$stats['subjects']" subtitle="Kurikulum SMK" color="amber" iconName="book" :href="route('admin.academic.index')" />
        <x-stat-card title="Kelas Belajar" :value="$stats['course_classes']" subtitle="Semester berjalan" color="emerald" iconName="clipboard" :href="route('admin.schedules.index')" />
    </div>

    <!-- Main Content 12-Col Bento -->
    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Left 7 cols: Attendance 2-Lapis + Majors -->
        <div class="lg:col-span-7 space-y-6">
            <x-card title="Ringkasan Kehadiran Hari Ini" subtitle="Rekonsiliasi Presensi 2-Lapis (Gerbang + Verifikasi Sesi Mapel)">
                <x-slot:headerActions>
                    @if(($pendingLeavesCount ?? 0) > 0)
                        <x-badge variant="warning" size="xs">{{ $pendingLeavesCount }} Izin Menunggu</x-badge>
                    @else
                        <x-badge variant="lime" size="xs" :dot="false">Live Hari Ini</x-badge>
                    @endif
                </x-slot:headerActions>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5">
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200/80">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Hadir / Terlambat / PKL</p>
                        <p class="text-2xl font-extrabold font-space text-emerald-950 mt-1 tabular-nums">{{ $todayPresent }}</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700">Anomali Bolos Mapel</p>
                        <p class="text-2xl font-extrabold font-space text-rose-950 mt-1 tabular-nums">{{ $todayBolos }}</p>
                    </div>
                    <div class="col-span-2 sm:col-span-1 p-3.5 rounded-2xl bg-[#F8FAF6] border border-slate-200/80">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Izin / Sakit / Dispen</p>
                        <p class="text-2xl font-extrabold font-space text-slate-900 mt-1 tabular-nums">{{ $attendanceBreakdown['izin_sakit'] ?? 0 }}</p>
                    </div>
                </div>

                <x-segmented-bar :segments="$attSegments" emptyText="Belum ada data presensi tercatat hari ini." />
            </x-card>

            <x-card title="Sebaran Jurusan & Rombel" subtitle="Proporsi siswa per kompetensi keahlian">
                <div class="space-y-3">
                    @forelse($majors as $m)
                        <div class="p-3.5 rounded-xl bg-[#F8FAF6] border border-slate-200/70 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <x-badge variant="forest" size="xs" :dot="false">{{ $m->code }}</x-badge>
                                        <p class="text-xs font-extrabold text-slate-900 truncate">{{ $m->name }}</p>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">Program {{ $m->program_duration_years }} Tahun &bull; {{ $m->classes_count }} Rombel</p>
                                </div>
                                <span class="text-xs font-extrabold font-space text-[#0B2D5C] shrink-0">{{ $m->students_count }} Siswa</span>
                            </div>
                            <x-progress-bar
                                :value="$m->students_count"
                                :max="max(1, $stats['students'])"
                                :showValue="false"
                                color="lime"
                                height="h-1.5"
                            />
                        </div>
                    @empty
                        <x-empty-state title="Belum ada jurusan" description="Tambahkan kompetensi keahlian pada menu Master Akademik." />
                    @endforelse
                </div>
            </x-card>
        </div>

        <!-- Right 5 cols: Quick Actions + Announcements -->
        <div class="lg:col-span-5 space-y-6">
            <x-card title="Aksi Cepat Operator Sekolah" subtitle="Pintasan operasional harian">
                <div class="grid grid-cols-1 gap-2.5">
                    <x-quick-action :href="route('admin.users.index')" title="Pengguna & Import Dapodik" subtitle="Import CSV/Excel siswa, guru & e-Rapor" variant="forest">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </x-slot:icon>
                    </x-quick-action>

                    <x-quick-action :href="route('admin.schedules.index')" title="Slot JP & Jadwal Mapel" subtitle="Susun jadwal anti-bentrok guru & ruang" variant="lime">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </x-slot:icon>
                    </x-quick-action>

                    <x-quick-action :href="route('admin.promotions.index')" title="Kenaikan Kelas & Alumni" subtitle="Wizard kenaikan 3 & 4 tahun + kloning jadwal">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </x-slot:icon>
                    </x-quick-action>

                    <x-quick-action :href="route('admin.settings.index')" title="Identitas, Libur & VokaTrack" subtitle="Koordinat geofence, kalender libur, & pengumuman">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
                        </x-slot:icon>
                    </x-quick-action>
                </div>
            </x-card>

            <x-card title="Pengumuman Sekolah Terbaru" subtitle="Broadcast aktif untuk guru, siswa & orang tua">
                <x-slot:headerActions>
                    <a href="{{ route('admin.settings.index') }}" class="text-[11px] font-bold text-[#0B2D5C] hover:underline">Kelola &rarr;</a>
                </x-slot:headerActions>
                <div class="space-y-2.5">
                    @forelse($announcements as $ann)
                        <div class="p-3.5 rounded-xl bg-[#F8FAF6] border-l-4 border-[#0B2D5C] space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-extrabold text-[#0B2D5C] truncate">{{ $ann->title }}</p>
                                @if($ann->published_at)
                                    <span class="text-[10px] font-mono text-slate-400 shrink-0">{{ $ann->published_at->format('d M') }}</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">{{ Str::limit($ann->body, 120) }}</p>
                        </div>
                    @empty
                        <x-empty-state title="Belum ada pengumuman" description="Terbitkan pengumuman sekolah melalui menu Identitas & Libur." />
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
