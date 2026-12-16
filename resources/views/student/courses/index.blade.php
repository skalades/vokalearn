@php
    $allCourseMatIds = $courses->flatMap->modules->flatMap->materials->pluck('id');
    $totalCourseMats = $allCourseMatIds->count();
    $doneCourseMats = $totalCourseMats > 0 ? $allCourseMatIds->intersect($completedMaterialIds ?? [])->count() : 0;
    $overallProgressPct = $totalCourseMats > 0 ? (int) round(($doneCourseMats / $totalCourseMats) * 100) : 0;

    $pendingAssignmentsCount = ($assignments ?? collect())->reject(fn ($a) => ($assignmentSubmissions ?? collect())->has($a->id))->count();

    $courseTabs = [
        ['id' => 'mapel', 'label' => 'Mapel', 'count' => $courses->count()],
        ['id' => 'tugas', 'label' => 'Tugas', 'count' => $pendingAssignmentsCount],
        ['id' => 'library', 'label' => 'E-Library', 'count' => method_exists($libraryResources, 'total') ? $libraryResources->total() : $libraryResources->count()],
        ['id' => 'forum', 'label' => 'Forum', 'count' => ($discussions ?? collect())->count()],
    ];

    $requestedTab = request('tab');
    $initialTab = in_array($requestedTab, ['mapel', 'tugas', 'library', 'forum'], true)
        ? $requestedTab
        : (request()->hasAny(['category', 'grade_level', 'lib_q', 'lib_page']) ? 'library' : 'mapel');

    $courseSearchKeys = $courses->map(function ($cc) {
        $teacherName = $cc->teacher->user->name ?? '-';
        return mb_strtolower($cc->subject->name . ' ' . $teacherName . ' ' . $cc->subject->category);
    })->values()->all();

    $assignmentStates = ($assignments ?? collect())->map(fn ($a) => ($assignmentSubmissions ?? collect())->has($a->id) ? 'done' : 'pending')->values()->all();

    $libEntries = $libraryResources->map(function ($res) {
        return [
            'cat' => $res->category,
            'key' => mb_strtolower($res->title . ' ' . ($res->major?->code ?? '') . ' ' . $res->category),
        ];
    })->values()->all();
@endphp

<x-student-mobile-layout title="Belajar & Tugas | VokaLearn">
    <x-student.page-hero
        :backHref="route('student.home')"
        backLabel="Kembali"
        title="Belajar"
        :subtitle="($student->major?->name ?? 'Kejuruan') . ' • ' . $courses->count() . ' Mapel Aktif'"
    >
        <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-[#C4D8F0] font-medium">Progres materi keseluruhan</span>
                <span class="text-[#FBBF24] font-extrabold font-space tabular-nums">
                    {{ $doneCourseMats }}/{{ $totalCourseMats }} ({{ $overallProgressPct }}%)
                </span>
            </div>
            <div class="h-2 rounded-md bg-white/15 overflow-hidden" role="progressbar" aria-valuenow="{{ $overallProgressPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres materi keseluruhan">
                <div class="vl-progress-fill h-full rounded-md bg-[#FBBF24]" style="width: {{ $overallProgressPct }}%"></div>
            </div>
        </div>
    </x-student.page-hero>

    <div
        x-data="{
            activeTab: @js($initialTab),
            searchCourse: '',
            assignFilter: 'all',
            libCategory: @js(request('category', '')),
            libSearch: @js(request('lib_q', '')),
            courseKeys: @js($courseSearchKeys),
            assignmentStates: @js($assignmentStates),
            libEntries: @js($libEntries),
            matchesCourse(text) {
                const q = this.searchCourse.trim().toLowerCase();
                return !q || text.includes(q);
            },
            visibleCourseCount() {
                return this.courseKeys.filter((k) => this.matchesCourse(k)).length;
            },
            visibleAssignCount() {
                if (this.assignFilter === 'all') return this.assignmentStates.length;
                return this.assignmentStates.filter((s) => s === this.assignFilter).length;
            },
            matchesLib(cat, text) {
                const catOk = !this.libCategory || cat === this.libCategory;
                const q = this.libSearch.trim().toLowerCase();
                return catOk && (!q || text.includes(q));
            },
            visibleLibCount() {
                return this.libEntries.filter((e) => this.matchesLib(e.cat, e.key)).length;
            }
        }"
        class="px-4 py-5 sm:px-0 space-y-5"
    >
        <!-- Unified Tab Bar -->
        <x-student.tab-bar :tabs="$courseTabs" :mobileOnly="false" :sticky="true" label="Menu Belajar" class="vl-stu-enter vl-stu-d1" />

        <!-- Tab 1: Mata Pelajaran -->
        <section x-show="activeTab === 'mapel'"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Mata pelajaran aktif</h2>

                @if($courses->count() > 2)
                    <div class="relative w-full sm:w-72">
                        <label for="student-course-search" class="sr-only">Cari mata pelajaran atau guru</label>
                        <input id="student-course-search"
                               type="search"
                               x-model="searchCourse"
                               placeholder="Cari mapel atau guru..."
                               class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white pl-10 pr-3 py-2 text-sm text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                        <svg width="16" height="16" class="text-slate-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35"/>
                        </svg>
                    </div>
                @endif
            </div>

            @if($courses->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($courses as $cc)
                        @php
                            $materialIds = $cc->modules->flatMap->materials->pluck('id');
                            $totalMats = $materialIds->count();
                            $doneMats = $totalMats > 0 ? $materialIds->intersect($completedMaterialIds ?? [])->count() : 0;
                            $progress = $totalMats > 0 ? (int) round(($doneMats / $totalMats) * 100) : 0;
                            $teacherName = $cc->teacher->user->name ?? '-';
                            $tInitials = collect(explode(' ', trim($teacherName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'GR';
                            $searchKey = mb_strtolower($cc->subject->name . ' ' . $teacherName . ' ' . $cc->subject->category);
                        @endphp
                        <a href="{{ route('student.courses.show', $cc) }}"
                           x-show="matchesCourse(@js($searchKey))"
                           class="vl-tile group bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs hover:shadow-md hover:shadow-[#0B2D5C]/8 hover:border-[#0B2D5C]/55 flex flex-col justify-between gap-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <x-badge :variant="$cc->subject->category === 'kejuruan' ? 'forest' : 'info'" size="xs" :dot="false">
                                        {{ ucfirst($cc->subject->category) }} &bull; KKTP {{ $cc->subject->kktp }}
                                    </x-badge>
                                    <span class="text-xs font-mono font-bold text-slate-600 tabular-nums">{{ $cc->modules_count }} Modul</span>
                                </div>

                                <h3 class="text-base font-extrabold font-space text-[#0B2D5C] leading-snug group-hover:underline">
                                    {{ $cc->subject->name }}
                                </h3>

                                <div class="flex items-center gap-2 mt-2.5">
                                    <span class="w-7 h-7 rounded-full bg-[#E6EEF8] text-[#0B2D5C] font-extrabold text-[11px] flex items-center justify-center shrink-0">
                                        {{ $tInitials }}
                                    </span>
                                    <p class="text-xs text-slate-600 font-medium truncate">{{ $teacherName }}</p>
                                </div>
                            </div>

                            <div class="space-y-2 pt-3 border-t border-slate-200/80">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-600">Progres Materi</span>
                                    <span class="font-extrabold text-[#0B2D5C] tabular-nums">{{ $doneMats }}/{{ $totalMats }} ({{ $progress }}%)</span>
                                </div>
                                <div class="h-2 rounded-md bg-slate-200 overflow-hidden">
                                    <div class="vl-progress-fill h-full rounded-md bg-[#0B2D5C]" style="width: {{ $progress }}%"></div>
                                </div>
                                <p class="pt-0.5 text-xs font-extrabold text-[#0B2D5C]">Buka Modul &amp; Tugas</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Filtered-Empty State (R-27) -->
                <div x-show="visibleCourseCount() === 0" x-cloak class="bg-white rounded-2xl border border-slate-300/80 p-6 text-center space-y-3">
                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">Mata pelajaran tidak ditemukan</p>
                    <p class="text-xs text-slate-600">Tidak ada mapel atau guru yang cocok dengan kata kunci pencarianmu.</p>
                    <button type="button" @click="searchCourse = ''"
                            class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        Reset pencarian
                    </button>
                </div>
            @else
                <div class="bg-white rounded-2xl border border-slate-300/80 p-5">
                    <x-empty-state title="Belum ada kelas terdaftar" description="Mata pelajaran semester aktif akan muncul otomatis di sini." />
                </div>
            @endif
        </section>

        <!-- Tab 2: Daftar Tugas -->
        <section x-show="activeTab === 'tugas'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Semua tugas teori &amp; praktik</h2>
                <div class="flex items-center gap-2" role="group" aria-label="Filter status tugas">
                    @foreach([
                        'all' => 'Semua',
                        'pending' => 'Belum',
                        'done' => 'Terkumpul',
                    ] as $fKey => $fLabel)
                        <button type="button"
                                @click="assignFilter = '{{ $fKey }}'"
                                :aria-pressed="(assignFilter === '{{ $fKey }}').toString()"
                                :class="assignFilter === '{{ $fKey }}' ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:border-[#0B2D5C]'"
                                class="min-h-[44px] px-4 py-2 rounded-xl border text-xs font-extrabold transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            {{ $fLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if(($assignments ?? collect())->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($assignments as $asg)
                        @php
                            $sub = ($assignmentSubmissions ?? collect())->get($asg->id);
                            $stateKey = $sub ? 'done' : 'pending';
                        @endphp
                        <a href="{{ route('student.courses.show', $asg->module->course_class_id) }}"
                           x-show="assignFilter === 'all' || assignFilter === '{{ $stateKey }}'"
                           class="vl-tile bg-white rounded-2xl border border-slate-300/80 p-4 hover:border-[#0B2D5C]/55 hover:shadow-md hover:shadow-[#0B2D5C]/6 flex items-start justify-between gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge :variant="$asg->type" size="xs" :dot="false">{{ ucfirst($asg->type) }}</x-badge>
                                    @if($sub?->final_score !== null)
                                        <x-badge variant="forest" size="xs" :dot="false">Nilai {{ $sub->final_score }}</x-badge>
                                    @elseif($sub)
                                        <x-badge variant="success" size="xs" :dot="false">Terkumpul</x-badge>
                                    @else
                                        <x-badge variant="warning" size="xs" :dot="false">Belum Dikumpulkan</x-badge>
                                    @endif
                                </div>
                                <p class="text-sm font-extrabold font-space text-[#0B2D5C] truncate">{{ $asg->title }}</p>
                                <p class="text-xs text-slate-600 truncate">{{ $asg->module->courseClass->subject->name }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-xs font-semibold text-slate-600 block">Tenggat</span>
                                <span class="text-xs font-mono font-bold text-[#0B2D5C] tabular-nums">
                                    {{ $asg->due_at?->format('d M H:i') ?? 'Fleksibel' }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Filtered-Empty State (R-27) -->
                <div x-show="visibleAssignCount() === 0" x-cloak class="bg-white rounded-2xl border border-slate-300/80 p-6 text-center space-y-3">
                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">Tidak ada tugas pada filter ini</p>
                    <p class="text-xs text-slate-600">Ubah filter ke Semua untuk melihat seluruh daftar tugasmu.</p>
                    <button type="button" @click="assignFilter = 'all'"
                            class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        Tampilkan semua tugas
                    </button>
                </div>
            @else
                <div class="bg-white rounded-2xl border border-slate-300/80 p-5">
                    <x-empty-state title="Belum ada tugas tersedia" description="Tugas dari guru mata pelajaran akan tampil di sini." />
                </div>
            @endif
        </section>

        <!-- Tab 3: E-Library Bahan Ajar Jurusan -->
        <section x-show="activeTab === 'library'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0">
            <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">E-Library bahan ajar jurusan</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Filter modul ajar, LKPD, buku paket, dan job sheet praktik</p>
                </div>

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 overflow-x-auto custom-scrollbar pb-1 md:pb-0" role="group" aria-label="Filter kategori bahan ajar">
                        @foreach([
                            '' => 'Semua',
                            'modul_ajar' => 'Modul Ajar',
                            'lkpd' => 'LKPD',
                            'buku_paket' => 'Buku Paket',
                            'job_sheet' => 'Job Sheet',
                        ] as $catVal => $catLabel)
                            <button type="button"
                                    @click="libCategory = '{{ $catVal }}'"
                                    :aria-pressed="(libCategory === '{{ $catVal }}').toString()"
                                    :class="libCategory === '{{ $catVal }}'
                                        ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]'
                                        : 'bg-[#F3F6FB] text-slate-700 border-[#647894] hover:border-[#0B2D5C]'"
                                    class="min-h-[44px] px-3.5 py-2 rounded-xl border text-xs font-extrabold whitespace-nowrap shrink-0 transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                {{ $catLabel }}
                            </button>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('student.courses.index') }}" class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                        <input type="hidden" name="tab" value="library">
                        <label for="library-grade-level" class="sr-only">Filter tingkat kelas</label>
                        <select id="library-grade-level" name="grade_level" onchange="this.form.submit()" class="min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-semibold text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                            <option value="">Semua Tingkat</option>
                            @foreach([10 => 'X', 11 => 'XI', 12 => 'XII', 13 => 'XIII'] as $gl => $glLabel)
                                <option value="{{ $gl }}" @selected((int) request('grade_level') === $gl)>Kelas {{ $glLabel }}</option>
                            @endforeach
                        </select>
                        <div class="relative flex-1 md:w-60">
                            <label for="library-search-input" class="sr-only">Cari judul bahan ajar</label>
                            <input id="library-search-input"
                                   type="search"
                                   name="lib_q"
                                   value="{{ request('lib_q') }}"
                                   x-model="libSearch"
                                   placeholder="Cari judul bahan ajar..."
                                   class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white pl-10 pr-3 py-2 text-sm text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                            <svg width="16" height="16" class="text-slate-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35"/>
                            </svg>
                        </div>
                    </form>
                </div>

                @if($libraryResources->isNotEmpty())
                    <div class="divide-y divide-slate-200/80 border-t border-slate-200/80">
                        @foreach($libraryResources as $res)
                            @php
                                $resSearchKey = mb_strtolower($res->title . ' ' . ($res->major?->code ?? '') . ' ' . $res->category);
                            @endphp
                            <div x-show="matchesLib(@js($res->category), @js($resSearchKey))"
                                 class="py-3.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-[#0B2D5C] text-[#FBBF24] flex items-center justify-center shrink-0">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[#0B2D5C] truncate">{{ $res->title }}</p>
                                        <p class="text-xs font-semibold text-slate-600 mt-0.5">
                                            {{ ucwords(str_replace('_', ' ', $res->category)) }}
                                            @if($res->major)
                                                &bull; {{ $res->major->code }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                @if($res->external_url)
                                    <a href="{{ $res->external_url }}" target="_blank" rel="noopener"
                                       class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                        Buka
                                    </a>
                                @elseif($res->file_path)
                                    <a href="{{ \App\Services\SchoolStorageService::secureUrl($res->file_path) }}" target="_blank" rel="noopener noreferrer"
                                       class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                        Unduh
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Filtered-Empty State (R-27) -->
                    <div x-show="visibleLibCount() === 0" x-cloak class="py-6 text-center space-y-3 border-t border-slate-200/80">
                        <p class="text-sm font-extrabold font-space text-[#0B2D5C]">Bahan ajar tidak ditemukan</p>
                        <p class="text-xs text-slate-600">Tidak ada berkas yang cocok dengan kategori atau kata kunci saat ini.</p>
                        <button type="button" @click="libCategory = ''; libSearch = ''"
                                class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Reset filter E-Library
                        </button>
                    </div>

                    @if(method_exists($libraryResources, 'links'))
                        <div class="pt-2">{{ $libraryResources->links() }}</div>
                    @endif
                @else
                    @if(request()->filled('lib_q') || request()->filled('grade_level') || request()->filled('category'))
                        <div class="py-6 text-center space-y-3 border-t border-slate-200/80">
                            <p class="text-sm font-extrabold font-space text-[#0B2D5C]">Bahan ajar tidak ditemukan</p>
                            <p class="text-xs text-slate-600">Tidak ada berkas yang cocok dengan filter atau kata kunci pencarianmu.</p>
                            <a href="{{ route('student.courses.index', ['tab' => 'library']) }}"
                               class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                Reset filter E-Library
                            </a>
                        </div>
                    @else
                        <x-empty-state title="Belum ada koleksi E-Library" description="Bahan ajar yang diunggah guru jurusan akan muncul di sini." />
                    @endif
                @endif
            </div>
        </section>

        <!-- Tab 4: Forum Tanya Jawab -->
        <section x-show="activeTab === 'forum'"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Forum tanya jawab kelas</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Pilih mata pelajaran untuk mulai bertanya atau ikuti diskusi terbaru</p>
                </div>

                @if($courses->isNotEmpty())
                    <div class="flex items-center gap-2 overflow-x-auto custom-scrollbar pb-1">
                        @foreach($courses as $cc)
                            <a href="{{ route('student.courses.show', $cc) }}#diskusi"
                               class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#E6EEF8] hover:bg-[#FBBF24] text-[#0B2D5C] text-xs font-extrabold whitespace-nowrap shrink-0 transition-colors inline-flex items-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                {{ $cc->subject->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="divide-y divide-slate-200/80 border-t border-slate-200/80">
                    @forelse($discussions ?? collect() as $disc)
                        <a href="{{ route('student.courses.show', $disc->course_class_id) }}#diskusi"
                           class="vl-row-interactive block py-3.5 hover:bg-[#FEF9E7]/70 px-2 -mx-2 rounded-xl space-y-1.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold truncate">
                                    {{ $disc->courseClass->subject->name }}
                                </span>
                                <span class="text-xs font-bold text-slate-600 shrink-0 tabular-nums">{{ $disc->replies_count }} balasan</span>
                            </div>
                            <p class="text-[13px] text-slate-700 leading-relaxed line-clamp-2">{{ $disc->body }}</p>
                            <p class="text-xs text-slate-600 font-semibold">
                                {{ $disc->user->name }}
                                @if($disc->module)
                                    &bull; {{ $disc->module->title }}
                                @endif
                            </p>
                        </a>
                    @empty
                        <div class="pt-4">
                            <x-empty-state title="Belum ada diskusi kelas" description="Ketuk salah satu mata pelajaran di atas untuk mengajukan pertanyaan." />
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-student-mobile-layout>
