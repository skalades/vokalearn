@php
    $totalStudents = $students->count();
    $hadirCount = $gateAttendances->whereIn('final_status', ['hadir_penuh', 'terlambat', 'sedang_pkl'])->count();
    $izinSakitCount = $gateAttendances->whereIn('final_status', ['izin', 'sakit', 'dispen'])->count();
    $bolosCount = $mismatches->count();
    $alfaCount = max(0, $totalStudents - $hadirCount - $izinSakitCount - $bolosCount);
    $attRate = $totalStudents > 0 ? round(($hadirCount / $totalStudents) * 100) : 0;
@endphp

<x-app-layout title="Wali Kelas | Monitoring Presensi 2-Lapis">
    <x-page-header
        title="Dashboard Wali Kelas (Anti-Bolos 2-Lapis)"
        :subtitle="'Kelas Perwalian: ' . ($selectedClass?->name ?? 'Belum ada kelas perwalian') . ($selectedClass?->major ? ' (' . $selectedClass->major->name . ')' : '')"
    >
        <form method="GET" action="{{ route('homeroom.dashboard') }}" class="flex flex-wrap items-center gap-2">
            @if($homeroomClasses->count() > 1)
                <select name="class_id" aria-label="Pilih Kelas" onchange="this.form.submit()" class="cursor-pointer min-h-[44px] rounded-xl border border-white/40 bg-white/10 text-white px-3 py-2 text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    @foreach($homeroomClasses as $hc)
                        <option value="{{ $hc->id }}" class="text-slate-900" @selected($selectedClass?->id === $hc->id)>{{ $hc->name }}</option>
                    @endforeach
                </select>
            @elseif($selectedClass)
                <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
            @endif
            <input type="date" name="date" value="{{ $today }}" aria-label="Tanggal Monitoring" onchange="this.form.submit()" class="cursor-pointer min-h-[44px] rounded-xl border border-white/40 bg-white/10 text-white px-3 py-2 text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('homeroom.leger.index', array_filter(['class_id' => $selectedClass?->id])) }}" class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-[#EBF2FA] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs focus-visible:outline-2 focus-visible:outline-[#FBBF24]">
                <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M9 3v18"/></svg>
                <span>Buku Leger</span>
            </a>
            <a href="{{ route('homeroom.rapor.index', array_filter(['class_id' => $selectedClass?->id])) }}" class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs focus-visible:outline-2 focus-visible:outline-white">
                <span>Rapor &amp; P5</span>
            </a>
        </div>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card title="Total Siswa Kelas" :value="$totalStudents" subtitle="Siswa aktif perwalian" color="forest" iconName="users" />
        <x-stat-card title="Hadir / PKL Hari Ini" :value="$hadirCount" :subtitle="$attRate . '% tingkat kehadiran'" color="emerald" iconName="check-circle" :progress="$attRate" />
        <x-stat-card title="Pengajuan Izin Pending" :value="$pendingLeaves->count()" subtitle="Butuh verifikasi wali" color="amber" iconName="clock" />
        <x-stat-card title="Anomali Bolos Mapel" :value="$bolosCount" subtitle="Lolos gerbang, absen kelas" color="rose" iconName="alert" />
    </div>

    @if($mismatches->isNotEmpty())
        <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-rose-50 border border-rose-600 shadow-xs space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                    <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-rose-950">Deteksi Anomali Bolos Mapel ({{ $mismatches->count() }})</h3>
                    <p class="text-xs text-rose-800">Siswa tercatat masuk gerbang (Lapis 1), namun tidak hadir saat verifikasi guru mapel (Lapis 2).</p>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($mismatches as $mm)
                    <div class="p-3 rounded-xl bg-white border border-rose-600/40 text-xs text-rose-900 flex items-center justify-between gap-2">
                        <span class="font-bold">{{ $mm->student->user->name }}</span>
                        <x-badge variant="alfa" size="xs" :dot="false">{{ $mm->session->courseClass->subject->name }}</x-badge>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-6" x-data="{ studentSearch: '' }">
        <x-card title="Approval Izin / Sakit Siswa" subtitle="Verifikasi pengajuan izin & lampiran surat" class="lg:col-span-4">
            <x-slot:headerActions>
                @if($pendingLeaves->isNotEmpty())
                    <x-badge variant="warning" size="xs">{{ $pendingLeaves->count() }} Pending</x-badge>
                @endif
            </x-slot:headerActions>

            <div class="space-y-3 text-xs">
                @forelse($pendingLeaves as $leave)
                    <div class="p-3.5 rounded-2xl bg-[#F3F6FB] border border-slate-300 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-slate-900 truncate">{{ $leave->student->user->name }}</span>
                            <x-badge :variant="$leave->gate_status" size="xs">{{ strtoupper($leave->gate_status) }}</x-badge>
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            <span class="font-mono font-bold text-[#0B2D5C]">{{ $leave->attendance_date->format('d/m/Y') }}</span> &bull; {{ $leave->request_reason }}
                        </p>
                        @if($leave->attachment_path)
                            <a href="{{ \App\Services\SchoolStorageService::secureUrl($leave->attachment_path) }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] inline-flex items-center gap-1.5 px-2.5 -ml-2.5 rounded-lg text-xs font-bold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                <span>Lihat Lampiran Surat</span>
                            </a>
                        @endif
                        <div class="flex gap-2 pt-1">
                            <form action="{{ route('homeroom.leaves.approve', $leave) }}" method="POST" class="flex-1">
                                @csrf <input type="hidden" name="decision" value="approved">
                                <x-button type="submit" variant="success" size="sm" class="w-full min-h-[44px]">Setujui</x-button>
                            </form>
                            <form action="{{ route('homeroom.leaves.approve', $leave) }}" method="POST" class="flex-1">
                                @csrf <input type="hidden" name="decision" value="rejected">
                                <x-button type="submit" variant="danger-outline" size="sm" class="w-full min-h-[44px]">Tolak</x-button>
                            </form>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Tidak ada pengajuan tertunda" description="Semua pengajuan izin/sakit siswa sudah diproses." />
                @endforelse
            </div>
        </x-card>

        <x-card title="Timeline Kehadiran Harian Kelas" :subtitle="'Tanggal: ' . \Carbon\Carbon::parse($today)->isoFormat('dddd, D MMMM Y')" class="lg:col-span-8" :noPadding="true">
            <x-slot:headerActions>
                <div class="relative">
                    <label for="homeroom-student-search" class="sr-only">Cari nama siswa</label>
                    <input
                        id="homeroom-student-search"
                        type="search"
                        x-model="studentSearch"
                        placeholder="Cari nama siswa..."
                        class="w-48 sm:w-56 min-h-[44px] rounded-xl border border-[#647894] bg-white focus:border-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] pl-9 pr-3 py-2 text-xs text-slate-900 placeholder:text-slate-600"
                    >
                    <svg width="16" height="16" class="w-4 h-4 text-slate-600 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                </div>
            </x-slot:headerActions>

            <x-table-container>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-700 font-bold text-xs border-b border-slate-300">
                        <tr>
                            <th class="px-4 py-3">Siswa &amp; Poin BK</th>
                            <th class="px-4 py-3">Gerbang (Lapis 1)</th>
                            <th class="px-4 py-3">Timeline Mapel (Lapis 2)</th>
                            <th class="px-4 py-3">Status &amp; Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($students as $st)
                            @php
                                $att = $gateAttendances->get($st->id);
                                $timeline = $sessionTimelines->get($st->id, collect());
                                $bkPoints = (int) ($disciplinePointsMap[$st->id] ?? 0);
                            @endphp
                            <tr class="hover:bg-[#F3F6FB] transition-colors" data-search="{{ strtolower($st->user->name) }}" x-show="studentSearch === '' || $el.dataset.search.includes(studentSearch.toLowerCase())">
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('homeroom.students.history', $st) }}" class="font-bold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C] rounded">{{ $st->user->name }}</a>
                                        @if($bkPoints > 0)
                                            <x-badge variant="warning" size="xs" :dot="false">{{ $bkPoints }} Poin</x-badge>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                                        <p class="text-[11px] font-mono text-slate-600">NISN {{ $st->nisn }}</p>
                                        <a href="{{ route('homeroom.students.history', $st) }}" class="min-h-[44px] -my-2.5 inline-flex items-center px-1.5 text-[11px] font-semibold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C] rounded">Riwayat &amp; Grafik</a>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($att)
                                        <x-badge :variant="$att->gate_status" size="xs">{{ strtoupper($att->gate_status) }}</x-badge>
                                    @else
                                        <span class="text-slate-600 text-xs">Belum check-in</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($timeline as $tl)
                                            <x-badge :variant="$tl->status === 'bolos_mapel' ? 'alfa' : 'hadir'" size="xs" :dot="false">
                                                {{ $tl->session->courseClass->subject->code }}: {{ $tl->status }}
                                            </x-badge>
                                        @empty
                                            <span class="text-slate-600">-</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3 space-y-2">
                                    <x-badge :variant="$att?->final_status ?? 'alfa'" size="xs">{{ str_replace('_', ' ', $att?->final_status ?? 'alfa') }}</x-badge>
                                    <details class="text-xs">
                                        <summary class="cursor-pointer min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#EBF2FA] border border-[#647894] text-[#0B2D5C] font-bold hover:bg-[#D7E6F5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">Override / WA Ortu</summary>
                                        <div class="mt-2 space-y-2.5 p-3 rounded-xl bg-white border border-slate-300 min-w-[240px]">
                                            <form action="{{ route('homeroom.attendance.override', $st) }}" method="POST" class="space-y-2">
                                                @csrf
                                                <input type="hidden" name="attendance_date" value="{{ $today }}">
                                                <div>
                                                    <label for="override-status-{{ $st->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">Status Akhir</label>
                                                    <select id="override-status-{{ $st->id }}" name="final_status" class="cursor-pointer w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                                        <option value="hadir_penuh">Hadir Penuh</option>
                                                        <option value="terlambat">Terlambat</option>
                                                        <option value="izin">Izin</option>
                                                        <option value="sakit">Sakit</option>
                                                        <option value="sedang_pkl">Sedang PKL</option>
                                                        <option value="alfa">Alfa</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="override-reason-{{ $st->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">Alasan Override</label>
                                                    <input id="override-reason-{{ $st->id }}" type="text" name="reason" placeholder="Alasan override..." required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                                </div>
                                                <x-button type="submit" size="sm" variant="secondary" class="w-full min-h-[44px]">Simpan Override</x-button>
                                            </form>
                                            @if($st->parent_phone_wa)
                                                <form action="{{ route('homeroom.students.notify-parent', $st) }}" method="POST" class="space-y-2 pt-2 border-t border-slate-200">
                                                    @csrf
                                                    <div>
                                                        <label for="wa-msg-{{ $st->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">Pesan WhatsApp Orang Tua</label>
                                                        <input id="wa-msg-{{ $st->id }}" type="text" name="message" value="Ananda {{ $st->user->name }} perlu perhatian kehadiran/kedisiplinan tanggal {{ \Carbon\Carbon::parse($today)->format('d/m/Y') }}." required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                                    </div>
                                                    <x-button type="submit" size="sm" variant="lime" class="w-full min-h-[44px]">Kirim WA Ortu</x-button>
                                                </form>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state title="Belum ada siswa pada kelas ini" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-container>
        </x-card>
    </div>
</x-app-layout>
