@php
    $biodataGroups = $biodataGroups ?? \App\Services\StudentRevisionService::BIODATA_GROUPS;
    $biodataFields = $biodataFields ?? \App\Services\StudentRevisionService::BIODATA_FIELDS;
    $origBio = $biodataCurrentValues ?? [];
    $oldBio = is_array(old('biodata')) ? old('biodata') : [];
    $initialBioValues = array_replace($origBio, $oldBio);
    $pendingBio = $pendingBiodataMap ?? [];
    $pendingGrades = $pendingGradeMap ?? [];

    $oldGradeInputs = is_array(old('grades')) ? old('grades') : [];
    $initialSub = request('sub');
    if (! in_array($initialSub, ['biodata', 'nilai', 'riwayat'], true)) {
        $initialSub = ($errors->has('grades') || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'grades.')))
            ? 'nilai'
            : 'biodata';
    }

    $fieldMetaJs = collect($biodataFields)->mapWithKeys(fn ($meta, $key) => [
        $key => [
            'label' => $meta['label'],
            'group' => $meta['group'] ?? 'pribadi',
        ],
    ])->all();

    $semesterSheets = ($historySemesters ?? collect())->reverse()->values()->map(function ($sem) {
        return [
            'key' => 'sem-' . $sem['academic_year_id'],
            'semester_label' => $sem['semester_label'],
            'class_name' => $sem['class_name'],
            'period_label' => $sem['period_label'],
            'average_score' => $sem['average_score'],
            'grades' => collect($sem['grades'] ?? [])->values(),
        ];
    })->filter(fn ($s) => $s['grades']->isNotEmpty())->values();

    // Fallback if editableGrades exist outside historySemesters
    if ($semesterSheets->isEmpty() && ($editableGrades ?? collect())->isNotEmpty()) {
        $semesterSheets = collect([[
            'key' => 'sem-all',
            'semester_label' => 'Daftar Nilai Terkunci',
            'class_name' => $student->currentClass?->name ?? '-',
            'period_label' => $activeYear?->label ?? '-',
            'average_score' => null,
            'grades' => $editableGrades->values(),
        ]]);
    }

    $gradeOriginalMap = ($editableGrades ?? collect())->mapWithKeys(fn ($g) => [
        (string) $g->id => $g->numeric_score !== null ? number_format((float) $g->numeric_score, 2, '.', '') : '',
    ])->all();

    $gradeLabelMap = ($editableGrades ?? collect())->mapWithKeys(fn ($g) => [
        (string) $g->id => ($g->courseClass?->subject?->name ?? 'Mapel') . ' (' . ($g->courseClass?->schoolClass?->name ?? '-') . ')',
    ])->all();
@endphp

<div
    x-data="{
        subView: @js($initialSub),
        bioFilter: 'all',
        bioOriginals: @js($origBio),
        bioValues: @js($initialBioValues),
        bioMeta: @js($fieldMetaJs),
        pendingBio: @js($pendingBio),

        selectedSem: 'all',
        subjectQuery: '',
        gradeOriginals: @js($gradeOriginalMap),
        gradeLabels: @js($gradeLabelMap),
        gradeInputs: @js($oldGradeInputs),
        pendingGrades: @js($pendingGrades),

        isBioChanged(key) {
            const cur = String(this.bioValues[key] ?? '').trim();
            const orig = String(this.bioOriginals[key] ?? '').trim();
            return cur !== '' && cur !== orig;
        },
        isBioEmpty(key) {
            return String(this.bioOriginals[key] ?? '').trim() === '';
        },
        shouldShowBioField(key) {
            if (this.bioFilter === 'empty') return this.isBioEmpty(key) || this.isBioChanged(key);
            if (this.bioFilter === 'changed') return this.isBioChanged(key);
            return true;
        },
        shouldShowBioGroup(keys) {
            return keys.some((k) => this.shouldShowBioField(k));
        },
        resetBioField(key) {
            this.bioValues[key] = this.bioOriginals[key] ?? '';
        },
        resetAllBio() {
            Object.keys(this.bioOriginals).forEach((k) => {
                this.bioValues[k] = this.bioOriginals[k] ?? '';
            });
            if (this.bioFilter === 'changed') {
                this.bioFilter = 'all';
            }
        },
        get changedBioKeys() {
            return Object.keys(this.bioMeta).filter((k) => this.isBioChanged(k));
        },
        get emptyBioCount() {
            return Object.keys(this.bioMeta).filter((k) => this.isBioEmpty(k)).length;
        },

        isGradeChanged(id) {
            const raw = String(this.gradeInputs[id] ?? '').trim().replace(',', '.');
            if (raw === '' || isNaN(Number(raw))) return false;
            const orig = String(this.gradeOriginals[id] ?? '').trim();
            if (orig === '') return true;
            return Math.abs(Number(raw) - Number(orig)) >= 0.001;
        },
        clearGradeInput(id) {
            this.gradeInputs[id] = '';
        },
        resetAllGrades() {
            this.gradeInputs = {};
        },
        matchesSubject(name) {
            const q = this.subjectQuery.trim().toLowerCase();
            if (q === '') return true;
            return String(name ?? '').toLowerCase().includes(q);
        },
        get changedGradeIds() {
            return Object.keys(this.gradeInputs).filter((id) => this.isGradeChanged(id));
        }
    }"
    @open-revisi-sub.window="subView = $event.detail"
    class="space-y-4"
>
    {{-- Sub-View Switcher (Full-width comfortable workspace instead of cramped narrow dropdown cards) --}}
    <div class="bg-white rounded-2xl border border-slate-300/80 p-2 shadow-xs flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih jenis data yang ingin diperiksa">
        <button type="button"
                role="tab"
                :aria-selected="subView === 'biodata'"
                @click="subView = 'biodata'"
                class="flex-1 sm:flex-initial min-h-[44px] px-4 py-2 rounded-xl text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                :class="subView === 'biodata' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-2xs' : 'bg-[#F3F6FB] text-[#0B2D5C] hover:bg-[#EBF2FA]'">
            <span>Periksa &amp; Edit Biodata</span>
            <span class="px-2 py-0.5 rounded-md text-[11px] tabular-nums"
                  :class="subView === 'biodata' ? 'bg-white/15 text-white' : 'bg-white text-[#0B2D5C]'"
                  x-text="changedBioKeys.length > 0 ? changedBioKeys.length + ' diubah' : '{{ count($biodataFields) }} kolom'"></span>
        </button>

        <button type="button"
                role="tab"
                :aria-selected="subView === 'nilai'"
                @click="subView = 'nilai'"
                class="flex-1 sm:flex-initial min-h-[44px] px-4 py-2 rounded-xl text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                :class="subView === 'nilai' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-2xs' : 'bg-[#F3F6FB] text-[#0B2D5C] hover:bg-[#EBF2FA]'">
            <span>Periksa &amp; Koreksi Nilai</span>
            <span class="px-2 py-0.5 rounded-md text-[11px] tabular-nums"
                  :class="subView === 'nilai' ? 'bg-white/15 text-white' : 'bg-white text-[#0B2D5C]'"
                  x-text="changedGradeIds.length > 0 ? changedGradeIds.length + ' dikoreksi' : '{{ ($editableGrades ?? collect())->count() }} mapel'"></span>
        </button>

        <button type="button"
                role="tab"
                :aria-selected="subView === 'riwayat'"
                @click="subView = 'riwayat'"
                class="flex-1 sm:flex-initial min-h-[44px] px-4 py-2 rounded-xl text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                :class="subView === 'riwayat' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-2xs' : 'bg-[#F3F6FB] text-[#0B2D5C] hover:bg-[#EBF2FA]'">
            <span>Status Pengajuan</span>
            <span class="px-2 py-0.5 rounded-md text-[11px] tabular-nums"
                  :class="subView === 'riwayat' ? 'bg-white/15 text-white' : 'bg-white text-[#0B2D5C]'">
                {{ ($revisions ?? collect())->count() }}
            </span>
        </button>
    </div>

    {{-- ===================================================================== --}}
    {{-- PANEL 1: LEMBAR PERIKSA & EDIT BIODATA SEKALIGUS (TANPA DROPDOWN)     --}}
    {{-- ===================================================================== --}}
    <form
        x-show="subView === 'biodata'"
        action="{{ route('student.revisions.biodata') }}"
        method="POST"
        enctype="multipart/form-data"
        class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-6 shadow-xs space-y-5 text-xs"
    >
        @csrf

        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3 pb-4 border-b border-slate-200">
            <div class="space-y-1">
                <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Ajukan perbaikan biodata</h2>
                <p class="text-xs text-slate-600">
                    Seluruh biodata rapor Anda ditampilkan langsung di bawah ini. Ubah saja kolom yang keliru atau masih kosong sekaligus, lalu kirim dalam satu kali pengajuan ke Wali Kelas.
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-1.5 text-xs">
                    <span class="px-2.5 py-1 rounded-lg bg-[#F3F6FB] border border-slate-300 text-[#0B2D5C] font-bold">
                        NIS: <span class="font-mono">{{ $student->nis ?? '-' }}</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-[#F3F6FB] border border-slate-300 text-[#0B2D5C] font-bold">
                        NISN: <span class="font-mono">{{ $student->nisn ?? '-' }}</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-[#F3F6FB] border border-slate-300 text-[#0B2D5C] font-bold">
                        Kelas Aktif: {{ $student->currentClass?->name ?? 'Alumni' }}
                    </span>
                </div>
            </div>

            {{-- Quick Filter Pills --}}
            <div class="flex flex-wrap items-center gap-1.5 shrink-0" role="group" aria-label="Saring tampilan kolom biodata">
                <button type="button"
                        @click="bioFilter = 'all'"
                        class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                        :class="bioFilter === 'all' ? 'bg-[#0B2D5C] text-white border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:bg-[#F3F6FB]'">
                    Semua ({{ count($biodataFields) }})
                </button>
                <button type="button"
                        @click="bioFilter = 'empty'"
                        class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                        :class="bioFilter === 'empty' ? 'bg-[#0B2D5C] text-white border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:bg-[#F3F6FB]'">
                    Belum Diisi (<span x-text="emptyBioCount"></span>)
                </button>
                <button type="button"
                        @click="bioFilter = 'changed'"
                        class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                        :class="bioFilter === 'changed' ? 'bg-[#0B2D5C] text-white border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:bg-[#F3F6FB]'">
                    Diubah (<span x-text="changedBioKeys.length"></span>)
                </button>
            </div>
        </div>

        {{-- Filtered Empty State --}}
        <div x-show="bioFilter === 'changed' && changedBioKeys.length === 0" x-cloak class="p-5 rounded-xl bg-[#F3F6FB] border border-slate-300 text-center space-y-2">
            <p class="font-bold text-[#0B2D5C] text-sm">Belum ada kolom yang diubah</p>
            <p class="text-xs text-slate-600">Tampilkan semua kolom lalu ketik langsung perbaikan pada data yang keliru.</p>
            <button type="button" @click="bioFilter = 'all'" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold cursor-pointer">
                Tampilkan Semua Kolom Biodata
            </button>
        </div>

        <div x-show="bioFilter === 'empty' && emptyBioCount === 0 && changedBioKeys.length === 0" x-cloak class="p-5 rounded-xl bg-emerald-50 border border-emerald-700 text-center space-y-2">
            <p class="font-bold text-emerald-950 text-sm">Seluruh kolom biodata sudah terisi</p>
            <p class="text-xs text-emerald-900">Gunakan tampilan Semua jika Anda ingin memeriksa ejaan atau memperbaiki isi data yang sudah ada.</p>
            <button type="button" @click="bioFilter = 'all'" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold cursor-pointer">
                Tampilkan Semua Kolom Biodata
            </button>
        </div>

        {{-- Grouped Inline Biodata Grid --}}
        @foreach($biodataGroups as $groupKey => $groupInfo)
            @php
                $groupFields = collect($biodataFields)->filter(fn ($m) => ($m['group'] ?? 'pribadi') === $groupKey);
                $groupFieldKeys = $groupFields->keys()->values()->all();
            @endphp

            <section x-show="shouldShowBioGroup(@js($groupFieldKeys))" class="space-y-3 pt-2 first:pt-0">
                <div class="flex items-baseline justify-between gap-2 border-b border-slate-200/90 pb-2">
                    <div>
                        <h3 class="text-sm font-extrabold font-space text-[#0B2D5C]">{{ $groupInfo['title'] }}</h3>
                        <p class="text-xs text-slate-600">{{ $groupInfo['subtitle'] }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach($groupFields as $fieldKey => $meta)
                        @php
                            $inputId = 'bio-inline-' . $fieldKey;
                            $isWide = ! empty($meta['wide']);
                            $fieldType = $meta['type'] ?? 'string';
                            $pendingVal = $pendingBio[$fieldKey] ?? null;
                        @endphp

                        <div x-show="shouldShowBioField(@js($fieldKey))"
                             class="{{ $isWide ? 'sm:col-span-2 lg:col-span-3' : '' }} rounded-xl p-3 border transition-colors"
                             :class="isBioChanged(@js($fieldKey))
                                ? 'bg-[#FEFCE8] border-amber-700 ring-1 ring-amber-700/20'
                                : ({{ $pendingVal !== null ? 'true' : 'false' }} ? 'bg-sky-50/70 border-sky-700' : (isBioEmpty(@js($fieldKey)) ? 'bg-[#F3F6FB]/80 border-dashed border-[#647894]' : 'bg-white border-slate-300'))">

                            <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1.5">
                                <label for="{{ $inputId }}" class="font-bold text-[#0B2D5C] text-xs">
                                    {{ $meta['label'] }}
                                </label>

                                <div class="flex items-center gap-1.5">
                                    <span x-show="isBioEmpty(@js($fieldKey)) && !isBioChanged(@js($fieldKey))"
                                          class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-700 text-[11px] font-semibold">
                                        Kosong
                                    </span>

                                    @if($pendingVal !== null)
                                        <span x-show="!isBioChanged(@js($fieldKey))"
                                              class="px-2 py-0.5 rounded-md bg-sky-100 border border-sky-700/40 text-sky-950 text-[11px] font-bold">
                                            Menunggu: {{ \Illuminate\Support\Str::limit($pendingVal, 22) }}
                                        </span>
                                    @endif

                                    <span x-show="isBioChanged(@js($fieldKey))" x-cloak
                                          class="px-2 py-0.5 rounded-md bg-[#0B2D5C] text-[#FBBF24] text-[11px] font-extrabold">
                                        Diubah
                                    </span>

                                    <button type="button"
                                            x-show="isBioChanged(@js($fieldKey))"
                                            x-cloak
                                            @click="resetBioField(@js($fieldKey))"
                                            class="min-h-[44px] -my-2 px-2.5 inline-flex items-center rounded-lg bg-white border border-[#647894] text-slate-700 hover:text-rose-700 hover:border-rose-600 text-[11px] font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                        Batal
                                    </button>
                                </div>
                            </div>

                            @if($fieldType === 'gender')
                                <select id="{{ $inputId }}"
                                        name="biodata[{{ $fieldKey }}]"
                                        x-model="bioValues[@js($fieldKey)]"
                                        class="cursor-pointer w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            @elseif($fieldType === 'date')
                                <input id="{{ $inputId }}"
                                       type="date"
                                       name="biodata[{{ $fieldKey }}]"
                                       x-model="bioValues[@js($fieldKey)]"
                                       class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                            @elseif($fieldType === 'integer')
                                <input id="{{ $inputId }}"
                                       type="number"
                                       min="1"
                                       max="30"
                                       step="1"
                                       name="biodata[{{ $fieldKey }}]"
                                       x-model="bioValues[@js($fieldKey)]"
                                       placeholder="{{ $meta['placeholder'] ?? '' }}"
                                       class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                            @elseif($fieldType === 'text')
                                <textarea id="{{ $inputId }}"
                                          rows="2"
                                          name="biodata[{{ $fieldKey }}]"
                                          x-model="bioValues[@js($fieldKey)]"
                                          placeholder="{{ $meta['placeholder'] ?? '' }}"
                                          class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]"></textarea>
                            @else
                                <input id="{{ $inputId }}"
                                       type="text"
                                       name="biodata[{{ $fieldKey }}]"
                                       x-model="bioValues[@js($fieldKey)]"
                                       placeholder="{{ $meta['placeholder'] ?? '' }}"
                                       class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                            @endif

                            <p x-show="isBioChanged(@js($fieldKey))" x-cloak class="mt-1.5 text-[11px] text-slate-700">
                                Tercatat sebelumnya: <strong class="font-semibold text-slate-900" x-text="bioOriginals[@js($fieldKey)] || '(kosong)'"></strong>
                            </p>

                            @error("biodata.{$fieldKey}")
                                <p class="mt-1.5 text-xs font-bold text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- Batch Submission Footer --}}
        <div class="rounded-2xl bg-[#F3F6FB] border border-[#647894]/60 p-4 space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="space-y-1">
                    <p class="font-extrabold text-[#0B2D5C] text-sm">
                        <span x-show="changedBioKeys.length === 0">Ubah kolom yang ingin diperbaiki di atas terlebih dahulu</span>
                        <span x-show="changedBioKeys.length > 0" x-cloak>
                            Siap mengirim <span class="underline" x-text="changedBioKeys.length"></span> perubahan biodata sekaligus
                        </span>
                    </p>
                    <div x-show="changedBioKeys.length > 0" x-cloak class="flex flex-wrap gap-1.5 pt-0.5">
                        <template x-for="k in changedBioKeys" :key="k">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-white border border-[#0B2D5C]/30 text-[#0B2D5C] text-[11px] font-bold">
                                <span x-text="bioMeta[k]?.label || k"></span>
                            </span>
                        </template>
                    </div>
                </div>

                <button type="button"
                        x-show="changedBioKeys.length > 0"
                        x-cloak
                        @click="resetAllBio()"
                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white border border-[#647894] text-slate-800 hover:bg-rose-50 hover:text-rose-800 hover:border-rose-600 text-xs font-bold cursor-pointer">
                    Kembalikan Semua ke Awal
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                <div>
                    <label for="rev-bio-batch-reason" class="block font-bold text-[#0B2D5C] mb-1">
                        Alasan / Dasar Perbaikan (cukup tulis satu kali)
                    </label>
                    <input id="rev-bio-batch-reason"
                           type="text"
                           name="reason"
                           value="{{ old('reason') }}"
                           required
                           placeholder="Contoh: Penyesuaian data sesuai Kartu Keluarga & Akta Kelahiran"
                           class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                </div>

                <div>
                    <x-file-picker
                        id="rev-bio-batch-file"
                        name="attachment"
                        label="Lampiran KK / Akta / Ijazah (Opsional, JPG/PNG/PDF maks 2 MB)"
                        accept=".jpg,.jpeg,.png,.pdf"
                        buttonText="Pilih Bukti"
                        buttonVariant="secondary"
                    />
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <p class="text-xs text-slate-600">
                    Data resmi rapor akan otomatis terbarui setelah disetujui oleh Wali Kelas aktif Anda.
                </p>
                <button type="submit"
                        :disabled="changedBioKeys.length === 0"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                        :class="changedBioKeys.length > 0
                            ? 'bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] cursor-pointer shadow-xs'
                            : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                    <span x-text="changedBioKeys.length > 0 ? 'Kirim ' + changedBioKeys.length + ' Perubahan Biodata' : 'Belum Ada Kolom Diubah'"></span>
                </button>
            </div>
        </div>
    </form>

    {{-- ===================================================================== --}}
    {{-- PANEL 2: LEMBAR PERIKSA & KOREKSI NILAI LINTAS SEMESTER SEKALIGUS     --}}
    {{-- ===================================================================== --}}
    <form
        x-show="subView === 'nilai'"
        x-cloak
        action="{{ route('student.revisions.grade') }}"
        method="POST"
        enctype="multipart/form-data"
        class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-6 shadow-xs space-y-5 text-xs"
    >
        @csrf

        <div class="space-y-3 pb-4 border-b border-slate-200">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Ajukan perbaikan nilai (termasuk semester lalu)</h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    Periksa daftar nilai seluruh mata pelajaran per semester di bawah ini. Biarkan kosong jika sudah sesuai, atau ketik langsung angka yang benar pada mata pelajaran yang keliru untuk dikirim sekaligus.
                </p>
            </div>

            @if($semesterSheets->isNotEmpty())
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Pilih semester nilai">
                        <button type="button"
                                @click="selectedSem = 'all'"
                                class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                :class="selectedSem === 'all' ? 'bg-[#0B2D5C] text-white border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:bg-[#F3F6FB]'">
                            Semua Semester ({{ $semesterSheets->count() }})
                        </button>
                        @foreach($semesterSheets as $sheet)
                            <button type="button"
                                    @click="selectedSem = @js($sheet['key'])"
                                    class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                    :class="selectedSem === @js($sheet['key']) ? 'bg-[#0B2D5C] text-white border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:bg-[#F3F6FB]'">
                                {{ $sheet['semester_label'] }} ({{ $sheet['class_name'] }})
                            </button>
                        @endforeach
                    </div>

                    <div class="w-full sm:w-64">
                        <label for="grade-sheet-search" class="sr-only">Cari mata pelajaran</label>
                        <input id="grade-sheet-search"
                               type="search"
                               x-model="subjectQuery"
                               placeholder="Cari mata pelajaran..."
                               class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-[#F3F6FB] focus:bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                    </div>
                </div>
            @endif
        </div>

        @if($semesterSheets->isNotEmpty())
            <div class="space-y-4">
                @foreach($semesterSheets as $sheet)
                    @php
                        $subjectNamesJs = $sheet['grades']->map(fn ($g) => $g->courseClass?->subject?->name ?? '')->values()->all();
                    @endphp
                    <section
                        x-show="(selectedSem === 'all' || selectedSem === @js($sheet['key'])) && @js($subjectNamesJs).some((n) => matchesSubject(n))"
                        class="rounded-2xl border border-slate-300 overflow-hidden"
                    >
                        <div class="px-4 py-3 bg-[#F3F6FB] border-b border-slate-300 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-extrabold font-space text-[#0B2D5C]">
                                    {{ $sheet['semester_label'] }} ({{ $sheet['class_name'] }})
                                </h3>
                                <p class="text-xs text-slate-600">{{ $sheet['period_label'] }} &bull; {{ $sheet['grades']->count() }} mata pelajaran</p>
                            </div>
                            @if($sheet['average_score'] !== null)
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[#0B2D5C] font-extrabold font-space tabular-nums">
                                    Rata-rata {{ number_format($sheet['average_score'], 2) }}
                                </span>
                            @endif
                        </div>

                        <div class="divide-y divide-slate-200 bg-white">
                            @foreach($sheet['grades'] as $eg)
                                @php
                                    $gid = (string) $eg->id;
                                    $subjName = $eg->courseClass?->subject?->name ?? '-';
                                    $pendingScore = $pendingGrades[$eg->id] ?? $pendingGrades[$gid] ?? null;
                                    $gradeInputId = 'grade-inline-' . $gid;
                                @endphp
                                <div
                                    x-show="matchesSubject(@js($subjName))"
                                    class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors"
                                    :class="isGradeChanged(@js($gid)) ? 'bg-[#FEFCE8]' : ({{ $pendingScore !== null ? 'true' : 'false' }} ? 'bg-sky-50/60' : 'hover:bg-[#F3F6FB]/50')"
                                >
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <label for="{{ $gradeInputId }}" class="font-extrabold text-sm text-[#0B2D5C] cursor-pointer">
                                                {{ $subjName }}
                                            </label>
                                            @if($pendingScore !== null)
                                                <span x-show="!isGradeChanged(@js($gid))"
                                                      class="px-2 py-0.5 rounded-md bg-sky-100 border border-sky-700/40 text-sky-950 text-[11px] font-bold">
                                                    Menunggu review: {{ $pendingScore }}
                                                </span>
                                            @endif
                                            <span x-show="isGradeChanged(@js($gid))" x-cloak
                                                  class="px-2 py-0.5 rounded-md bg-[#0B2D5C] text-[#FBBF24] text-[11px] font-extrabold">
                                                Dikoreksi ke <span x-text="gradeInputs[@js($gid)]"></span>
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 capitalize">
                                            {{ $eg->courseClass?->subject?->category ?? 'Mapel' }} &bull; KKTP {{ $eg->courseClass?->subject?->kktp ?? 75 }}
                                        </p>
                                        @error("grades.{$gid}")
                                            <p class="text-xs font-bold text-rose-700 pt-0.5">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                        <div class="text-left sm:text-right">
                                            <span class="block text-[11px] font-semibold text-slate-600">Tercatat</span>
                                            <strong class="text-base font-black font-space text-[#0B2D5C] tabular-nums">
                                                {{ $eg->numeric_score !== null ? number_format($eg->numeric_score, 2) : '-' }}
                                            </strong>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <input id="{{ $gradeInputId }}"
                                                   type="number"
                                                   step="0.01"
                                                   min="0"
                                                   max="100"
                                                   name="grades[{{ $gid }}]"
                                                   x-model="gradeInputs[@js($gid)]"
                                                   placeholder="Sudah sesuai"
                                                   aria-label="Nilai seharusnya untuk {{ $subjName }} ({{ $sheet['semester_label'] }})"
                                                   class="w-36 sm:w-32 min-h-[44px] rounded-xl border px-3 py-2 text-base sm:text-xs font-bold tabular-nums text-slate-900 placeholder:font-normal placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]"
                                                   :class="isGradeChanged(@js($gid)) ? 'border-amber-700 bg-white ring-1 ring-amber-700/25' : 'border-[#647894] bg-white'">

                                            <button type="button"
                                                    x-show="String(gradeInputs[@js($gid)] ?? '').trim() !== ''"
                                                    x-cloak
                                                    @click="clearGradeInput(@js($gid))"
                                                    aria-label="Hapus koreksi {{ $subjName }}"
                                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl bg-white border border-[#647894] text-slate-700 hover:text-rose-700 hover:border-rose-600 cursor-pointer">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 6L6 18M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                {{-- Filtered Search Empty State --}}
                @php
                    $allSubjectNamesJs = $semesterSheets->flatMap(fn ($s) => $s['grades']->map(fn ($g) => $g->courseClass?->subject?->name ?? ''))->unique()->values()->all();
                @endphp
                <div x-show="subjectQuery.trim() !== '' && !@js($allSubjectNamesJs).some((n) => matchesSubject(n))"
                     x-cloak
                     class="p-5 rounded-xl bg-[#F3F6FB] border border-slate-300 text-center space-y-2">
                    <p class="font-bold text-[#0B2D5C] text-sm">Mata pelajaran tidak ditemukan</p>
                    <p class="text-xs text-slate-600">Tidak ada mata pelajaran yang cocok dengan kata kunci pencarian Anda.</p>
                    <button type="button" @click="subjectQuery = ''; selectedSem = 'all'" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold cursor-pointer">
                        Reset Pencarian Mapel
                    </button>
                </div>
            </div>

            {{-- Grade Batch Submission Footer --}}
            <div class="rounded-2xl bg-[#F3F6FB] border border-[#647894]/60 p-4 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="space-y-1">
                        <p class="font-extrabold text-[#0B2D5C] text-sm">
                            <span x-show="changedGradeIds.length === 0">Isi kolom angka di samping nilai yang keliru untuk mulai mengajukan</span>
                            <span x-show="changedGradeIds.length > 0" x-cloak>
                                Siap mengirim koreksi <span class="underline" x-text="changedGradeIds.length"></span> mata pelajaran sekaligus
                            </span>
                        </p>
                        <div x-show="changedGradeIds.length > 0" x-cloak class="flex flex-wrap gap-1.5 pt-0.5">
                            <template x-for="gid in changedGradeIds" :key="gid">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-white border border-[#0B2D5C]/30 text-[#0B2D5C] text-[11px] font-bold">
                                    <span x-text="gradeLabels[gid] || ('Mapel #' + gid)"></span>:
                                    <span class="font-mono" x-text="gradeOriginals[gid] + ' -> ' + gradeInputs[gid]"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <button type="button"
                            x-show="changedGradeIds.length > 0"
                            x-cloak
                            @click="resetAllGrades()"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white border border-[#647894] text-slate-800 hover:bg-rose-50 hover:text-rose-800 hover:border-rose-600 text-xs font-bold cursor-pointer">
                        Kosongkan Semua Input Koreksi
                    </button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                    <div>
                        <label for="rev-grade-batch-reason" class="block font-bold text-[#0B2D5C] mb-1">
                            Alasan Koreksi Nilai
                        </label>
                        <input id="rev-grade-batch-reason"
                               type="text"
                               name="reason"
                               value="{{ old('reason') }}"
                               required
                               placeholder="Contoh: Menyesuaikan angka pada rapor cetak / lembar nilai guru mapel"
                               class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                    </div>

                    <div>
                        <x-file-picker
                            id="rev-grade-batch-file"
                            name="attachment"
                            label="Foto Rapor / Bukti Nilai (Opsional, JPG/PNG/PDF maks 2 MB)"
                            accept=".jpg,.jpeg,.png,.pdf"
                            buttonText="Pilih Bukti"
                            buttonVariant="secondary"
                        />
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                    <p class="text-xs text-slate-600">
                        Koreksi nilai semester lama tetap menjaga tanda tangan Wali Kelas pada semester tersebut.
                    </p>
                    <button type="submit"
                            :disabled="changedGradeIds.length === 0"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                            :class="changedGradeIds.length > 0
                                ? 'bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] cursor-pointer shadow-xs'
                                : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                        <span x-text="changedGradeIds.length > 0 ? 'Kirim Koreksi ' + changedGradeIds.length + ' Nilai Mapel' : 'Belum Ada Nilai Dikoreksi'"></span>
                    </button>
                </div>
            </div>
        @else
            <x-empty-state title="Belum ada nilai terkunci yang dapat diajukan" description="Daftar nilai lintas semester akan muncul otomatis di sini setelah difinalkan oleh guru mapel atau wali kelas." />
        @endif
    </form>

    {{-- ===================================================================== --}}
    {{-- PANEL 3: RIWAYAT & STATUS PENGAJUAN REVISI SISWA                      --}}
    {{-- ===================================================================== --}}
    <div x-show="subView === 'riwayat'"
         x-cloak
         class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-6 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Riwayat pengajuan perbaikan Anda</h2>
                <p class="text-xs text-slate-600 mt-0.5">Pantau status persetujuan dan catatan verifikasi dari Wali Kelas.</p>
            </div>
        </div>

        @if(($revisions ?? collect())->isNotEmpty())
            <div class="divide-y divide-slate-200 border-t border-slate-200 text-xs">
                @foreach($revisions as $rev)
                    <div class="py-3.5 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-extrabold text-[#0B2D5C] text-sm">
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
                            Dari <strong>{{ $rev->old_value !== null && $rev->old_value !== '' ? $rev->old_value : '(kosong)' }}</strong>
                            menjadi <strong class="text-[#0B2D5C]">{{ $rev->approved_value ?? $rev->proposed_value }}</strong>
                            | Alasan: {{ $rev->reason }}
                        </p>
                        <p class="text-[11px] text-slate-600">
                            Diajukan {{ $rev->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                            @if($rev->reviewed_at)
                                &bull; Diproses {{ $rev->reviewed_at->locale('id')->translatedFormat('d M Y, H:i') }}
                            @endif
                        </p>
                        @if($rev->reviewer_notes)
                            <p class="text-xs text-slate-700 bg-[#F3F6FB] rounded-xl px-3 py-2 border border-slate-300">
                                <strong>Catatan Wali Kelas:</strong> {{ $rev->reviewer_notes }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state title="Belum ada pengajuan revisi" description="Semua pengajuan perbaikan biodata maupun nilai akan tercatat beserta status persetujuannya di sini." />
        @endif
    </div>
</div>
