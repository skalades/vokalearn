@php
    $semesters = $history['semesters'] ?? collect();
    $summary = $history['summary'] ?? [];
@endphp

<x-app-layout :title="'Riwayat Akademik ' . $student->user->name">
    <x-page-header
        :title="$student->user->name"
        :subtitle="'NIS/NISN: ' . ($student->nis ?: '-') . ' / ' . $student->nisn . ' | Kelas Saat Ini: ' . ($student->currentClass?->name ?? 'Alumni') . ' | Jurusan: ' . ($student->major?->name ?? '-')"
    >
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('homeroom.rapor.index') }}"
               class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition-colors">
                Kembali ke Rapor
            </a>
            @if($canReview)
                <a href="{{ route('homeroom.revisions.index') }}"
                   class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors">
                    Antrean Revisi
                </a>
            @endif
        </div>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card title="Total Semester" :value="$summary['total_semesters'] ?? 0" subtitle="Rekam jejak lintas kelas" color="forest" iconName="layers" />
        <x-stat-card title="Rata-rata Kumulatif" :value="$summary['overall_average'] !== null ? number_format($summary['overall_average'], 2) : '-'" subtitle="Seluruh nilai akhir" color="blue" iconName="chart" />
        <x-stat-card title="Rata-rata Terkini" :value="$summary['latest_average'] !== null ? number_format($summary['latest_average'], 2) : '-'" :subtitle="$summary['best_semester_label'] ? ('Tertinggi: ' . $summary['best_semester_label']) : 'Belum ada nilai'" color="emerald" iconName="check-circle" />
        <x-stat-card title="Mapel Dipantau" :value="$summary['total_subjects_tracked'] ?? 0" subtitle="Tersambung antar tingkat" color="lime" iconName="award" />
    </div>

    <div class="space-y-6">
        <x-grade-trend-chart
            :history="$history"
            title="Grafik Perkembangan Nilai Siswa"
            subtitle="Bandingkan rata-rata keseluruhan maupun per mata pelajaran dari Kelas X sampai kelas saat ini."
        />

        <!-- Biodata Ringkas -->
        <x-card title="Biodata Siswa (Jilid Rapor)" subtitle="Perubahan biodata oleh siswa membutuhkan persetujuan Wali Kelas aktif.">
            <dl class="grid sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3 text-xs">
                <div><dt class="text-slate-600 font-semibold">Nama Lengkap</dt><dd class="font-bold text-[#0B2D5C] mt-0.5">{{ $student->user->name }}</dd></div>
                <div><dt class="text-slate-600 font-semibold">Tempat / Tanggal Lahir</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $student->birth_place ?: '-' }}, {{ $student->birth_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}</dd></div>
                <div><dt class="text-slate-600 font-semibold">Jenis Kelamin / Agama</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $student->gender ?: '-' }} / {{ $student->religion ?: '-' }}</dd></div>
                <div><dt class="text-slate-600 font-semibold">Sekolah Asal</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $student->origin_school ?: '-' }}</dd></div>
                <div><dt class="text-slate-600 font-semibold">Orang Tua (Ayah / Ibu)</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $student->father_name ?: '-' }} / {{ $student->mother_name ?: '-' }}</dd></div>
                <div><dt class="text-slate-600 font-semibold">Alamat Siswa</dt><dd class="font-bold text-slate-900 mt-0.5">{{ $student->address ?: '-' }}</dd></div>
            </dl>
        </x-card>

        <!-- Histori Nilai & Rapor Lintas Semester -->
        <x-card title="Arsip Nilai & Rapor per Semester" subtitle="Seluruh riwayat dari wali kelas sebelumnya tetap terbuka dan tanda tangan asli tiap semester tidak berubah.">
            <div class="space-y-4">
                @forelse($semesters as $sem)
                    <section
                        x-data="{ open: {{ $loop->last ? 'true' : 'false' }} }"
                        class="rounded-2xl border border-slate-300 bg-white overflow-hidden"
                    >
                        <div class="p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white hover:bg-[#EBF2FA]/50 transition-colors">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-controls="semester-panel-{{ $loop->index }}"
                                class="cursor-pointer min-h-[44px] flex-1 min-w-0 text-left flex items-start justify-between gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-extrabold text-sm text-[#0B2D5C]">{{ $sem['semester_label'] }} ({{ $sem['class_name'] }})</span>
                                        <x-badge variant="forest" size="xs" :dot="false">{{ $sem['period_label'] }}</x-badge>
                                        <x-badge variant="info" size="xs" :dot="false">Fase {{ $sem['phase'] }}</x-badge>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1">
                                        Wali Kelas saat itu: <strong class="text-slate-800">{{ $sem['homeroom_name'] }}</strong>
                                        @if($sem['headmaster_name'])
                                            | {{ $sem['headmaster_title'] }}: {{ $sem['headmaster_name'] }}
                                        @endif
                                    </p>
                                </div>
                                <svg width="18" height="18" class="w-4 h-4 text-[#0B2D5C] shrink-0 mt-1 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <span class="px-2.5 py-1.5 rounded-xl bg-[#F3F6FB] border border-slate-300 text-xs font-extrabold text-[#0B2D5C] tabular-nums">
                                    Rata-rata {{ $sem['average_score'] !== null ? number_format($sem['average_score'], 2) : '-' }}
                                </span>
                                @if($sem['report_card'])
                                    <a href="{{ route('homeroom.rapor.pdf', $sem['report_card']) }}"
                                       class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                        Unduh PDF Rapor
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div id="semester-panel-{{ $loop->index }}" x-show="open" @if(! $loop->last) x-cloak @endif class="p-4 border-t border-slate-200 bg-white space-y-3">
                            <div class="flex flex-wrap gap-3 text-xs text-slate-700">
                                <span><strong>Sakit:</strong> {{ $sem['sick_days'] }} hari</span>
                                <span><strong>Izin:</strong> {{ $sem['permission_days'] }} hari</span>
                                <span><strong>Tanpa Keterangan:</strong> {{ $sem['absent_days'] }} hari</span>
                                @if($sem['promotion_decision'])
                                    <span><strong>Keputusan:</strong> {{ ucwords(str_replace('_', ' ', $sem['promotion_decision'])) }}</span>
                                @endif
                            </div>

                            @if($sem['grades']->isNotEmpty())
                                <x-table-container>
                                    <table class="w-full text-xs text-left">
                                        <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-300">
                                            <tr>
                                                <th class="px-3 py-2.5">Kelompok</th>
                                                <th class="px-3 py-2.5">Mata Pelajaran</th>
                                                <th class="px-3 py-2.5 text-right">Nilai</th>
                                                <th class="px-3 py-2.5">Capaian Kompetensi</th>
                                                @if($canReview)
                                                    <th class="px-3 py-2.5 text-right">Aksi</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200">
                                            @foreach($sem['grades'] as $g)
                                                <tr>
                                                    <td class="px-3 py-2.5 text-slate-600 capitalize align-top">{{ $g->courseClass?->subject?->category ?? '-' }}</td>
                                                    <td class="px-3 py-2.5 font-semibold text-[#0B2D5C] align-top">{{ $g->courseClass?->subject?->name ?? '-' }}</td>
                                                    <td class="px-3 py-2.5 text-right font-mono font-extrabold text-[#0B2D5C] tabular-nums align-top">{{ $g->numeric_score !== null ? number_format($g->numeric_score, 2) : '-' }}</td>
                                                    <td class="px-3 py-2.5 text-slate-700 align-top">
                                                        @if($g->competency_strength)
                                                            <p>{{ $g->competency_strength }}</p>
                                                        @endif
                                                        @if($g->competency_guidance)
                                                            <p class="text-slate-600 mt-0.5">{{ $g->competency_guidance }}</p>
                                                        @endif
                                                        @if(!$g->competency_strength && !$g->competency_guidance)
                                                            {{ $g->competency_description ?: '-' }}
                                                        @endif
                                                    </td>
                                                    @if($canReview)
                                                        <td class="px-3 py-2.5 text-right align-top">
                                                            <details class="text-left inline-block">
                                                                <summary class="cursor-pointer min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#EBF2FA] hover:bg-[#D7E6F5] border border-[#647894] text-[#0B2D5C] text-xs font-bold whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                                                    Perbaiki Nilai
                                                                </summary>
                                                                <form action="{{ route('homeroom.grades.correct', $g) }}" method="POST" class="mt-2 p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-300 space-y-2.5 w-64 sm:w-80">
                                                                    @csrf
                                                                    <p class="font-extrabold text-[#0B2D5C] text-xs">Koreksi Langsung ({{ $sem['class_name'] }})</p>
                                                                    <div>
                                                                        <label for="corr-score-{{ $g->id }}" class="block text-xs font-semibold text-slate-700 mb-1">Nilai Akhir (0 sampai 100)</label>
                                                                        <input id="corr-score-{{ $g->id }}" type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $g->numeric_score }}" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                                                    </div>
                                                                    <div>
                                                                        <label for="corr-strength-{{ $g->id }}" class="block text-xs font-semibold text-slate-700 mb-1">Capaian Penguasaan</label>
                                                                        <textarea id="corr-strength-{{ $g->id }}" name="competency_strength" rows="2" class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">{{ $g->competency_strength }}</textarea>
                                                                    </div>
                                                                    <div>
                                                                        <label for="corr-guidance-{{ $g->id }}" class="block text-xs font-semibold text-slate-700 mb-1">Capaian Pendampingan</label>
                                                                        <textarea id="corr-guidance-{{ $g->id }}" name="competency_guidance" rows="2" class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">{{ $g->competency_guidance }}</textarea>
                                                                    </div>
                                                                    <div>
                                                                        <label for="corr-reason-{{ $g->id }}" class="block text-xs font-semibold text-slate-700 mb-1">Alasan Koreksi (wajib)</label>
                                                                        <input id="corr-reason-{{ $g->id }}" type="text" name="reason" required placeholder="Contoh: Penyesuaian sesuai leger asli" class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                                                    </div>
                                                                    <x-button type="submit" size="sm" variant="primary" class="w-full min-h-[44px]">Simpan Koreksi &amp; Catat Audit</x-button>
                                                                </form>
                                                            </details>
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </x-table-container>
                            @else
                                <x-empty-state title="Belum ada nilai mapel" description="Nilai semester ini belum tercatat di sistem." />
                            @endif
                        </div>
                    </section>
                @empty
                    <x-empty-state title="Belum ada riwayat semester" description="Nilai dan rapor siswa lintas kelas akan muncul di sini." />
                @endforelse
            </div>
        </x-card>

        @if($revisions->isNotEmpty())
            <x-card title="Riwayat Pengajuan Perbaikan Siswa">
                <div class="divide-y divide-slate-200 text-xs">
                    @foreach($revisions as $rev)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-[#0B2D5C]">
                                    {{ $rev->fieldLabel() }}
                                    @if($rev->request_type === 'grade')
                                        ({{ $rev->subjectFinalGrade?->courseClass?->subject?->name ?? '-' }}, {{ $rev->schoolClass?->name ?? '-' }})
                                    @endif
                                </p>
                                <p class="text-slate-600">{{ $rev->old_value ?? '(kosong)' }} menjadi <strong class="text-slate-900">{{ $rev->approved_value ?? $rev->proposed_value }}</strong> | Alasan: {{ $rev->reason }}</p>
                            </div>
                            <x-badge :variant="$rev->status === 'approved' ? 'aktif' : ($rev->status === 'rejected' ? 'alfa' : 'warning')" size="xs">
                                {{ $rev->statusLabel() }}
                            </x-badge>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif
    </div>
</x-app-layout>
