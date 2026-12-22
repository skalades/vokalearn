<div @if($autoRefresh) wire:poll.5s.visible @endif class="space-y-5">
    <!-- Header Kontrol Pengawas -->
    <x-card class="!p-4 sm:!p-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-badge variant="forest" size="xs" :dot="false">{{ $exam->typeLabel() }}</x-badge>
                    @if($exam->is_makeup)
                        <x-badge variant="warning" size="xs" :dot="false">Susulan</x-badge>
                    @endif
                    <x-badge :variant="$exam->is_published ? 'success' : 'neutral'" size="xs">
                        {{ $exam->is_published ? 'Dibuka' : 'Tutup' }}
                    </x-badge>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-bold {{ $autoRefresh ? 'bg-emerald-50 text-emerald-800 border border-emerald-700/40' : 'bg-slate-100 text-slate-700 border border-slate-300' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $autoRefresh ? 'bg-emerald-600' : 'bg-slate-500' }}" aria-hidden="true"></span>
                        {{ $autoRefresh ? 'Pembaruan otomatis 5 dtk' : 'Pembaruan dijeda' }}
                    </span>
                </div>
                <h2 class="text-lg font-extrabold font-space text-slate-900 truncate">{{ $exam->title }}</h2>
                <p class="text-xs text-slate-500">
                    {{ $exam->courseClass?->subject?->name }} &bull;
                    Kelas {{ $exam->courseClass?->schoolClass?->name }} &bull;
                    Durasi {{ $exam->duration_minutes }} Menit &bull;
                    KKTP {{ $exam->courseClass?->subject?->kktp ?? 75 }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#EBF2FA] border border-[#B9D3EE]">
                    <span class="text-[11px] font-semibold text-slate-600">Token:</span>
                    <span class="font-mono font-black text-sm tracking-wider text-[#0B2D5C]">{{ $exam->token }}</span>
                    <button type="button" wire:click="regenerateToken"
                            class="text-[11px] font-bold text-[#0B2D5C] underline hover:opacity-75 cursor-pointer">
                        Acak
                    </button>
                </div>

                <x-button type="button" size="xs" variant="secondary" wire:click="toggleAutoRefresh">
                    {{ $autoRefresh ? 'Jeda Live' : 'Aktifkan Live' }}
                </x-button>

                <x-button type="button" size="xs" :variant="$exam->is_published ? 'danger-outline' : 'lime'" wire:click="togglePublish">
                    {{ $exam->is_published ? 'Tutup Ujian' : 'Buka Ujian' }}
                </x-button>

                <a href="{{ route($exportRoute, ['exam' => $exam, 'format' => 'xlsx']) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold hover:bg-[#123E7A] transition-colors">
                    Ekspor .XLSX
                </a>
                <a href="{{ route($exportRoute, ['exam' => $exam, 'format' => 'csv']) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition-colors">
                    .CSV
                </a>
            </div>
        </div>
    </x-card>

    @if($flashMessage)
        <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-2xl text-xs font-bold border {{ $flashType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
            <span>{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="text-current opacity-60 hover:opacity-100 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Ringkasan Status Peserta -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-stat-card title="Total Peserta" :value="$summary['total_students']" :subtitle="$summary['not_started'] . ' belum mulai'" color="forest" />
        <x-stat-card title="Sedang Mengerjakan" :value="$summary['in_progress']" :subtitle="$summary['expired_unsubmitted'] > 0 ? $summary['expired_unsubmitted'] . ' waktu habis' : 'Aktif di ruang CBT'" :color="$summary['in_progress'] > 0 ? 'amber' : 'emerald'" />
        <x-stat-card title="Selesai Dinilai" :value="$summary['finished']" :subtitle="'Rata-rata ' . number_format($summary['avg_score'], 1) . ' • ' . $summary['needs_grading'] . ' tunggu esai'" color="indigo" />
        <x-stat-card title="Pindah Tab" :value="$summary['flagged']" subtitle="Siswa dengan tab switch > 0" :color="$summary['flagged'] > 0 ? 'rose' : 'emerald'" />
    </div>

    <!-- Filter, Pencarian & Aksi Massal -->
    <x-card class="!p-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $filters = [
                        'all' => 'Semua (' . $summary['total_students'] . ')',
                        'in_progress' => 'Mengerjakan (' . $summary['in_progress'] . ')',
                        'not_started' => 'Belum Mulai (' . $summary['not_started'] . ')',
                        'needs_grading' => 'Koreksi Esai (' . $summary['needs_grading'] . ')',
                        'finished' => 'Selesai (' . $summary['finished'] . ')',
                        'flagged' => 'Pindah Tab (' . $summary['flagged'] . ')',
                    ];
                @endphp
                @foreach($filters as $key => $label)
                    <button type="button" wire:click="setStatusFilter('{{ $key }}')"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer {{ $statusFilter === $key ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama / NIS / NISN..."
                       class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0B2D5C] focus:outline-none">

                @if($summary['in_progress'] > 0)
                    <x-button type="button" size="xs" variant="danger"
                              wire:click="forceSubmitAll"
                              wire:confirm="Force submit seluruh {{ $summary['in_progress'] }} sesi yang sedang mengerjakan sekarang?">
                        Force Submit Semua ({{ $summary['in_progress'] }})
                    </x-button>
                @endif
            </div>
        </div>

        @if($rows->isEmpty())
            <x-empty-state title="Tidak ada peserta sesuai filter" description="Ubah kata kunci pencarian atau pilih filter status lain." />
        @else
            <x-table-container>
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] font-extrabold tracking-wide">
                        <tr>
                            <th class="px-3 py-2.5 text-left">Siswa</th>
                            <th class="px-3 py-2.5 text-left">Status</th>
                            <th class="px-3 py-2.5 text-left">Progres</th>
                            <th class="px-3 py-2.5 text-left">Sisa / Waktu</th>
                            <th class="px-3 py-2.5 text-center">Pindah Tab</th>
                            <th class="px-3 py-2.5 text-right">Nilai</th>
                            <th class="px-3 py-2.5 text-right">Aksi Pengawas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($rows as $row)
                            @php
                                /** @var \App\Models\Student $student */
                                $student = $row['student'];
                                /** @var ?\App\Models\ExamAttempt $attempt */
                                $attempt = $row['latest_attempt'];
                                $badgeVariant = match ($row['proctor_status']) {
                                    'in_progress' => $row['is_expired'] ? 'danger' : 'warning',
                                    'needs_grading' => 'submitted',
                                    'finished' => 'success',
                                    default => 'neutral',
                                };
                                $pct = $row['total_questions'] > 0
                                    ? (int) round(($row['answered_count'] / $row['total_questions']) * 100)
                                    : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors" wire:key="proctor-student-{{ $student->id }}">
                                <td class="px-3 py-3">
                                    <p class="font-extrabold text-slate-900">{{ $student->user?->name ?? '-' }}</p>
                                    <p class="text-[11px] font-mono text-slate-500">
                                        NIS: {{ $student->nis ?? '-' }}@if($row['attempts_count'] > 0) &bull; Ke-{{ $row['attempts_count'] }}/{{ $exam->max_attempts }}@endif
                                    </p>
                                </td>
                                <td class="px-3 py-3">
                                    <x-badge :variant="$badgeVariant" size="xs" :pulse="$row['proctor_status'] === 'in_progress' && ! $row['is_expired']">
                                        {{ $row['status_label'] }}
                                    </x-badge>
                                </td>
                                <td class="px-3 py-3 min-w-[130px]">
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600 mb-1">
                                        <span>{{ $row['answered_count'] }}/{{ $row['total_questions'] }} soal</span>
                                        <span>{{ $pct }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-[#0B2D5C] transition-all" style="width: {{ $pct }}%"></div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-[11px] text-slate-600 whitespace-nowrap">
                                    @if($row['proctor_status'] === 'in_progress')
                                        @if($row['is_expired'])
                                            <span class="font-bold text-rose-600">Waktu habis</span>
                                        @else
                                            <span class="font-mono font-bold text-[#0B2D5C]">
                                                {{ gmdate('H:i:s', (int) $row['remaining_seconds']) }}
                                            </span>
                                        @endif
                                        <span class="block text-[10px] text-slate-400">Mulai {{ $attempt?->started_at?->format('H:i') }}</span>
                                    @elseif($attempt?->submitted_at)
                                        <span class="font-semibold text-slate-700">{{ $attempt->submitted_at->format('d M H:i') }}</span>
                                        <span class="block text-[10px] text-slate-400">Mulai {{ $attempt->started_at?->format('H:i') }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-center">
                                    @if($row['tab_switch_count'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                            {{ $row['tab_switch_count'] }}x
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-mono">0x</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    @if($row['score'] !== null)
                                        <span class="font-extrabold text-sm text-slate-900">{{ number_format((float) $row['score'], 1) }}</span>
                                        @if($row['kktp_status'] !== '-')
                                            <span class="block text-[10px] font-bold {{ $row['kktp_status'] === 'Tuntas' ? 'text-emerald-600' : 'text-rose-600' }}">
                                                {{ $row['kktp_status'] }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    @if($attempt)
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($attempt->status === 'in_progress')
                                                <x-button type="button" size="xs" variant="primary"
                                                          wire:click="forceSubmit({{ $attempt->id }})"
                                                          wire:confirm="Kumpulkan paksa ujian milik {{ $student->user?->name }} sekarang?">
                                                    Force Submit
                                                </x-button>
                                            @endif
                                            <x-button type="button" size="xs" variant="danger-outline"
                                                      wire:click="resetAttempt({{ $attempt->id }})"
                                                      wire:confirm="Reset attempt milik {{ $student->user?->name }}? Data pengerjaan terakhir akan dihapus agar siswa dapat mengulang ujian.">
                                                Reset Attempt
                                            </x-button>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">Menunggu masuk</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-table-container>
        @endif
    </x-card>
</div>
