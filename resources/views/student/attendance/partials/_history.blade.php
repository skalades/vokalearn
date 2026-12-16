@php
    $hadirCount = $history->where('final_status', 'hadir_penuh')->count();
    $lateCount = $history->where('final_status', 'terlambat')->count();
    $leaveCount = $history->whereIn('final_status', ['izin', 'sakit', 'sedang_pkl'])->count();
    $absentCount = $history->whereIn('final_status', ['alfa', 'bolos_mapel', 'tidak_checkout'])->count();
@endphp

<div class="space-y-3 h-full">
    <div class="flex items-center justify-between px-0.5">
        <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Riwayat presensi</h2>
        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[#0B2D5C] text-xs font-extrabold tabular-nums">
            {{ $history->count() }} hari
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
        @if($history->isNotEmpty())
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                <div class="px-2 py-2.5 rounded-xl bg-emerald-50 border border-emerald-700/30">
                    <p class="text-base font-extrabold font-space text-emerald-900 tabular-nums leading-none">{{ $hadirCount }}</p>
                    <p class="text-xs font-bold text-emerald-800 mt-1">Hadir</p>
                </div>
                <div class="px-2 py-2.5 rounded-xl bg-amber-50 border border-amber-700/35">
                    <p class="text-base font-extrabold font-space text-amber-900 tabular-nums leading-none">{{ $lateCount }}</p>
                    <p class="text-xs font-bold text-amber-900 mt-1">Terlambat</p>
                </div>
                <div class="px-2 py-2.5 rounded-xl bg-sky-50 border border-sky-700/30">
                    <p class="text-base font-extrabold font-space text-sky-900 tabular-nums leading-none">{{ $leaveCount }}</p>
                    <p class="text-xs font-bold text-sky-900 mt-1">Izin/PKL</p>
                </div>
                <div class="px-2 py-2.5 rounded-xl bg-rose-50 border border-rose-700/35">
                    <p class="text-base font-extrabold font-space text-rose-900 tabular-nums leading-none">{{ $absentCount }}</p>
                    <p class="text-xs font-bold text-rose-900 mt-1">Alfa</p>
                </div>
            </div>

            <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 max-h-[300px] overflow-y-auto custom-scrollbar pr-1 text-xs">
                @foreach($history as $row)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#F3F6FB] border border-slate-300 flex flex-col items-center justify-center shrink-0">
                                <span class="text-xs font-extrabold font-space text-[#0B2D5C] leading-none tabular-nums">{{ $row->attendance_date?->format('d') ?? '--' }}</span>
                                <span class="text-[10px] font-bold text-slate-600 mt-0.5">{{ $row->attendance_date?->isoFormat('MMM') ?? '' }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-[#0B2D5C] text-[13px] truncate">{{ $row->attendance_date?->isoFormat('dddd, D MMM Y') }}</p>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-600 mt-0.5 font-mono tabular-nums">
                                    <span>Masuk {{ $row->checkin_at?->format('H.i') ?? '--.--' }}</span>
                                    <span class="text-slate-400" aria-hidden="true">&bull;</span>
                                    <span>Pulang {{ $row->checkout_at?->format('H.i') ?? '--.--' }}</span>
                                    @if($row->total_sessions_count > 0)
                                        <span class="text-slate-400" aria-hidden="true">&bull;</span>
                                        <span>{{ $row->attended_sessions_count }}/{{ $row->total_sessions_count }} sesi</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <x-badge :variant="$row->final_status ?? 'neutral'" size="xs">
                            {{ ucwords(str_replace('_', ' ', $row->final_status ?? '-')) }}
                        </x-badge>
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state title="Belum ada riwayat presensi" description="Riwayat presensi harianmu akan tampil di sini." />
        @endif
    </div>
</div>
