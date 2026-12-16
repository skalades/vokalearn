@php
    $totalAtt = ($attendanceSummary['hadir'] ?? 0) + ($attendanceSummary['pkl'] ?? 0) + ($attendanceSummary['bolos'] ?? 0) + ($attendanceSummary['alfa'] ?? 0);
    $attSegments = [
        ['label' => 'Hadir / Terlambat', 'value' => $attendanceSummary['hadir'] ?? 0, 'color' => 'bg-emerald-500'],
        ['label' => 'Sedang PKL', 'value' => $attendanceSummary['pkl'] ?? 0, 'color' => 'bg-teal-500'],
        ['label' => 'Bolos Mapel', 'value' => $attendanceSummary['bolos'] ?? 0, 'color' => 'bg-rose-500'],
        ['label' => 'Alfa', 'value' => $attendanceSummary['alfa'] ?? 0, 'color' => 'bg-slate-400'],
    ];
    $complianceRate = $totalAtt > 0 ? round((($attendanceSummary['hadir'] + $attendanceSummary['pkl']) / $totalAtt) * 100) : 0;
@endphp

<x-app-layout title="Kepala Sekolah — Dashboard Eksekutif">
    <x-page-header
        title="Dashboard Eksekutif Kepala Sekolah"
        subtitle="Monitoring kinerja pembelajaran, keaktifan siswa, presensi 2-lapis, dan capaian nilai akademik sekolah."
    >
        <a href="{{ route('principal.export-pdf') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Unduh Laporan PDF</span>
        </a>
        <a href="{{ route('principal.export-excel') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-bold transition-colors">
            <span>Unduh Laporan Excel</span>
        </a>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
        <x-stat-card title="Siswa Aktif" :value="$stats['students']" subtitle="Peserta didik" color="forest" iconName="academic-cap" />
        <x-stat-card title="Guru & Kajur" :value="$stats['teachers']" subtitle="Tenaga pendidik" color="lime" iconName="users" />
        <x-stat-card title="Modul & Sesi" :value="$stats['modules'] . ' / ' . $stats['sessions']" subtitle="Progres mengajar" color="blue" iconName="book" />
        <x-stat-card title="Keaktifan Siswa" :value="$stats['submissions_count']" :subtitle="$stats['cbt_attempts_count'] . ' ujian selesai'" color="indigo" iconName="clock" />
        <x-stat-card title="Progres Materi" :value="$stats['material_activity_rate'] . '%'" subtitle="Penyelesaian bahan ajar" color="emerald" iconName="check-circle" />
        <x-stat-card title="Rata-rata Nilai" :value="$stats['avg_score']" :subtitle="'Remedial aktif: ' . ($remedialCount ?? 0)" color="emerald" iconName="chart" :progress="min(100, $stats['avg_score'])" />
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <x-card title="Rekap Presensi Sekolah Hari Ini" subtitle="Sinkronisasi Gerbang, Sesi Kelas & Integrasi PKL VokaTrack" class="lg:col-span-6">
            <x-slot:headerActions>
                <x-badge :variant="$complianceRate >= 85 ? 'success' : 'warning'" size="xs">{{ $complianceRate }}% Kehadiran Efektif</x-badge>
            </x-slot:headerActions>

            <div class="grid grid-cols-2 gap-3 text-xs mb-5">
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200/80">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Hadir / Terlambat</p>
                    <p class="text-2xl font-extrabold font-space text-emerald-950 mt-1 tabular-nums">{{ $attendanceSummary['hadir'] }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-teal-50 border border-teal-200/80">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-teal-700">Sedang PKL (VokaTrack)</p>
                    <p class="text-2xl font-extrabold font-space text-teal-950 mt-1 tabular-nums">{{ $attendanceSummary['pkl'] }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700">Bolos Mapel</p>
                    <p class="text-2xl font-extrabold font-space text-rose-950 mt-1 tabular-nums">{{ $attendanceSummary['bolos'] }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-100 border border-slate-200">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Alfa</p>
                    <p class="text-2xl font-extrabold font-space text-slate-900 mt-1 tabular-nums">{{ $attendanceSummary['alfa'] }}</p>
                </div>
            </div>

            <x-segmented-bar :segments="$attSegments" emptyText="Belum ada catatan presensi untuk hari ini." />
        </x-card>

        <x-card title="Sebaran Jurusan SMK" subtitle="Distribusi rombel dan siswa per kompetensi keahlian" class="lg:col-span-6">
            <div class="space-y-3 text-xs">
                @forelse($majors as $m)
                    <div class="p-3.5 rounded-xl bg-[#F8FAF6] border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <x-badge variant="forest" size="xs" :dot="false">{{ $m->code }}</x-badge>
                                    <p class="font-extrabold text-slate-900 truncate">{{ $m->name }}</p>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Program {{ $m->program_duration_years }} Tahun &bull; {{ $m->classes_count }} Rombel</p>
                            </div>
                            <span class="font-extrabold font-space text-[#0B2D5C] shrink-0">{{ $m->students_count }} Siswa</span>
                        </div>
                        <x-progress-bar
                            :value="$m->students_count"
                            :max="max(1, $stats['students'])"
                            :showValue="false"
                            color="forest"
                            height="h-1.5"
                        />
                    </div>
                @empty
                    <x-empty-state title="Belum ada jurusan terdaftar" />
                @endforelse
            </div>
        </x-card>
    </div>

    <div class="mt-6">
        <x-card title="Rekap Presensi per Kelas (Rombel) Hari Ini" subtitle="Pemantauan tingkat kehadiran dan anomali bolos per rombel" :noPadding="true">
            <x-table-container>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Jurusan</th>
                            <th class="px-4 py-3">Siswa Aktif</th>
                            <th class="px-4 py-3">Hadir / PKL</th>
                            <th class="px-4 py-3">Bolos Mapel</th>
                            <th class="px-4 py-3">Alfa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($classAttendanceRecap ?? [] as $row)
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $row['name'] }}</td>
                                <td class="px-4 py-3"><x-badge variant="forest" size="xs" :dot="false">{{ $row['major_code'] }}</x-badge></td>
                                <td class="px-4 py-3 font-mono">{{ $row['total'] }}</td>
                                <td class="px-4 py-3 font-mono text-emerald-700 font-bold">{{ $row['present'] }}</td>
                                <td class="px-4 py-3 font-mono text-rose-700 font-bold">{{ $row['bolos'] }}</td>
                                <td class="px-4 py-3 font-mono text-slate-600">{{ $row['alfa'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty-state title="Belum ada kelas terdaftar" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-container>
        </x-card>
    </div>
</x-app-layout>
