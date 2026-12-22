<x-app-layout title="Portal Orang Tua | VokaLearn">
    <x-page-header
        title="Portal Monitoring Orang Tua / Wali"
        subtitle="Pantau kehadiran harian 2-lapis, kedisiplinan, progres tugas, nilai akhir mapel, dan unduh rapor digital ananda."
    />

    <div x-data="{ activeChild: 0 }" class="space-y-5">
        @if($childrenData->count() > 1)
            <div class="flex flex-wrap gap-2">
                @foreach($childrenData as $idx => $item)
                    <button
                        type="button"
                        @click="activeChild = {{ $idx }}"
                        :class="activeChild === {{ $idx }} ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-white text-slate-700 border-slate-200 hover:bg-[#EBF2FA]'"
                        class="px-4 py-2 rounded-2xl border text-xs font-extrabold transition-colors cursor-pointer"
                    >
                        {{ $item['student']->user->name }} ({{ $item['student']->currentClass?->name ?? 'Alumni' }})
                    </button>
                @endforeach
            </div>
        @endif

        @forelse($childrenData as $idx => $item)
            @php
                $st = $item['student'];
                $attTotal = $item['recent_attendances']->count();
                $attGood = $item['recent_attendances']->whereIn('final_status', ['hadir_penuh', 'terlambat', 'sedang_pkl'])->count();
                $attPct = $attTotal > 0 ? round(($attGood / $attTotal) * 100) : 0;
                $avgScore = $item['grades']->count() > 0 ? round($item['grades']->avg('numeric_score'), 1) : 0;
                $overdueList = $item['overdue_assignments'] ?? collect();
                $upcomingList = $item['upcoming_assignments'] ?? collect();
            @endphp
            <div x-show="activeChild === {{ $idx }}" @if($idx > 0) x-cloak @endif class="space-y-5">
                <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                    <x-stat-card title="Status Akademik" :value="$st->is_on_pkl ? 'PKL' : ucfirst($st->status)" :subtitle="$st->is_on_pkl ? $st->pkl_company_name : ($st->currentClass?->name ?? '-')" color="forest" iconName="academic-cap" />
                    <x-stat-card title="Kehadiran 7 Hari" :value="$attPct . '%'" :subtitle="$attGood . ' dari ' . $attTotal . ' hari hadir'" color="emerald" iconName="check-circle" :progress="$attPct" />
                    <x-stat-card title="Tunggakan Tugas" :value="$overdueList->count()" :subtitle="$upcomingList->count() . ' tugas aktif belum dikumpul'" :color="$overdueList->count() > 0 ? 'rose' : 'emerald'" iconName="clock" />
                    <x-stat-card title="Rata-rata Nilai" :value="$avgScore" :subtitle="$item['grades']->count() . ' mapel dirilis'" color="lime" iconName="chart" :progress="min(100, $avgScore)" />
                    <x-stat-card title="Poin Kedisiplinan" :value="$item['discipline_points']" :subtitle="$item['report_cards']->count() . ' rapor tersedia'" :color="$item['discipline_points'] > 0 ? 'rose' : 'blue'" iconName="shield" />
                </div>

                @if($overdueList->isNotEmpty())
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-extrabold text-rose-950">Tunggakan Tugas Lewat Tenggat ({{ $overdueList->count() }})</p>
                            <x-badge variant="danger" size="xs" :dot="false">Perlu Tindak Lanjut</x-badge>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-2">
                            @foreach($overdueList as $ov)
                                <div class="p-3 rounded-xl bg-white border border-rose-200/80 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $ov->title }}</p>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $ov->module->courseClass->subject->name }}</p>
                                    </div>
                                    <span class="text-[10px] font-mono font-bold text-rose-700 shrink-0">
                                        Due {{ $ov->due_at?->format('d/m H:i') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <x-card :title="$st->user->name" :subtitle="($st->currentClass?->name ?? 'Alumni') . ' | ' . $st->major->name . ' (NISN: ' . $st->nisn . ')'">
                    <div class="grid lg:grid-cols-3 gap-5 text-xs">
                        <div>
                            <p class="font-extrabold text-[#0B2D5C] mb-2.5 uppercase tracking-wider text-[11px]">Presensi 7 Hari Terakhir</p>
                            <div class="space-y-2">
                                @forelse($item['recent_attendances'] as $att)
                                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#F3F6FB] border border-slate-200/70">
                                        <span class="font-mono font-semibold text-slate-700">{{ $att->attendance_date->format('d/m/Y') }}</span>
                                        <x-badge :variant="$att->final_status" size="xs">{{ str_replace('_', ' ', $att->final_status) }}</x-badge>
                                    </div>
                                @empty
                                    <x-empty-state title="Belum ada riwayat presensi" />
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <p class="font-extrabold text-[#0B2D5C] mb-2.5 uppercase tracking-wider text-[11px]">Rekap Nilai Mapel</p>
                            <div class="space-y-2.5">
                                @forelse($item['grades'] as $g)
                                    @php $kktp = $g->courseClass->subject->kktp ?? 75; @endphp
                                    <div class="p-2.5 rounded-xl bg-[#F3F6FB] border border-slate-200/70 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-800 truncate">{{ $g->courseClass->subject->name }}</span>
                                            <span class="font-extrabold font-mono {{ $g->numeric_score >= $kktp ? 'text-emerald-700' : 'text-rose-600' }}">{{ $g->numeric_score }}</span>
                                        </div>
                                        <x-progress-bar :value="$g->numeric_score" :max="100" :showValue="false" :color="$g->numeric_score >= $kktp ? 'emerald' : 'rose'" height="h-1.5" />
                                    </div>
                                @empty
                                    <x-empty-state title="Nilai belum dipublikasikan" />
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <p class="font-extrabold text-[#0B2D5C] mb-2.5 uppercase tracking-wider text-[11px]">Rapor Digital, P5 &amp; Tugas Terbaru</p>
                            <div class="space-y-2 mb-4">
                                @forelse($item['report_cards'] as $rc)
                                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#EBF2FA] border border-[#B9D3EE]">
                                        <span class="font-extrabold text-[#0B2D5C]">{{ $rc->academicYear->label }}</span>
                                        <a href="{{ route('parent.rapor.pdf', $rc) }}" class="px-3 py-1 rounded-lg bg-[#0B2D5C] text-[#FBBF24] text-[11px] font-extrabold">Unduh PDF</a>
                                    </div>
                                @empty
                                    <p class="p-3 rounded-xl bg-slate-50 text-slate-600">Belum ada rapor semester yang dirilis.</p>
                                @endforelse
                                @if(($item['p5_assessments'] ?? collect())->isNotEmpty())
                                    <div class="flex items-center justify-between p-3 rounded-xl bg-teal-50 border border-teal-200">
                                        <span class="font-extrabold text-teal-900">Rapor Projek P5 ({{ $item['p5_assessments']->count() }} projek)</span>
                                        <a href="{{ route('parent.p5.pdf', $item['student']) }}" class="px-3 py-1 rounded-lg bg-teal-900 text-white text-[11px] font-extrabold">Unduh P5 PDF</a>
                                    </div>
                                @endif
                            </div>
                            <div class="space-y-1.5">
                                @foreach($item['submissions'] as $sub)
                                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#F3F6FB] border border-slate-200/70">
                                        <span class="truncate pr-2 font-medium text-slate-700">{{ $sub->assignment->title }}</span>
                                        <x-badge :variant="$sub->final_score !== null ? 'success' : 'info'" size="xs" :dot="false">{{ $sub->final_score ?? 'Terkirim' }}</x-badge>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-card>
            </div>
        @empty
            <x-card><x-empty-state title="Belum ada data anak tertaut" /></x-card>
        @endforelse
    </div>
</x-app-layout>
