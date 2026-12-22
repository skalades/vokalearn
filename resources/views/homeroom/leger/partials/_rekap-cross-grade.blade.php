@php
    $periodColumns = $rekapData['period_columns'] ?? [];
    $rekapRows = $rekapData['rows'] ?? [];
    $groupedPeriods = collect($periodColumns)->groupBy('grade_level');
@endphp

<div x-data="{ searchRekap: '' }" class="space-y-4">
    <div class="bg-white rounded-2xl border border-[#0B2D5C]/15 p-4 sm:px-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div>
            <h2 class="text-sm sm:text-base font-extrabold font-space text-[#0B2D5C]">
                Rekapitulasi Rata-Rata Lintas Tingkat ({{ $selectedClass->name }})
            </h2>
            <p class="text-slate-600 mt-0.5">
                Klik judul kolom semester pada tabel di bawah untuk langsung membuka dan mengedit sheet tingkat terkait.
            </p>
        </div>
        <div class="relative w-full sm:w-64 shrink-0">
            <label for="rekap-search" class="sr-only">Cari siswa pada rekap lintas tingkat</label>
            <input id="rekap-search"
                   type="search"
                   x-model="searchRekap"
                   placeholder="Cari nama, NIS, atau NISN..."
                   class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white pl-9 pr-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
            <svg width="16" height="16" class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
        </div>
    </div>

    @if(empty($rekapRows))
        <x-card title="Rekap Lintas Tingkat">
            <x-empty-state
                title="Belum ada siswa terdaftar di rombel ini"
                description="Tambahkan atau tempatkan siswa ke rombel ini melalui menu Pengguna & Dapodik agar rekap nilai lintas tingkat dapat ditampilkan."
            />
        </x-card>
    @else
        <div class="bg-white rounded-2xl border border-[#0B2D5C]/20 shadow-xs overflow-hidden">
            <div class="overflow-auto max-h-[75dvh] max-w-full custom-scrollbar">
                <table class="min-w-full border-collapse text-xs">
                    <thead class="sticky top-0 z-30">
                        <tr class="bg-[#0B2D5C] text-white">
                            <th rowspan="2" scope="col" class="w-11 min-w-[44px] max-w-[44px] px-2 py-2.5 text-center font-space font-bold border-r border-white/15 sm:sticky sm:left-0 sm:z-40 bg-[#0B2D5C]">
                                No
                            </th>
                            <th rowspan="2" scope="col" class="min-w-[180px] sm:min-w-[215px] px-3 py-2.5 text-left font-bold border-r border-white/20 sm:sticky sm:left-11 sm:z-40 bg-[#0B2D5C] sm:shadow-[2px_0_0_0_rgba(11,45,92,0.3)]">
                                Peserta Didik (NIS / NISN)
                            </th>
                            @foreach($groupedPeriods as $gl => $cols)
                                @php $firstCol = $cols->first(); @endphp
                                <th colspan="{{ $cols->count() }}" scope="colgroup"
                                    class="px-3 py-2 text-center font-extrabold text-[#FBBF24] border-b border-r border-white/15 {{ $loop->even ? 'bg-[#071E3D]' : 'bg-[#123E7A]' }}">
                                    {{ $firstCol['grade_label'] }}
                                </th>
                            @endforeach
                            <th colspan="3" scope="colgroup" class="px-3 py-2 text-center font-extrabold text-[#DAE7F7] border-b border-white/15 bg-[#0B2D5C]">
                                Ringkasan Kumulatif
                            </th>
                        </tr>
                        <tr class="bg-[#F3F6FB] text-[#0B2D5C] border-b border-slate-300">
                            @foreach($periodColumns as $pCol)
                                @php
                                    $jumpUrl = route('homeroom.leger.index', array_filter([
                                        'class_id' => $selectedClass->id,
                                        'sheet' => (string) $pCol['grade_level'],
                                        'academic_year_id' => $pCol['academic_year_id'],
                                        'semester' => $pCol['semester'],
                                    ]));
                                @endphp
                                <th scope="col" class="min-w-[96px] px-2 py-2 text-center border-r border-slate-300">
                                    <a href="{{ $jumpUrl }}"
                                       class="inline-flex flex-col items-center hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C] rounded px-1">
                                        <span class="font-extrabold text-[#0B2D5C]">{{ $pCol['short_label'] }}</span>
                                        <span class="text-[10px] font-semibold text-slate-600">{{ $pCol['year_name'] ?? ucfirst($pCol['semester']) }}</span>
                                    </a>
                                </th>
                            @endforeach
                            <th scope="col" class="min-w-[84px] px-2.5 py-2 text-right font-extrabold border-r border-slate-300 bg-[#EBF2FA]/70">Rata2 Total</th>
                            <th scope="col" class="min-w-[78px] px-2.5 py-2 text-right font-extrabold border-r border-slate-300 bg-[#EBF2FA]/70">Selisih</th>
                            <th scope="col" class="min-w-[66px] px-2 py-2 text-center font-extrabold bg-[#EBF2FA]/70">Rank</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach($rekapRows as $r)
                            @php $searchHaystack = mb_strtolower($r['name'].' '.$r['nis'].' '.$r['nisn']); @endphp
                            <tr x-show="searchRekap.trim() === '' || @js($searchHaystack).includes(searchRekap.trim().toLowerCase())"
                                class="hover:bg-[#F3F6FB]/75 transition-colors">
                                <td class="w-11 min-w-[44px] max-w-[44px] px-2 py-2 text-center font-space font-bold text-slate-700 tabular-nums border-r border-slate-200 sm:sticky sm:left-0 sm:z-10 bg-[#F3F6FB]">
                                    {{ $r['row_number'] }}
                                </td>
                                <td class="px-3 py-2 border-r border-slate-300 sm:sticky sm:left-11 sm:z-10 bg-white sm:shadow-[2px_0_0_0_rgba(100,120,148,0.28)]">
                                    <a href="{{ $r['history_url'] }}" class="font-bold text-[#0B2D5C] hover:underline block truncate max-w-[200px]">
                                        {{ $r['name'] }}
                                    </a>
                                    <span class="text-[11px] font-mono text-slate-600 tabular-nums">{{ $r['nis'] }} &bull; {{ $r['nisn'] }}</span>
                                </td>
                                @foreach($periodColumns as $pCol)
                                    @php $semCell = $r['semesters'][$pCol['key']] ?? ['avg' => null, 'subject_count' => 0]; @endphp
                                    <td class="px-2.5 py-2 text-right font-space tabular-nums border-r border-slate-200 {{ $semCell['avg'] === null ? 'bg-sky-50/55' : '' }}">
                                        @if($semCell['avg'] !== null)
                                            <span class="font-bold text-slate-900">{{ number_format((float) $semCell['avg'], 2) }}</span>
                                            <span class="block text-[10px] font-sans text-slate-600">{{ $semCell['subject_count'] }} mapel</span>
                                        @else
                                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-sky-50 border border-dashed border-sky-700 text-sky-900 text-[10px] font-sans font-bold"
                                                  title="Nilai semester ini belum terisi">? Kosong</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-2.5 py-2 text-right font-space font-extrabold text-[#0B2D5C] tabular-nums border-r border-slate-200 bg-[#F3F6FB]/70">
                                    {{ $r['overall_avg'] !== null ? number_format((float) $r['overall_avg'], 2) : '-' }}
                                </td>
                                <td class="px-2.5 py-2 text-right font-space font-bold tabular-nums border-r border-slate-200 bg-[#F3F6FB]/70">
                                    @if($r['delta'] !== null)
                                        <span class="{{ $r['delta'] > 0 ? 'text-emerald-800' : ($r['delta'] < 0 ? 'text-rose-800' : 'text-slate-700') }}">
                                            {{ $r['delta'] > 0 ? '+' : '' }}{{ number_format((float) $r['delta'], 2) }}
                                        </span>
                                    @else
                                        <span class="text-slate-600">-</span>
                                    @endif
                                </td>
                                <td class="px-2 py-2 text-center font-space font-extrabold text-[#0B2D5C] tabular-nums bg-[#F3F6FB]/70">
                                    {{ $r['rank'] ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
