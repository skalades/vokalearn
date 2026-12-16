@php
    $allIds = $exams->map(fn ($row) => (int) $row['exam']->id)->values()->all();
@endphp

<x-app-layout title="Panel Panitia Ujian ASAS — Admin Sekolah">
    <x-page-header
        title="Panel Panitia Ujian ASAS & ASTS"
        subtitle="Pantau jadwal, kesiapan paket soal, peserta aktif, status buka/tutup, dan pengelolaan token seluruh ujian lintas jurusan & rombel."
    />

    <!-- Ringkasan Statistik Panitia -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <x-stat-card
            title="Total Paket Ujian"
            :value="$summary['total_exams']"
            :subtitle="$activeYear?->name ? $activeYear->name . ' (' . $activeYear->semester . ')' : 'Semua Tahun Ajaran'"
            color="forest"
        />
        <x-stat-card
            title="Sedang Dibuka"
            :value="$summary['open_exams']"
            subtitle="Aktif sesuai jadwal CBT"
            :color="$summary['open_exams'] > 0 ? 'emerald' : 'amber'"
        />
        <x-stat-card
            title="Kesiapan Soal"
            :value="$summary['ready_exams']"
            :subtitle="$summary['unready_exams'] > 0 ? $summary['unready_exams'] . ' paket kosong/belum approved' : 'Semua paket soal siap'"
            :color="$summary['unready_exams'] > 0 ? 'amber' : 'emerald'"
        />
        <x-stat-card
            title="Peserta Aktif"
            :value="$summary['active_participants']"
            :subtitle="$summary['finished_participants'] . ' sudah mengumpulkan'"
            color="indigo"
        />
    </div>

    <div
        x-data="{
            allIds: @json($allIds),
            selectedIds: [],
            toggleAll(checked) {
                this.selectedIds = checked ? [...this.allIds] : [];
            },
            isSelected(id) {
                return this.selectedIds.includes(id);
            },
            toggleOne(id) {
                if (this.isSelected(id)) {
                    this.selectedIds = this.selectedIds.filter(item => item !== id);
                } else {
                    this.selectedIds.push(id);
                }
            }
        }"
        class="space-y-4"
    >
        <!-- Filter Terpusat -->
        <x-card class="!p-4">
            <form method="GET" action="{{ route('admin.exams.committee') }}" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs">
                <select name="exam_type" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                    <option value="asas_asts" @selected($filters['exam_type'] === 'asas_asts')>ASTS &amp; ASAS (Termasuk PTS/PAS)</option>
                    <option value="asas" @selected($filters['exam_type'] === 'asas')>ASAS Saja</option>
                    <option value="asts" @selected($filters['exam_type'] === 'asts')>ASTS Saja</option>
                    <option value="ukk" @selected($filters['exam_type'] === 'ukk')>UKK</option>
                    <option value="remedial" @selected($filters['exam_type'] === 'remedial')>Remedial</option>
                    <option value="all" @selected($filters['exam_type'] === 'all')>Semua Tipe Ujian</option>
                </select>

                <select name="major_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                    <option value="">Semua Jurusan</option>
                    @foreach($majors as $major)
                        <option value="{{ $major->id }}" @selected((int) $filters['major_id'] === (int) $major->id)>{{ $major->code }} — {{ $major->name }}</option>
                    @endforeach
                </select>

                <select name="grade_level" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                    <option value="">Semua Tingkat</option>
                    <option value="10" @selected((int) $filters['grade_level'] === 10)>Tingkat X</option>
                    <option value="11" @selected((int) $filters['grade_level'] === 11)>Tingkat XI</option>
                    <option value="12" @selected((int) $filters['grade_level'] === 12)>Tingkat XII</option>
                    <option value="13" @selected((int) $filters['grade_level'] === 13)>Tingkat XIII</option>
                </select>

                <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                    <option value="open" @selected($filters['status'] === 'open')>Sedang Dibuka</option>
                    <option value="scheduled" @selected($filters['status'] === 'scheduled')>Terjadwal</option>
                    <option value="closed" @selected($filters['status'] === 'closed')>Ditutup / Selesai</option>
                    <option value="unready" @selected($filters['status'] === 'unready')>Soal Belum Siap</option>
                </select>

                <input type="text" name="search" value="{{ $filters['search'] }}"
                       placeholder="Cari mapel, kelas, guru, token..."
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2">

                <div class="flex items-center gap-2">
                    <x-button type="submit" size="sm" variant="primary" class="flex-1">Terapkan</x-button>
                    <a href="{{ route('admin.exams.committee') }}"
                       class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                </div>
            </form>
        </x-card>

        <!-- Aksi Massal Panitia (Standalone Form, No Nested Forms) -->
        <div x-show="selectedIds.length > 0" x-cloak class="rounded-2xl bg-[#0B2D5C] text-white px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-sm">
            <div class="text-xs font-bold">
                <span class="font-mono text-[#FBBF24]" x-text="selectedIds.length"></span> ujian dipilih
            </div>

            <form action="{{ route('admin.exams.committee.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2 text-xs">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="exam_ids[]" :value="id">
                </template>

                <x-button type="submit" name="action" value="publish" size="xs" variant="lime">Buka Serentak</x-button>
                <x-button type="submit" name="action" value="unpublish" size="xs" variant="secondary">Tutup Serentak</x-button>
                <x-button type="submit" name="action" value="regenerate_tokens" size="xs" variant="secondary">Acak Token</x-button>

                <div class="flex items-center gap-1.5 pl-2 border-l border-white/20">
                    <input type="text" name="shared_token" minlength="4" maxlength="6" pattern="[A-Za-z0-9]{4,6}"
                           placeholder="Token sama (opsional)"
                           class="w-36 rounded-lg border border-white/25 bg-white/10 px-2.5 py-1 text-white placeholder:text-white/60 font-mono uppercase text-xs">
                    <x-button type="submit" name="action" value="sync_token" size="xs" variant="lime">Samakan Token</x-button>
                </div>
            </form>
        </div>

        <!-- Tabel Rekap Ujian Lintas Rombel & Jurusan -->
        <x-card title="Rekap Jadwal & Kesiapan Ujian CBT" :subtitle="'Menampilkan ' . $exams->count() . ' paket ujian'" :noPadding="true">
            <x-table-container>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                        <tr>
                            <th class="px-3 py-3 w-9">
                                <input type="checkbox"
                                       :checked="allIds.length > 0 && selectedIds.length === allIds.length"
                                       @change="toggleAll($event.target.checked)"
                                       aria-label="Pilih semua ujian"
                                       class="rounded border-slate-300">
                            </th>
                            <th class="px-3 py-3">Ujian &amp; Jadwal</th>
                            <th class="px-3 py-3">Rombel, Jurusan &amp; Pengampu</th>
                            <th class="px-3 py-3">Kesiapan Soal</th>
                            <th class="px-3 py-3">Peserta CBT</th>
                            <th class="px-3 py-3">Status &amp; Token</th>
                            <th class="px-3 py-3 text-right">Kontrol Panitia</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($exams as $row)
                            @php
                                /** @var \App\Models\Exam $exam */
                                $exam = $row['exam'];
                                $cc = $exam->courseClass;
                                $class = $cc?->schoolClass;
                                $major = $class?->major;
                            @endphp
                            <tr class="hover:bg-[#F8FAF6] transition-colors align-top">
                                <td class="px-3 py-3">
                                    <input type="checkbox"
                                           :checked="isSelected({{ (int) $exam->id }})"
                                           @change="toggleOne({{ (int) $exam->id }})"
                                           aria-label="Pilih {{ $exam->title }}"
                                           class="rounded border-slate-300 mt-1">
                                </td>
                                <td class="px-3 py-3 space-y-1 min-w-[200px]">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <x-badge variant="forest" size="xs" :dot="false">{{ $exam->typeLabel() }}</x-badge>
                                        @if($exam->is_makeup)
                                            <x-badge variant="warning" size="xs" :dot="false">Susulan</x-badge>
                                        @endif
                                    </div>
                                    <p class="font-extrabold text-[#0B2D5C] text-xs leading-snug">{{ $exam->title }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono">
                                        {{ $exam->start_at?->format('d/m H:i') ?? 'Bebas' }} &ndash; {{ $exam->end_at?->format('d/m H:i') ?? 'Bebas' }}
                                        &bull; {{ $exam->duration_minutes }}m
                                    </p>
                                </td>
                                <td class="px-3 py-3 space-y-0.5 min-w-[180px]">
                                    <p class="font-bold text-slate-900">{{ $cc?->subject?->name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-600">
                                        {{ $class?->name ?? '-' }}
                                        @if($major)
                                            <span class="text-slate-400">&bull; {{ $major->code }}</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-slate-500">{{ $cc?->teacher?->user?->name ?? 'Guru belum diatur' }}</p>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @if($row['readiness_status'] === 'ready')
                                        <x-badge variant="success" size="xs">Siap ({{ $row['questions_count'] }} soal)</x-badge>
                                    @elseif($row['readiness_status'] === 'needs_review')
                                        <x-badge variant="warning" size="xs">{{ $row['questions_count'] }} soal ({{ $row['pending_review_count'] }} draft)</x-badge>
                                    @else
                                        <x-badge variant="danger" size="xs">Kosong (0 soal)</x-badge>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap space-y-0.5 text-[11px]">
                                    <p class="font-semibold text-slate-800">
                                        <span class="text-amber-700 font-bold">{{ $row['in_progress_count'] }}</span> aktif &bull;
                                        <span class="text-emerald-700 font-bold">{{ $row['submitted_count'] }}</span>/{{ $row['target_students_count'] }} selesai
                                    </p>
                                    <p class="text-slate-500">
                                        {{ $row['not_started_count'] }} belum mulai
                                        @if($row['flagged_count'] > 0)
                                            &bull; <span class="text-rose-700 font-bold">{{ $row['flagged_count'] }} pindah tab</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-3 py-3 space-y-1.5 min-w-[175px]">
                                    <div>
                                        @if($row['window_state'] === 'open')
                                            <x-badge variant="aktif" size="xs">Dibuka</x-badge>
                                        @elseif($row['window_state'] === 'scheduled')
                                            <x-badge variant="warning" size="xs">Terjadwal</x-badge>
                                        @elseif($row['window_state'] === 'ended')
                                            <x-badge variant="neutral" size="xs">Berakhir</x-badge>
                                        @else
                                            <x-badge variant="nonaktif" size="xs">Ditutup</x-badge>
                                        @endif
                                    </div>
                                    <form action="{{ route('admin.exams.token.update', $exam) }}" method="POST" class="flex items-center gap-1">
                                        @csrf
                                        <input type="text" name="token" value="{{ $exam->token }}" minlength="4" maxlength="6" pattern="[A-Za-z0-9]{4,6}" required
                                               class="w-20 rounded-lg border border-slate-300 bg-white px-2 py-1 font-mono font-bold uppercase tracking-wider text-[11px] text-[#0B2D5C]">
                                        <x-button type="submit" size="xs" variant="secondary">Set</x-button>
                                    </form>
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <form action="{{ route('admin.exams.token.update', $exam) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="regenerate" value="1">
                                            <x-button type="submit" size="xs" variant="lime">Acak</x-button>
                                        </form>
                                        <form action="{{ route('admin.exams.toggle', $exam) }}" method="POST">
                                            @csrf
                                            <x-button type="submit" size="xs" :variant="$exam->is_published ? 'danger-outline' : 'primary'">
                                                {{ $exam->is_published ? 'Tutup' : 'Buka' }}
                                            </x-button>
                                        </form>
                                        <a href="{{ route('admin.exams.monitor', $exam) }}"
                                           class="px-2.5 py-1 rounded-lg bg-[#EBF2FA] border border-[#B9D3EE] text-[#0B2D5C] font-extrabold text-[11px] hover:bg-[#e1efc5]">
                                            Pantau
                                        </a>
                                        <a href="{{ route('admin.exams.export', ['exam' => $exam, 'format' => 'xlsx']) }}"
                                           class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold text-[11px] hover:bg-slate-50">
                                            .xlsx
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-empty-state title="Belum ada jadwal ujian ditemukan" description="Sesuaikan filter atau tunggu guru menerbitkan paket ujian ASTS/ASAS." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-container>
        </x-card>
    </div>
</x-app-layout>
