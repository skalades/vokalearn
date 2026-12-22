<div class="bg-white rounded-2xl border border-[#0B2D5C]/15 shadow-xs overflow-hidden mb-4">
    {{-- Baris 1: Tab Sheet Tingkatan Kelas (Gaya Workbook Excel) --}}
    <div class="bg-[#0B2D5C] px-3 sm:px-4 pt-3 flex items-end justify-between gap-3 overflow-x-auto custom-scrollbar" role="navigation" aria-label="Sheet Tingkatan Kelas">
        <div class="flex items-end gap-1.5 min-w-max">
            @foreach($sheetTabs as $tab)
                @php
                    $isActiveSheet = (string) $activeSheet === (string) $tab['key'];
                    $tabUrl = route('homeroom.leger.index', array_filter([
                        'class_id' => $selectedClass?->id,
                        'sheet' => $tab['key'],
                    ]));
                @endphp
                <a href="{{ $tabUrl }}"
                   @if($isActiveSheet) aria-current="page" @endif
                   class="min-h-[44px] px-2.5 sm:px-3 xl:px-4 py-2 rounded-t-xl text-xs font-extrabold inline-flex items-center gap-1.5 border-t border-x transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#FBBF24] {{ $isActiveSheet
                        ? 'bg-white text-[#0B2D5C] border-white shadow-2xs'
                        : 'bg-[#123E7A]/75 text-[#DAE7F7] border-white/15 hover:bg-[#123E7A] hover:text-white' }}">
                    <span class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-md text-[11px] font-space tabular-nums {{ $isActiveSheet ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'bg-white/15 text-[#FBBF24]' }}">
                        {{ $tab['roman'] }}
                    </span>
                    <span class="whitespace-nowrap">{{ $tab['label'] }}</span>
                    <span class="hidden 2xl:inline text-[11px] font-semibold whitespace-nowrap {{ $isActiveSheet ? 'text-slate-600' : 'text-[#DAE7F7]/85' }}">
                        ({{ $tab['sem_range_label'] }})
                    </span>
                    @if($tab['is_current_grade'])
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold {{ $isActiveSheet ? 'bg-emerald-50 text-emerald-800 border border-emerald-600/40' : 'bg-[#FBBF24] text-[#0B2D5C]' }}">
                            Aktif
                        </span>
                    @elseif(! $tab['has_data'] && $tab['key'] !== 'rekap')
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $isActiveSheet ? 'bg-slate-100 text-slate-600' : 'bg-white/10 text-[#DAE7F7]' }}">
                            Kosong
                        </span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    {{-- Baris 2: Sub-Tab Semester (Ganjil / Genap) & Info Rombel Periode + Tambah Kolom Mapel --}}
    @if($activeSheet !== 'rekap')
        <div class="px-3.5 sm:px-4 py-2.5 bg-[#F3F6FB] border-t border-[#0B2D5C]/10 flex flex-col 2xl:flex-row 2xl:items-center justify-between gap-2.5">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 custom-scrollbar">
                <span class="text-xs font-extrabold text-[#0B2D5C] mr-1 shrink-0">Semester:</span>
                @forelse($semesterTabs as $semTab)
                    @php
                        $isSemSelected = $selectedYear && (int) $selectedYear->id === (int) $semTab['academic_year_id'];
                        $semUrl = route('homeroom.leger.index', [
                            'class_id' => $selectedClass?->id,
                            'sheet' => $activeSheet,
                            'academic_year_id' => $semTab['academic_year_id'],
                        ]);
                    @endphp
                    <a href="{{ $semUrl }}"
                       @if($isSemSelected) aria-current="true" @endif
                       class="min-h-[44px] px-3 py-2 rounded-xl text-xs font-extrabold inline-flex items-center gap-1.5 border whitespace-nowrap shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] {{ $isSemSelected
                            ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C] shadow-2xs'
                            : 'bg-white text-[#0B2D5C] border-[#647894] hover:bg-[#EBF2FA]' }}">
                        <span>{{ $semTab['short_label'] }}</span>
                        <span class="text-[11px] font-semibold {{ $isSemSelected ? 'text-[#DAE7F7]' : 'text-slate-600' }}">
                            {{ $semTab['year_name'] }}
                        </span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $isSemSelected ? 'bg-white/15 text-white' : 'bg-[#F3F6FB] text-slate-700' }}">
                            {{ $semTab['grades_count'] }} nilai
                        </span>
                    </a>
                @empty
                    <span class="text-xs text-slate-600 font-medium">Belum ada periode tahun ajaran yang tercatat pada tingkat ini.</span>
                @endforelse
            </div>

            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                @if($selectedYear)
                    <div class="px-3 py-1.5 rounded-xl bg-white border border-[#647894] text-slate-700 flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span>Rombel Periode: <strong class="text-[#0B2D5C]">{{ $targetClass?->name ?? '-' }}</strong></span>
                        <span class="text-slate-400" aria-hidden="true">&bull;</span>
                        <span>Fase: <strong class="text-[#0B2D5C]">{{ (int) $activeSheet === 10 ? 'E' : 'F' }}</strong></span>
                        @if($targetHomeroomName && $targetHomeroomName !== '-')
                            <span class="text-slate-400" aria-hidden="true">&bull;</span>
                            <span>Wali Periode: <strong class="text-[#0B2D5C]">{{ $targetHomeroomName }}</strong></span>
                        @endif
                    </div>
                @endif

                @if($selectedYear && ($availableCurriculumSubjects ?? collect())->isNotEmpty())
                    <form action="{{ route('homeroom.leger.add-subject') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYear->id }}">
                        <input type="hidden" name="grade_level" value="{{ (int) $activeSheet }}">
                        <label for="add-curriculum-subject" class="sr-only">Tambah Kolom Mata Pelajaran Kurikulum</label>
                        <select id="add-curriculum-subject"
                                name="subject_id"
                                required
                                class="min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                            <option value="">+ Pilih Mapel Kurikulum...</option>
                            @foreach($availableCurriculumSubjects as $subj)
                                <option value="{{ $subj->id }}">[{{ strtoupper($subj->category) }}] {{ $subj->name }}</option>
                            @endforeach
                        </select>
                        <x-button type="submit" variant="secondary" size="sm" class="min-h-[44px]">
                            Tambah Kolom
                        </x-button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
