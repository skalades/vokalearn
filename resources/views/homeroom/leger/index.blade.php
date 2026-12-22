@php
    $origScoresJs = [];
    $initialScoresJs = [];
    $origDescsJs = [];
    $initialDescsJs = [];
    $origAttJs = [];
    $initialAttJs = [];
    $origDecJs = [];
    $initialDecJs = [];

    $oldGrades = is_array(old('grades')) ? old('grades') : [];
    $oldDescs = is_array(old('descriptions')) ? old('descriptions') : [];
    $oldAtt = is_array(old('attendance')) ? old('attendance') : [];
    $oldDec = is_array(old('decisions')) ? old('decisions') : [];

    foreach ($rows as $row) {
        $sid = $row['student_id'];
        $origScoresJs[$sid] = [];
        $initialScoresJs[$sid] = [];
        $origDescsJs[$sid] = [];
        $initialDescsJs[$sid] = [];

        foreach ($columns as $col) {
            $cid = $col['course_class_id'];
            $cell = $row['cells'][$cid] ?? null;
            $origScoreStr = $cell ? (string) $cell['formatted_score'] : '';
            $origScoresJs[$sid][$cid] = $origScoreStr;
            $initialScoresJs[$sid][$cid] = isset($oldGrades[$sid][$cid])
                ? (string) $oldGrades[$sid][$cid]
                : $origScoreStr;

            $origStrength = $cell ? (string) $cell['strength'] : '';
            $origGuidance = $cell ? (string) $cell['guidance'] : '';
            $origDescsJs[$sid][$cid] = [
                'strength' => $origStrength,
                'guidance' => $origGuidance,
            ];
            $initialDescsJs[$sid][$cid] = [
                'strength' => isset($oldDescs[$sid][$cid]['strength']) ? (string) $oldDescs[$sid][$cid]['strength'] : $origStrength,
                'guidance' => isset($oldDescs[$sid][$cid]['guidance']) ? (string) $oldDescs[$sid][$cid]['guidance'] : $origGuidance,
            ];
        }

        $attBase = [
            'sick_days' => (int) $row['sick_days'],
            'permission_days' => (int) $row['permission_days'],
            'absent_days' => (int) $row['absent_days'],
        ];
        $origAttJs[$sid] = $attBase;
        $initialAttJs[$sid] = [
            'sick_days' => isset($oldAtt[$sid]['sick_days']) ? (int) $oldAtt[$sid]['sick_days'] : $attBase['sick_days'],
            'permission_days' => isset($oldAtt[$sid]['permission_days']) ? (int) $oldAtt[$sid]['permission_days'] : $attBase['permission_days'],
            'absent_days' => isset($oldAtt[$sid]['absent_days']) ? (int) $oldAtt[$sid]['absent_days'] : $attBase['absent_days'],
        ];

        $origDecJs[$sid] = (string) $row['promotion_decision'];
        $initialDecJs[$sid] = isset($oldDec[$sid]) ? (string) $oldDec[$sid] : (string) $row['promotion_decision'];
    }

    $studentsMetaJs = collect($rows)->map(fn ($r) => [
        'student_id' => $r['student_id'],
        'row_number' => $r['row_number'],
        'excel_row' => $r['excel_row'],
        'name' => $r['name'],
        'nis' => $r['nis'],
        'nisn' => $r['nisn'],
    ])->values()->all();

    $workbookConfigJs = [
        'columns' => $columns,
        'students' => $studentsMetaJs,
        'origScores' => $origScoresJs,
        'initialScores' => $initialScoresJs,
        'origDescs' => $origDescsJs,
        'initialDescs' => $initialDescsJs,
        'origAtt' => $origAttJs,
        'initialAtt' => $initialAttJs,
        'origDec' => $origDecJs,
        'initialDec' => $initialDecJs,
        'initialReason' => old('reason', 'Penyesuaian buku leger wali kelas'),
    ];
@endphp

<x-app-layout title="Buku Leger Nilai Kelas (Spreadsheet) | Wali Kelas">
    <x-page-header
        title="Buku Leger Nilai Kelas"
        :subtitle="$selectedClass
            ? 'Rombel Perwalian: ' . $selectedClass->name . ($selectedClass->major ? ' (' . $selectedClass->major->name . ')' : '') . ' | ' . $students->count() . ' siswa'
            : 'Pilih rombel perwalian untuk membuka buku leger nilai'"
    >
        @if(($homeroomClasses ?? collect())->count() > 1)
            <form method="GET" action="{{ route('homeroom.leger.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="header-select-class" class="sr-only">Pilih Rombel Perwalian</label>
                <select id="header-select-class"
                        name="class_id"
                        onchange="this.form.submit()"
                        class="min-h-[44px] rounded-xl border border-white/25 bg-white/10 text-white px-3.5 py-2 text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-[#FBBF24]">
                    @foreach($homeroomClasses as $hc)
                        <option value="{{ $hc->id }}" class="text-slate-900" @selected($selectedClass?->id === $hc->id)>
                            {{ $hc->name }} (Kelas {{ $hc->roman_grade }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

        @if($selectedClass)
            <a href="{{ route('homeroom.leger.export', ['class_id' => $selectedClass->id]) }}"
               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold shadow-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                <span>Ekspor Buku Leger (.xlsx)</span>
            </a>
        @endif

        <a href="{{ route('homeroom.rapor.index', array_filter(['class_id' => $selectedClass?->id])) }}"
           class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-[#FBBF24]">
            Rapor Digital &amp; P5
        </a>
    </x-page-header>

    {{-- Ringkasan Galat Validasi Terfokus (R-27 Error State) --}}
    @if($errors->any())
        <div role="alert" class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-600 text-xs text-rose-900 space-y-1">
            <p class="font-extrabold">Penyimpanan buku leger belum berhasil. Periksa detail berikut:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(! $selectedClass)
        <x-card title="Buku Leger Belum Tersedia">
            <x-empty-state
                title="Akun ini belum ditugaskan sebagai wali kelas"
                description="Hubungi Admin Sekolah untuk menetapkan rombel perwalian pada menu Master Akademik agar buku leger nilai dapat dibuka."
            />
        </x-card>
    @else
        {{-- Navigasi Sheet Tingkatan Kelas (Kelas X, XI, XII, XIII, Rekap Lintas Tingkat) --}}
        @include('homeroom.leger.partials._sheet-tabs')

        @if($activeSheet === 'rekap')
            @include('homeroom.leger.partials._rekap-cross-grade')
        @elseif(empty($columns))
            <x-card :title="'Sheet Kelas ' . (collect($sheetTabs)->firstWhere('key', $activeSheet)['roman'] ?? $activeSheet)">
                <div class="py-6 text-center space-y-3 text-xs">
                    <p class="text-sm font-extrabold text-[#0B2D5C]">
                        @if((int) $activeSheet > (int) $selectedClass->grade_level)
                            Siswa rombel {{ $selectedClass->name }} saat ini masih berada di Kelas {{ $selectedClass->roman_grade }} dan belum menempuh Kelas {{ collect($sheetTabs)->firstWhere('key', $activeSheet)['roman'] ?? $activeSheet }}.
                        @else
                            Belum ada kolom mata pelajaran atau nilai tercatat pada sheet Kelas {{ collect($sheetTabs)->firstWhere('key', $activeSheet)['roman'] ?? $activeSheet }}{{ $selectedYear ? ' (' . $selectedYear->label . ')' : '' }}.
                        @endif
                    </p>
                    <p class="text-slate-600 max-w-xl mx-auto">
                        @if($selectedYear && ($availableCurriculumSubjects ?? collect())->isNotEmpty())
                            Gunakan pemilih <strong>+ Pilih Mapel Kurikulum</strong> di atas untuk menambahkan kolom mata pelajaran tingkat ini dan mulai mengisi nilai secara langsung.
                        @elseif($alternateClassForGrade)
                            Anda juga mengampu rombel aktif pada tingkat ini ({{ $alternateClassForGrade->name }}). Anda dapat berpindah ke rombel tersebut atau kembali ke sheet Kelas {{ $selectedClass->roman_grade }}.
                        @else
                            Pilih sheet tingkat kelas aktif (Kelas {{ $selectedClass->roman_grade }}) atau impor lembar nilai guru mapel dari halaman Rapor Digital.
                        @endif
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                        @if((int) $activeSheet !== (int) $selectedClass->grade_level)
                            <a href="{{ route('homeroom.leger.index', ['class_id' => $selectedClass->id, 'sheet' => (string) $selectedClass->grade_level]) }}"
                               class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-extrabold">
                                Buka Sheet Kelas {{ $selectedClass->roman_grade }} (Aktif)
                            </a>
                        @endif
                        @if($alternateClassForGrade)
                            <a href="{{ route('homeroom.leger.index', ['class_id' => $alternateClassForGrade->id, 'sheet' => (string) $alternateClassForGrade->grade_level]) }}"
                               class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-white border border-[#647894] text-[#0B2D5C] font-extrabold hover:bg-[#EBF2FA]">
                                Pindah ke Rombel {{ $alternateClassForGrade->name }}
                            </a>
                        @endif
                    </div>
                </div>
            </x-card>
        @elseif($students->isEmpty())
            <x-card title="Daftar Peserta Didik Kosong">
                <x-empty-state
                    title="Belum ada siswa aktif pada rombel {{ $selectedClass->name }}"
                    description="Tambahkan siswa ke rombel ini melalui menu Pengguna & Dapodik agar baris leger dapat diisi."
                />
            </x-card>
        @else
            <div x-data="homeroomLegerWorkbook(@js($workbookConfigJs))"
                 @keydown.escape.window="if (descModal.open) closeDescModal()"
                 class="min-w-0">
                @include('homeroom.leger.partials._formula-toolbar')
                @include('homeroom.leger.partials._spreadsheet-table')

                {{-- Modal Edit Deskripsi Capaian Kompetensi per Sel --}}
                <div id="leger-desc-dialog"
                     data-alpine-dialog="true"
                     x-show="descModal.open"
                     x-cloak
                     role="dialog"
                     aria-modal="true"
                     aria-labelledby="leger-desc-modal-title"
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#071E3D]/70">
                    <div @click.outside="closeDescModal()"
                         class="w-full max-w-lg rounded-2xl bg-white border border-[#0B2D5C]/20 shadow-md overflow-hidden text-xs">
                        <div class="px-5 py-3.5 bg-[#0B2D5C] text-white flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 id="leger-desc-modal-title" class="text-sm font-extrabold font-space text-[#FBBF24] truncate">
                                    Deskripsi Capaian Kompetensi (<span x-text="descModal.coord"></span>)
                                </h2>
                                <p class="text-[11px] text-[#DAE7F7] truncate mt-0.5">
                                    <span x-text="descModal.studentName"></span> &bull; <span x-text="descModal.subjectName"></span>
                                </p>
                            </div>
                            <button type="button"
                                    aria-label="Tutup dialog capaian"
                                    @click="closeDescModal()"
                                    class="min-w-[44px] min-h-[44px] -mr-2 rounded-xl inline-flex items-center justify-center text-[#DAE7F7] hover:text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-[#FBBF24]">
                                <svg width="18" height="18" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="p-5 space-y-4">
                            <div>
                                <label for="leger-desc-strength" class="block font-extrabold text-[#0B2D5C] mb-1">
                                    Capaian Kompetensi Tertinggi (Penguasaan)
                                </label>
                                <textarea id="leger-desc-strength"
                                          rows="3"
                                          maxlength="600"
                                          x-model="descModal.strength"
                                          placeholder="Contoh: Menunjukkan penguasaan yang baik dalam menerapkan konsep..."
                                          class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"></textarea>
                            </div>

                            <div>
                                <label for="leger-desc-guidance" class="block font-extrabold text-[#0B2D5C] mb-1">
                                    Capaian yang Perlu Bimbingan / Peningkatan
                                </label>
                                <textarea id="leger-desc-guidance"
                                          rows="3"
                                          maxlength="600"
                                          x-model="descModal.guidance"
                                          placeholder="Contoh: Perlu bimbingan lebih lanjut dalam praktik..."
                                          class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"></textarea>
                            </div>

                            <p class="text-[11px] text-slate-600">
                                Klik <strong>Terapkan ke Sel</strong> lalu tekan <strong>Simpan Perubahan Leger</strong> pada bilah bawah agar tersimpan ke rapor PDF.
                            </p>
                        </div>

                        <div class="px-5 py-3.5 bg-[#F3F6FB] border-t border-slate-200 flex items-center justify-end gap-2">
                            <button type="button"
                                    @click="closeDescModal()"
                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-white border border-[#647894] text-slate-700 font-bold hover:bg-slate-50">
                                Batal
                            </button>
                            <button type="button"
                                    @click="saveDescModal()"
                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold">
                                Terapkan ke Sel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
</x-app-layout>
