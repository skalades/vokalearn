@php
    $publicPortfolioUrl = route('public.portfolio', $student->nisn);
    $historySemesters = $history['semesters'] ?? collect();
    $editableGrades = $history['editable_grades'] ?? collect();
    $gradesCount = $editableGrades->count() > 0 ? $editableGrades->count() : ($courses ?? collect())->count();
    $revisionsCount = ($revisions ?? collect())->count();
    $portfolioTabs = [
        ['id' => 'dokumen', 'label' => 'Rapor', 'count' => $reportCards->count() + $certificates->count()],
        ['id' => 'nilai', 'label' => 'Grafik & Nilai', 'count' => $gradesCount],
        ['id' => 'revisi', 'label' => 'Ajukan Revisi', 'count' => $revisionsCount],
        ['id' => 'karya', 'label' => 'Karya & PKL', 'count' => $portfolios->count()],
        ['id' => 'riwayat', 'label' => 'Riwayat', 'count' => ($enrollments ?? collect())->count()],
    ];

    $requestedTab = request('tab');
    $initialTab = in_array($requestedTab, ['dokumen', 'nilai', 'revisi', 'karya', 'riwayat'], true) ? $requestedTab : 'dokumen';
@endphp

<x-student-mobile-layout title="Rapor, Nilai & Portofolio | VokaLearn">
    <div
        x-data="{
            activeTab: @js($initialTab),
            copied: false,
            copyError: false,
            async copyLink() {
                this.copyError = false;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(@js($publicPortfolioUrl));
                    } else {
                        const tmp = document.createElement('textarea');
                        tmp.value = @js($publicPortfolioUrl);
                        tmp.setAttribute('readonly', '');
                        tmp.style.position = 'fixed';
                        tmp.style.opacity = '0';
                        document.body.appendChild(tmp);
                        tmp.select();
                        const ok = document.execCommand('copy');
                        document.body.removeChild(tmp);
                        if (!ok) throw new Error('copy-failed');
                    }
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                } catch {
                    this.copyError = true;
                    setTimeout(() => this.copyError = false, 3500);
                }
            }
        }"
    >
        <x-student.page-hero
            :backHref="route('student.home')"
            backLabel="Kembali"
            title="Rapor & Portofolio"
            :subtitle="($student->user->name ?? auth()->user()->name) . ' • ' . ($student->currentClass?->name ?? 'Alumni') . ' • ' . ($student->major->name ?? '')"
        >
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $publicPortfolioUrl }}" target="_blank" rel="noopener"
                   class="flex-1 sm:flex-initial min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] active:scale-[0.98] text-[#0B2D5C] text-xs font-extrabold transition-all shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    Buka Portofolio Publik
                </a>
                <button type="button"
                        @click="copyLink()"
                        class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 active:scale-[0.98] border border-white/20 text-white text-xs font-bold transition-all shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                    <span x-text="copied ? 'Tautan Tersalin' : 'Salin Tautan'"></span>
                </button>
            </div>
            <p x-show="copyError" x-cloak role="alert" class="mt-2 px-3 py-2 rounded-xl bg-rose-50 border border-rose-600 text-rose-800 text-xs font-semibold">
                Gagal menyalin otomatis. Salin tautan secara manual: <span class="font-mono select-all">{{ $publicPortfolioUrl }}</span>
            </p>
        </x-student.page-hero>

        <div class="px-4 py-5 sm:px-0 space-y-5">
            <!-- Summary Strip -->
            <div class="vl-stu-enter vl-stu-d1 grid grid-cols-2 lg:grid-cols-4 gap-3">
                <x-stat-card title="Rapor Dirilis" :value="$reportCards->count()" color="forest" iconName="shield" :compactMobile="true" :interactive="true" @click="activeTab = 'dokumen'" />
                <x-stat-card title="E-Sertifikat" :value="$certificates->count()" color="lime" iconName="award" :compactMobile="true" :interactive="true" @click="activeTab = 'dokumen'" />
                <x-stat-card title="Nilai Mapel" :value="$gradesCount" color="blue" iconName="chart" :compactMobile="true" :interactive="true" @click="activeTab = 'nilai'" />
                <x-stat-card title="Karya Portofolio" :value="$portfolios->count()" color="emerald" iconName="layers" :compactMobile="true" :interactive="true" @click="activeTab = 'karya'" />
            </div>

            <!-- Tab Bar -->
            <x-student.tab-bar :tabs="$portfolioTabs" :mobileOnly="false" :sticky="true" label="Menu Rapor dan Nilai" class="vl-stu-enter vl-stu-d2" />

            <!-- Tab 1: Rapor & Sertifikat (Hairline-divided, zero nested boxes) -->
            <div x-show="activeTab === 'dokumen'"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-6">
                    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3 h-full">
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Rapor semester</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Dokumen resmi Kurikulum Merdeka bertanda tangan QR</p>
                        </div>

                        @if($reportCards->isNotEmpty())
                            <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 text-xs">
                                @foreach($reportCards as $rc)
                                    <div class="py-3.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-extrabold text-[#0B2D5C] text-sm truncate">{{ $rc->academicYear->label }}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                <x-badge variant="forest" size="xs" :dot="false">Fase {{ $rc->phase }}</x-badge>
                                                @if($rc->promotion_decision)
                                                    <x-badge :variant="$rc->promotion_decision" size="xs" :dot="false">{{ ucwords(str_replace('_', ' ', $rc->promotion_decision)) }}</x-badge>
                                                @endif
                                            </div>
                                        </div>
                                        <a href="{{ route('student.rapor.pdf', $rc) }}"
                                           class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                            Unduh PDF
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <x-empty-state title="Rapor semester belum dirilis" description="Rapor akan muncul otomatis setelah dipublikasikan oleh Wali Kelas." />
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3 h-full">
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">E-Sertifikat kompetensi</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Diverifikasi Kepala Jurusan &amp; QR publik</p>
                        </div>

                        @if($certificates->isNotEmpty())
                            <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 text-xs">
                                @foreach($certificates as $cert)
                                    <div class="py-3.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-extrabold text-[#0B2D5C] text-sm truncate">{{ $cert->title }}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                <x-badge variant="lime" size="xs" :dot="false">{{ $cert->predicate }}</x-badge>
                                                <span class="text-xs font-mono text-slate-600">{{ $cert->verification_token }}</span>
                                            </div>
                                        </div>
                                        <a href="{{ route('student.certificates.pdf', $cert) }}"
                                           class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                            Unduh PDF
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <x-empty-state title="Belum ada E-Sertifikat terbit" description="E-Sertifikat kompetensi kejuruan akan tampil setelah diterbitkan Kajur." />
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tab 2: Grafik Perkembangan & Rekap Nilai Lintas Semester -->
            <div x-show="activeTab === 'nilai'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
                <x-grade-trend-chart
                    :history="$history"
                    title="Grafik Kenaikan Nilai"
                    subtitle="Pilih Keseluruhan untuk rata-rata per semester atau Per Mapel untuk melihat tren dari Kelas X sampai sekarang."
                />

                @if(($courses ?? collect())->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Rekap nilai semester aktif</h2>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $activeYear?->label ?? 'Semester Aktif' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-[#F3F6FB] text-[#0B2D5C] text-xs font-extrabold tabular-nums">
                            {{ $courses->count() }} mapel
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs">
                        @foreach($courses as $cc)
                            @php
                                $grade = ($finalGradesMap ?? collect())->get($cc->id);
                                $kktp = (float) ($cc->subject->kktp ?? 75);
                                $numeric = $grade?->numeric_score;
                                $isBelowKktp = $numeric !== null && $numeric < $kktp;
                            @endphp
                            <a href="{{ route('student.courses.show', $cc) }}"
                               class="vl-tile p-4 rounded-2xl bg-[#F3F6FB] hover:bg-[#EBF2FA]/70 border border-slate-300/80 hover:border-[#0B2D5C]/45 space-y-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-extrabold text-sm text-[#0B2D5C] truncate">{{ $cc->subject->name }}</p>
                                        <p class="text-xs text-slate-600 truncate mt-0.5">
                                            {{ $cc->teacher->user->name ?? '-' }} &bull; KKTP {{ $kktp }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-xl font-black font-space tabular-nums {{ $isBelowKktp ? 'text-rose-700' : 'text-[#0B2D5C]' }}">
                                            {{ $numeric !== null ? number_format($numeric, 1) : '-' }}
                                        </span>
                                        <span class="block text-xs font-bold {{ $numeric === null ? 'text-slate-600' : ($isBelowKktp ? 'text-rose-700' : 'text-emerald-800') }}">
                                            {{ $numeric === null ? 'Belum final' : ($isBelowKktp ? 'Perlu remedial' : 'Tuntas') }}
                                        </span>
                                    </div>
                                </div>

                                @if($grade)
                                    <div class="grid grid-cols-4 gap-2 pt-2.5 border-t border-slate-200 text-center text-xs">
                                        <div>
                                            <span class="text-slate-600 block">Formatif</span>
                                            <strong class="text-[#0B2D5C] font-mono tabular-nums">{{ $grade->formative_score !== null ? number_format($grade->formative_score, 0) : '-' }}</strong>
                                        </div>
                                        <div>
                                            <span class="text-slate-600 block">Sumatif</span>
                                            <strong class="text-[#0B2D5C] font-mono tabular-nums">{{ $grade->summative_score !== null ? number_format($grade->summative_score, 0) : '-' }}</strong>
                                        </div>
                                        <div>
                                            <span class="text-slate-600 block">PTS</span>
                                            <strong class="text-[#0B2D5C] font-mono tabular-nums">{{ $grade->pts_score !== null ? number_format($grade->pts_score, 0) : '-' }}</strong>
                                        </div>
                                        <div>
                                            <span class="text-slate-600 block">PAS</span>
                                            <strong class="text-[#0B2D5C] font-mono tabular-nums">{{ $grade->pas_score !== null ? number_format($grade->pas_score, 0) : '-' }}</strong>
                                        </div>
                                    </div>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Arsip nilai per semester</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Menemukan nilai yang keliru di semester lalu? Ajukan perbaikan lewat tab Ajukan Revisi.</p>
                        </div>
                        <button type="button" @click="activeTab = 'revisi'"
                                class="cursor-pointer min-h-[44px] px-3.5 py-2 rounded-xl bg-[#EBF2FA] hover:bg-[#D7E6F5] border border-[#0B2D5C]/25 text-[#0B2D5C] text-xs font-extrabold">
                            Ajukan Perbaikan Nilai
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($historySemesters->reverse() as $sem)
                            <details class="rounded-xl border border-slate-200 bg-[#F3F6FB] overflow-hidden" @if($loop->first) open @endif>
                                <summary class="cursor-pointer px-4 py-3 flex flex-wrap items-center justify-between gap-2 bg-white hover:bg-[#EBF2FA]/50 text-xs">
                                    <div>
                                        <span class="font-extrabold text-[#0B2D5C]">{{ $sem['semester_label'] }} ({{ $sem['class_name'] }})</span>
                                        <span class="text-slate-600 ml-1.5">{{ $sem['period_label'] }}</span>
                                    </div>
                                    <span class="font-extrabold font-space text-[#0B2D5C] tabular-nums">
                                        Rata-rata {{ $sem['average_score'] !== null ? number_format($sem['average_score'], 2) : '-' }}
                                    </span>
                                </summary>
                                <div class="border-t border-slate-200 bg-white divide-y divide-slate-100 text-xs">
                                    @forelse($sem['grades'] as $g)
                                        <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-[#0B2D5C] truncate">{{ $g->courseClass?->subject?->name ?? '-' }}</p>
                                                <p class="text-[11px] text-slate-600 capitalize">{{ $g->courseClass?->subject?->category ?? '-' }}</p>
                                            </div>
                                            <span class="text-sm font-black font-space text-[#0B2D5C] tabular-nums shrink-0">
                                                {{ $g->numeric_score !== null ? number_format($g->numeric_score, 2) : '-' }}
                                            </span>
                                        </div>
                                    @empty
                                        <p class="px-4 py-3 text-slate-600">Belum ada nilai pada semester ini.</p>
                                    @endforelse
                                </div>
                            </details>
                        @empty
                            <x-empty-state title="Belum ada riwayat nilai" description="Nilai lintas semester akan tampil setelah guru mapel atau admin memfinalkan leger." />
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Tab 2b: Pengajuan Perbaikan Biodata & Nilai Historis -->
            <div x-show="activeTab === 'revisi'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Form Koreksi Biodata -->
                    <form
                        action="{{ route('student.revisions.biodata') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3 text-xs"
                        x-data="{
                            field: 'name',
                            currentMap: @js($biodataCurrentValues ?? []),
                            get currentText() { return this.currentMap[this.field] || '(belum diisi)'; }
                        }"
                    >
                        @csrf
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Ajukan perbaikan biodata</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Perubahan diterapkan setelah disetujui oleh Wali Kelas aktif Anda.</p>
                        </div>

                        <div>
                            <label for="rev-bio-field" class="block font-bold text-slate-700 mb-1">Data yang Ingin Diperbaiki</label>
                            <select id="rev-bio-field" name="target_field" x-model="field" required
                                    class="cursor-pointer w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20">
                                @foreach(($biodataFields ?? []) as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-slate-600">Tercatat saat ini: <strong class="text-[#0B2D5C]" x-text="currentText"></strong></p>
                        </div>

                        <div>
                            <label for="rev-bio-val" class="block font-bold text-slate-700 mb-1">Perbaikan yang Diusulkan</label>
                            <input id="rev-bio-val" type="text" name="proposed_value" required placeholder="Tulis data yang benar (tanggal format YYYY-MM-DD)"
                                   class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20">
                        </div>

                        <div>
                            <label for="rev-bio-reason" class="block font-bold text-slate-700 mb-1">Alasan Perbaikan</label>
                            <textarea id="rev-bio-reason" name="reason" rows="2" required placeholder="Contoh: Ejaan nama kurang huruf sesuai Akta Kelahiran / KK"
                                      class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20"></textarea>
                        </div>

                        <div>
                            <label for="rev-bio-file" class="block font-bold text-slate-700 mb-1">Lampiran Bukti (Opsional, JPG/PNG/PDF maks 2 MB)</label>
                            <input id="rev-bio-file" type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"
                                   class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#EBF2FA] file:text-[#0B2D5C] file:font-bold">
                        </div>

                        <button type="submit" class="cursor-pointer w-full min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold transition-colors">
                            Kirim Pengajuan Biodata
                        </button>
                    </form>

                    <!-- Form Koreksi Nilai Historis -->
                    <form
                        action="{{ route('student.revisions.grade') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3 text-xs"
                        x-data="{
                            gradeId: @js((string) ($editableGrades->first()?->id ?? '')),
                            gradeScores: @js($editableGrades->mapWithKeys(fn ($g) => [(string) $g->id => $g->numeric_score !== null ? (string) $g->numeric_score : '-'])->all()),
                            get currentScore() { return this.gradeScores[this.gradeId] ?? '-'; }
                        }"
                    >
                        @csrf
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Ajukan perbaikan nilai (termasuk semester lalu)</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Meskipun sekarang di kelas atas, Anda tetap dapat mengajukan koreksi nilai Kelas X atau XI.</p>
                        </div>

                        @if($editableGrades->isNotEmpty())
                            <div>
                                <label for="rev-grade-id" class="block font-bold text-slate-700 mb-1">Pilih Nilai Mapel &amp; Semester</label>
                                <select id="rev-grade-id" name="subject_final_grade_id" x-model="gradeId" required
                                        class="cursor-pointer w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20">
                                    @foreach($editableGrades as $eg)
                                        <option value="{{ $eg->id }}">
                                            {{ $eg->courseClass?->schoolClass?->name ?? '-' }} ({{ $eg->academicYear?->label ?? '-' }}) - {{ $eg->courseClass?->subject?->name ?? '-' }} [Nilai: {{ $eg->numeric_score !== null ? number_format($eg->numeric_score, 2) : '-' }}]
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[11px] text-slate-600">Nilai tercatat saat ini: <strong class="text-[#0B2D5C]" x-text="currentScore"></strong></p>
                            </div>

                            <input type="hidden" name="target_field" value="numeric_score">

                            <div>
                                <label for="rev-grade-val" class="block font-bold text-slate-700 mb-1">Nilai Akhir yang Benar (0 sampai 100)</label>
                                <input id="rev-grade-val" type="number" step="0.01" min="0" max="100" name="proposed_value" required placeholder="Contoh: 85"
                                       class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20">
                            </div>

                            <div>
                                <label for="rev-grade-reason" class="block font-bold text-slate-700 mb-1">Alasan Koreksi Nilai</label>
                                <textarea id="rev-grade-reason" name="reason" rows="2" required placeholder="Contoh: Nilai rapor cetak tertulis 85 namun di sistem 75"
                                          class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus:border-[#0B2D5C] focus:ring-2 focus:ring-[#0B2D5C]/20"></textarea>
                            </div>

                            <div>
                                <label for="rev-grade-file" class="block font-bold text-slate-700 mb-1">Foto Rapor / Bukti Nilai (Opsional, maks 2 MB)</label>
                                <input id="rev-grade-file" type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"
                                       class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#EBF2FA] file:text-[#0B2D5C] file:font-bold">
                            </div>

                            <button type="submit" class="cursor-pointer w-full min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold transition-colors">
                                Kirim Pengajuan Koreksi Nilai
                            </button>
                        @else
                            <x-empty-state title="Belum ada nilai yang dapat diajukan" description="Nilai akhir yang sudah masuk dari guru mapel atau impor leger akan tampil di pilihan ini." />
                        @endif
                    </form>
                </div>

                <!-- Status Pengajuan Revisi Siswa -->
                <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3">
                    <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Riwayat pengajuan perbaikan Anda</h2>
                    @if(($revisions ?? collect())->isNotEmpty())
                        <div class="divide-y divide-slate-200 text-xs">
                            @foreach($revisions as $rev)
                                <div class="py-3 space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="font-extrabold text-[#0B2D5C]">
                                            {{ $rev->fieldLabel() }}
                                            @if($rev->request_type === 'grade' && $rev->subjectFinalGrade?->courseClass?->subject)
                                                : {{ $rev->subjectFinalGrade->courseClass->subject->name }} ({{ $rev->schoolClass?->name ?? '-' }}, {{ $rev->academicYear?->label ?? '-' }})
                                            @endif
                                        </p>
                                        <x-badge :variant="$rev->status === 'approved' ? 'aktif' : ($rev->status === 'rejected' ? 'alfa' : 'warning')" size="xs">
                                            {{ $rev->statusLabel() }}
                                        </x-badge>
                                    </div>
                                    <p class="text-slate-700">
                                        Dari <strong>{{ $rev->old_value ?? '(kosong)' }}</strong> menjadi <strong>{{ $rev->approved_value ?? $rev->proposed_value }}</strong> | {{ $rev->reason }}
                                    </p>
                                    @if($rev->reviewer_notes)
                                        <p class="text-[11px] text-slate-600 bg-[#F3F6FB] rounded-lg px-2.5 py-1.5 border border-slate-200">
                                            <strong>Catatan Wali Kelas:</strong> {{ $rev->reviewer_notes }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-empty-state title="Belum ada pengajuan revisi" description="Semua pengajuan koreksi biodata maupun nilai akan tampil beserta status persetujuannya di sini." />
                    @endif
                </div>
            </div>

            <!-- Tab 3: Karya & PKL -->
            <div x-show="activeTab === 'karya'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
                @if(($pklReport && $pklReport->pkl_summary) || $student->pkl_result_summary || $student->pkl_company_name)
                    @php $pkl = $pklReport?->pkl_summary ?? $student->pkl_result_summary ?? []; @endphp
                    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3">
                        <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Rekam jejak &amp; sertifikat PKL</h2>
                        <div class="p-4 rounded-xl bg-teal-50 border border-teal-700/35 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
                            <div class="space-y-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-lg bg-teal-800 text-white text-xs font-bold">Terintegrasi VokaTrack</span>
                                <p class="text-base font-extrabold font-space text-teal-950">{{ $pkl['company'] ?? $student->pkl_company_name }}</p>
                                <p class="text-teal-900">
                                    Lokasi: <strong>{{ $pkl['location'] ?? '-' }}</strong> &bull; Nilai Akhir: <strong>{{ $pkl['score'] ?? '-' }}</strong> ({{ $pkl['predicate'] ?? 'Terintegrasi' }})
                                </p>
                            </div>
                            @if(!empty($pkl['certificate_url']))
                                <a href="{{ $pkl['certificate_url'] }}" target="_blank" rel="noopener"
                                   class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold shrink-0 text-center transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                    Lihat E-Sertifikat PKL
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if(($p5Assessments ?? collect())->isNotEmpty())
                    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Rapor Projek P5</h2>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $p5Assessments->count() }} penilaian Projek Penguatan Profil Pelajar Pancasila tersedia.</p>
                        </div>
                        <a href="{{ route('student.p5.pdf') }}"
                           class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold shrink-0 transition-colors">
                            Unduh Rapor P5 PDF
                        </a>
                    </div>
                @endif

                <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
                    <div>
                        <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Portofolio karya praktik</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Karya praktik terbaik yang tampil di profil publik (dapat ditandai oleh guru maupun siswa)</p>
                    </div>

                    @if($portfolios->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-xs">
                            @foreach($portfolios as $p)
                                <div class="vl-tile p-4 rounded-2xl bg-[#F3F6FB] border border-slate-300/80 flex flex-col justify-between gap-3">
                                    <div>
                                        <span class="text-xs font-bold text-[#0B2D5C] bg-[#EBF2FA] px-2.5 py-0.5 rounded-lg border border-[#0B2D5C]/25 inline-block">
                                            {{ $p->assignment->module->courseClass->subject->name }}
                                        </span>
                                        <p class="font-extrabold text-sm text-[#0B2D5C] mt-2">{{ $p->portfolio_title ?? $p->assignment->title }}</p>
                                    </div>
                                    <div class="pt-2.5 border-t border-slate-200 flex items-center justify-between gap-2">
                                        <span class="font-extrabold font-space text-sm text-[#0B2D5C] tabular-nums">Skor {{ $p->final_score }}</span>
                                        <form action="{{ route('student.portfolio.toggle', $p) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="min-h-[44px] px-3 py-1.5 rounded-lg bg-white border border-[#647894] text-slate-800 text-xs font-bold hover:bg-[#F3F6FB]">
                                                Sembunyikan
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-empty-state title="Belum ada karya portofolio" description="Tandai karya praktik terbaikmu yang sudah dinilai di bawah ini untuk tampil di portofolio publik." />
                    @endif

                    @php $unpinnedPractices = ($gradedPracticeSubmissions ?? collect())->where('is_portfolio', false); @endphp
                    @if($unpinnedPractices->isNotEmpty())
                        <div class="pt-3 border-t border-slate-200 space-y-2 text-xs">
                            <p class="font-bold text-slate-700">Karya Praktik Dinilai (Tandai ke Portofolio)</p>
                            @foreach($unpinnedPractices as $gp)
                                <div class="flex items-center justify-between gap-2 py-2 border-b border-slate-100 last:border-0">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#0B2D5C] truncate">{{ $gp->assignment->title }}</p>
                                        <p class="text-slate-600">{{ $gp->assignment->module->courseClass->subject->name }} &bull; Nilai {{ $gp->final_score }}</p>
                                    </div>
                                    <form action="{{ route('student.portfolio.toggle', $gp) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#EBF2FA] border border-[#0B2D5C]/25 text-[#0B2D5C] font-extrabold shrink-0 hover:bg-[#D7E6F5]">
                                            + Tampilkan di Portofolio
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tab 4: Riwayat Kelas -->
            <div x-show="activeTab === 'riwayat'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0">
                <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
                    <div>
                        <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Riwayat penempatan kelas</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Catatan historis rombongan belajar per tahun ajaran</p>
                    </div>

                    @if(($enrollments ?? collect())->isNotEmpty())
                        <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 text-xs">
                            @foreach($enrollments as $enr)
                                <div class="py-3.5 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-extrabold text-sm text-[#0B2D5C]">{{ $enr->schoolClass?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-600 mt-0.5">{{ $enr->academicYear?->label ?? '-' }}</p>
                                    </div>
                                    <x-badge :variant="$enr->status === 'lulus' ? 'lime' : 'aktif'" size="xs" :dot="false">
                                        {{ ucwords(str_replace('_', ' ', $enr->status)) }}
                                    </x-badge>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-empty-state title="Belum ada riwayat penempatan kelas" description="Riwayat perpindahan rombel lintas tahun ajaran akan tercatat di sini." />
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-student-mobile-layout>
