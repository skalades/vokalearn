@props([
    'history',
    'title' => 'Grafik Perkembangan Nilai',
    'subtitle' => 'Pantau tren rata-rata keseluruhan maupun per mata pelajaran dari semester awal sampai sekarang',
])

@php
    $overallSeries = $history['overall_series'] ?? [];
    $subjectSeries = array_values($history['subject_series'] ?? []);
    $summary = $history['summary'] ?? [];
    $defaultSubjectKey = $subjectSeries[0]['key'] ?? '';
    $chartId = 'vl-trend-' . \Illuminate\Support\Str::random(6);
    $chartConfig = [
        'defaultSubjectKey' => $defaultSubjectKey,
        'overall' => $overallSeries,
        'subjects' => $subjectSeries,
        'bestSemesterLabel' => $summary['best_semester_label'] ?? 'Semua Mapel',
    ];
@endphp

<div
    class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4"
    x-data="gradeTrendChart(@js($chartConfig))"
>
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">{{ $title }}</h2>
            <p class="text-xs text-slate-600 mt-0.5">{{ $subtitle }}</p>
        </div>

        <div class="inline-flex rounded-xl bg-[#F3F6FB] border border-slate-200 p-1 shrink-0" role="tablist" aria-label="Mode Grafik Nilai">
            <button
                type="button"
                role="tab"
                :aria-selected="mode === 'overall'"
                @click="mode = 'overall'; selectedIndex = null"
                class="cursor-pointer min-h-[44px] px-3.5 py-2 rounded-lg text-xs font-extrabold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                :class="mode === 'overall' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs' : 'text-slate-700 hover:text-[#0B2D5C]'"
            >
                Keseluruhan
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="mode === 'subject'"
                @click="mode = 'subject'; selectedIndex = null"
                class="cursor-pointer min-h-[44px] px-3.5 py-2 rounded-lg text-xs font-extrabold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                :class="mode === 'subject' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs' : 'text-slate-700 hover:text-[#0B2D5C]'"
            >
                Per Mapel
            </button>
        </div>
    </div>

    <div x-show="mode === 'subject'" x-cloak class="flex flex-col sm:flex-row sm:items-center gap-2">
        <label for="{{ $chartId }}-subject" class="text-xs font-bold text-slate-700 shrink-0">Pilih Mata Pelajaran:</label>
        <select
            id="{{ $chartId }}-subject"
            x-model="subjectKey"
            @change="selectedIndex = null"
            class="cursor-pointer w-full sm:max-w-sm min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-semibold text-[#0B2D5C] focus:border-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
        >
            <template x-for="sub in subjects" :key="sub.key">
                <option :value="sub.key" x-text="sub.name + ' (' + sub.points.length + ' smt)'"></option>
            </template>
        </select>
    </div>

    @if(count($overallSeries) === 0 && count($subjectSeries) === 0)
        <x-empty-state title="Belum ada histori nilai untuk grafik" description="Grafik perkembangan nilai akan tampil otomatis setelah nilai semester tercatat." />
    @else
        <!-- Ringkasan Seri Aktif -->
        <div class="grid grid-cols-3 gap-2.5 text-xs">
            <div class="p-3 rounded-xl bg-[#F3F6FB] border border-slate-200/80">
                <span class="text-slate-600 block text-[11px] font-semibold">Nilai Terkini</span>
                <strong class="text-base sm:text-lg font-black font-space text-[#0B2D5C] tabular-nums" x-text="activeLatest ? Number(activeLatest.score).toFixed(2) : '-'"></strong>
                <span class="block text-[11px] text-slate-600 truncate" x-text="activeLatest ? activeLatest.short_label : '-'"></span>
            </div>
            <div class="p-3 rounded-xl bg-[#F3F6FB] border border-slate-200/80">
                <span class="text-slate-600 block text-[11px] font-semibold">Tren Awal ke Kini</span>
                <strong
                    class="text-base sm:text-lg font-black font-space tabular-nums"
                    :class="activeDelta === null ? 'text-slate-700' : (activeDelta > 0 ? 'text-emerald-700' : (activeDelta < 0 ? 'text-rose-700' : 'text-[#0B2D5C]'))"
                    x-text="activeDelta === null ? '1 smt' : ((activeDelta > 0 ? '+' : '') + activeDelta.toFixed(2))"
                ></strong>
                <span class="block text-[11px] text-slate-600" x-text="activeDelta === null ? 'Data baru 1 semester' : (activeDelta > 0 ? 'Meningkat' : (activeDelta < 0 ? 'Menurun' : 'Stabil'))"></span>
            </div>
            <div class="p-3 rounded-xl bg-[#F3F6FB] border border-slate-200/80">
                <span class="text-slate-600 block text-[11px] font-semibold">Semester Tercatat</span>
                <strong class="text-base sm:text-lg font-black font-space text-[#0B2D5C] tabular-nums" x-text="activeSeries.points.length"></strong>
                <span class="block text-[11px] text-slate-600 truncate" x-text="activeSeries.kktp !== null ? ('KKTP ' + activeSeries.kktp) : bestSemesterLabel"></span>
            </div>
        </div>

        <!-- Grafik SVG Responsif (dirender pada namespace SVG murni via grade-trend-chart.js) -->
        <div class="w-full overflow-x-auto pb-1">
            <div class="min-w-[320px]">
                <svg
                    viewBox="0 0 640 230"
                    class="w-full h-auto block select-none"
                    role="group"
                    :aria-label="'Grafik interaktif nilai ' + activeSeries.name"
                >
                    <g x-ref="gridLayer"></g>
                    <g x-ref="kktpLayer"></g>
                    <path x-ref="areaLayer" fill="#EBF2FA" opacity="0.85" class="hidden" />
                    <path x-ref="lineLayer" fill="none" stroke="#0B2D5C" stroke-width="2.75" stroke-linejoin="round" stroke-linecap="round" class="hidden" />
                    <g x-ref="pointsLayer"></g>
                </svg>
            </div>
        </div>

        <!-- Detail titik terpilih -->
        <div x-show="focusedPoint" class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-[#EBF2FA] border border-[#0B2D5C]/20 text-xs">
            <div class="min-w-0">
                <span class="font-extrabold text-[#0B2D5C]" x-text="activeSeries.name"></span>
                <span class="text-slate-600"> | </span>
                <span class="font-semibold text-slate-800" x-text="focusedPoint ? focusedPoint.label : ''"></span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="font-black font-space text-[#0B2D5C] tabular-nums" x-text="focusedPoint ? ('Nilai ' + Number(focusedPoint.score).toFixed(2)) : ''"></span>
                <template x-if="focusedPoint && focusedPoint.delta !== null">
                    <span
                        class="px-2 py-0.5 rounded-md font-bold tabular-nums text-[11px]"
                        :class="focusedPoint.delta > 0 ? 'bg-emerald-100 text-emerald-800' : (focusedPoint.delta < 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-800')"
                        x-text="(focusedPoint.delta > 0 ? '+' : '') + Number(focusedPoint.delta).toFixed(2) + ' vs smt lalu'"
                    ></span>
                </template>
            </div>
        </div>

        <!-- Tabel ringkas aksesibel -->
        <details class="text-xs">
            <summary class="cursor-pointer min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#F3F6FB] border border-[#647894] font-bold text-[#0B2D5C] hover:bg-[#EBF2FA] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">Lihat angka dalam bentuk tabel</summary>
            <div class="mt-2 overflow-x-auto border border-slate-300 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-300">
                        <tr>
                            <th class="px-3 py-2.5">Semester</th>
                            <th class="px-3 py-2.5">Kelas</th>
                            <th class="px-3 py-2.5 text-right">Nilai</th>
                            <th class="px-3 py-2.5 text-right">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <template x-for="(pt, idx) in activeSeries.points" :key="'tbl-' + idx">
                            <tr>
                                <td class="px-3 py-2.5 font-semibold text-[#0B2D5C]" x-text="pt.short_label"></td>
                                <td class="px-3 py-2.5 text-slate-700" x-text="pt.class_name"></td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold text-[#0B2D5C] tabular-nums" x-text="Number(pt.score).toFixed(2)"></td>
                                <td class="px-3 py-2.5 text-right font-mono tabular-nums"
                                    :class="pt.delta === null ? 'text-slate-600' : (pt.delta > 0 ? 'text-emerald-700 font-bold' : (pt.delta < 0 ? 'text-rose-700 font-bold' : 'text-slate-600'))"
                                    x-text="pt.delta === null ? '-' : ((pt.delta > 0 ? '+' : '') + Number(pt.delta).toFixed(2))"
                                ></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </details>

        <p x-show="missingSemestersText !== ''" x-cloak class="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-700/40 text-amber-950 text-xs">
            <strong>Keterangan arsip:</strong> Nilai pada <strong x-text="missingSemestersText"></strong> belum tersedia karena berkas nilai semester tersebut belum diunggah oleh Guru Mapel / Wali Kelas.
        </p>
    @endif
</div>
