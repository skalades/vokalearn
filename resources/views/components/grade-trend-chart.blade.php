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
@endphp

<div
    class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4"
    x-data="{
        mode: 'overall',
        subjectKey: @js($defaultSubjectKey),
        overall: @js($overallSeries),
        subjects: @js($subjectSeries),
        selectedIndex: null,
        get activeSeries() {
            if (this.mode === 'overall') {
                return { name: 'Rata-rata Keseluruhan', category: 'all', points: this.overall, kktp: null };
            }
            const found = this.subjects.find(s => s.key === this.subjectKey) || this.subjects[0];
            if (!found) {
                return { name: 'Mata Pelajaran', category: 'umum', points: [], kktp: null };
            }
            const kktp = found.points.length ? found.points[found.points.length - 1].kktp : null;
            return { name: found.name, category: found.category, points: found.points, kktp };
        },
        get chartPoints() {
            const pts = this.activeSeries.points || [];
            if (!pts.length) return [];
            const w = 640, h = 230, padL = 44, padR = 26, padT = 24, padB = 40;
            const plotW = w - padL - padR;
            const plotH = h - padT - padB;
            const vals = pts.map(p => Number(p.score));
            const rawMin = Math.min(...vals, this.activeSeries.kktp ?? 65);
            const minVal = Math.max(0, Math.floor((rawMin - 6) / 5) * 5);
            const maxVal = Math.min(100, Math.ceil((Math.max(...vals, 90) + 4) / 5) * 5);
            const span = Math.max(10, maxVal - minVal);
            return pts.map((p, i) => {
                const x = pts.length === 1 ? padL + plotW / 2 : padL + (i / (pts.length - 1)) * plotW;
                const y = padT + (1 - (Number(p.score) - minVal) / span) * plotH;
                return { ...p, x: Math.round(x * 10) / 10, y: Math.round(y * 10) / 10, minVal, maxVal };
            });
        },
        get yTicks() {
            const pts = this.chartPoints;
            if (!pts.length) return [];
            const minVal = pts[0].minVal, maxVal = pts[0].maxVal;
            const h = 230, padT = 24, padB = 40, plotH = h - padT - padB;
            const ticks = [];
            for (let i = 0; i <= 4; i++) {
                const val = Math.round(minVal + ((maxVal - minVal) * i) / 4);
                const y = padT + (1 - i / 4) * plotH;
                ticks.push({ val, y: Math.round(y * 10) / 10 });
            }
            return ticks;
        },
        get kktpY() {
            const kktp = this.activeSeries.kktp;
            const pts = this.chartPoints;
            if (kktp === null || !pts.length) return null;
            const minVal = pts[0].minVal, maxVal = pts[0].maxVal;
            if (kktp < minVal || kktp > maxVal) return null;
            const padT = 24, plotH = 230 - padT - 40;
            return Math.round((padT + (1 - (kktp - minVal) / Math.max(10, maxVal - minVal)) * plotH) * 10) / 10;
        },
        get linePath() {
            const pts = this.chartPoints;
            if (!pts.length) return '';
            return pts.map((p, i) => (i === 0 ? 'M' : 'L') + p.x + ',' + p.y).join(' ');
        },
        get areaPath() {
            const pts = this.chartPoints;
            if (pts.length < 2) return '';
            const baseline = 230 - 40;
            return this.linePath + ' L' + pts[pts.length - 1].x + ',' + baseline + ' L' + pts[0].x + ',' + baseline + ' Z';
        },
        get activeDelta() {
            const pts = this.activeSeries.points || [];
            if (pts.length < 2) return null;
            return Math.round((Number(pts[pts.length - 1].score) - Number(pts[0].score)) * 100) / 100;
        },
        get activeLatest() {
            const pts = this.activeSeries.points || [];
            return pts.length ? pts[pts.length - 1] : null;
        },
        get focusedPoint() {
            const pts = this.chartPoints;
            if (!pts.length) return null;
            if (this.selectedIndex !== null && pts[this.selectedIndex]) return pts[this.selectedIndex];
            return pts[pts.length - 1];
        },
        get missingSemestersText() {
            const pts = this.activeSeries.points || [];
            const nums = pts
                .map(p => {
                    const m = String(p.short_label || '').match(/(\d+)/);
                    return m ? parseInt(m[1], 10) : null;
                })
                .filter(n => n !== null);
            if (nums.length < 2) return '';
            const minN = Math.min(...nums);
            const maxN = Math.max(...nums);
            const present = new Set(nums);
            const missing = [];
            for (let s = minN; s <= maxN; s++) {
                if (!present.has(s)) missing.push('Semester ' + s);
            }
            return missing.join(', ');
        }
    }"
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
            class="cursor-pointer w-full sm:max-w-sm min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-[#0B2D5C] focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20"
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
                <span class="block text-[11px] text-slate-600 truncate" x-text="activeSeries.kktp !== null ? ('KKTP ' + activeSeries.kktp) : '{{ $summary['best_semester_label'] ?? 'Semua Mapel' }}'"></span>
            </div>
        </div>

        <!-- Grafik SVG Responsif -->
        <div class="w-full overflow-x-auto pb-1">
            <div class="min-w-[320px]">
                <svg
                    viewBox="0 0 640 230"
                    class="w-full h-auto block select-none"
                    role="img"
                    :aria-label="'Grafik nilai ' + activeSeries.name"
                >
                    <!-- Garis bantu horizontal Y -->
                    <template x-for="tick in yTicks" :key="'y-' + tick.val">
                        <g>
                            <line x1="44" :y1="tick.y" x2="614" :y2="tick.y" stroke="#CBD5E1" stroke-width="1" stroke-dasharray="3 3" />
                            <text x="36" :y="tick.y + 4" text-anchor="end" font-size="11" fill="#475569" font-family="Plus Jakarta Sans, sans-serif" x-text="tick.val"></text>
                        </g>
                    </template>

                    <!-- Garis KKTP saat mode per mapel -->
                    <template x-if="kktpY !== null">
                        <g>
                            <line x1="44" :y1="kktpY" x2="614" :y2="kktpY" stroke="#D97706" stroke-width="1.5" stroke-dasharray="6 4" />
                            <text x="614" :y="kktpY - 5" text-anchor="end" font-size="10" font-weight="700" fill="#B45309" x-text="'KKTP ' + activeSeries.kktp"></text>
                        </g>
                    </template>

                    <!-- Area bawah garis -->
                    <path x-show="areaPath" :d="areaPath" fill="#EBF2FA" opacity="0.85" />

                    <!-- Garis utama -->
                    <path x-show="chartPoints.length > 1" :d="linePath" fill="none" stroke="#0B2D5C" stroke-width="2.75" stroke-linejoin="round" stroke-linecap="round" />

                    <!-- Titik data interaktif -->
                    <template x-for="(pt, idx) in chartPoints" :key="'pt-' + idx">
                        <g
                            class="cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                            tabindex="0"
                            role="button"
                            :aria-label="pt.label + ': nilai ' + pt.score"
                            @mouseenter="selectedIndex = idx"
                            @click="selectedIndex = idx"
                            @focus="selectedIndex = idx"
                            @keydown.enter.prevent="selectedIndex = idx"
                            @keydown.space.prevent="selectedIndex = idx"
                        >
                            <circle :cx="pt.x" :cy="pt.y" r="14" fill="transparent" />
                            <circle
                                :cx="pt.x"
                                :cy="pt.y"
                                :r="focusedPoint && focusedPoint.label === pt.label ? 7 : 5"
                                :fill="focusedPoint && focusedPoint.label === pt.label ? '#FBBF24' : '#FFFFFF'"
                                stroke="#0B2D5C"
                                stroke-width="2.5"
                            />
                            <text :x="pt.x" :y="pt.y - 12" text-anchor="middle" font-size="11" font-weight="700" fill="#0B2D5C" font-family="Space Grotesk, sans-serif" x-text="Number(pt.score).toFixed(1)"></text>
                            <text :x="pt.x" y="210" text-anchor="middle" font-size="11" font-weight="600" fill="#334155" font-family="Plus Jakarta Sans, sans-serif" x-text="pt.short_label"></text>
                            <text :x="pt.x" y="224" text-anchor="middle" font-size="9.5" fill="#64748B" font-family="Plus Jakarta Sans, sans-serif" x-text="pt.class_name"></text>
                        </g>
                    </template>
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
            <summary class="cursor-pointer font-bold text-[#0B2D5C] hover:underline py-1">Lihat angka dalam bentuk tabel</summary>
            <div class="mt-2 overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2">Semester</th>
                            <th class="px-3 py-2">Kelas</th>
                            <th class="px-3 py-2 text-right">Nilai</th>
                            <th class="px-3 py-2 text-right">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(pt, idx) in activeSeries.points" :key="'tbl-' + idx">
                            <tr>
                                <td class="px-3 py-2 font-semibold text-[#0B2D5C]" x-text="pt.short_label"></td>
                                <td class="px-3 py-2 text-slate-700" x-text="pt.class_name"></td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-[#0B2D5C] tabular-nums" x-text="Number(pt.score).toFixed(2)"></td>
                                <td class="px-3 py-2 text-right font-mono tabular-nums"
                                    :class="pt.delta === null ? 'text-slate-500' : (pt.delta > 0 ? 'text-emerald-700 font-bold' : (pt.delta < 0 ? 'text-rose-700 font-bold' : 'text-slate-600'))"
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
