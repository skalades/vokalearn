@php
    $allMaterialIds = $courseClass->modules->flatMap->materials->pluck('id');
    $totalCourseMaterials = $allMaterialIds->count();
    $completedCourseMaterials = $totalCourseMaterials > 0 ? $allMaterialIds->intersect($completedMaterialIds)->count() : 0;
    $courseProgressPct = $totalCourseMaterials > 0 ? (int) round(($completedCourseMaterials / $totalCourseMaterials) * 100) : 0;

    $defaultOpenModuleId = null;
    $defaultActiveItems = [];
    $moduleItemsMap = [];

    foreach ($courseClass->modules as $m) {
        $mUnlocked = $m->isUnlockedFor($student);
        $items = [];
        if ($mUnlocked) {
            foreach ($m->materials as $mat) {
                $items[] = 'mat-' . $mat->id;
            }
            foreach ($m->assignments as $assign) {
                $items[] = 'assign-' . $assign->id;
            }
        }
        $moduleItemsMap[$m->id] = $items;

        $firstIncompleteMat = $m->materials->first(fn ($mat) => ! in_array($mat->id, $completedMaterialIds, true));
        $firstPendingAssign = $m->assignments->first(fn ($assign) => ! $submissions->has($assign->id));

        if ($mUnlocked && $firstIncompleteMat) {
            $defaultActiveItems[$m->id] = 'mat-' . $firstIncompleteMat->id;
        } elseif ($mUnlocked && $firstPendingAssign) {
            $defaultActiveItems[$m->id] = 'assign-' . $firstPendingAssign->id;
        } else {
            $defaultActiveItems[$m->id] = $items[0] ?? null;
        }

        if ($defaultOpenModuleId === null && $mUnlocked && ($firstIncompleteMat || $firstPendingAssign)) {
            $defaultOpenModuleId = $m->id;
        }
    }

    if ($defaultOpenModuleId === null) {
        $defaultOpenModuleId = $courseClass->modules->last(fn ($m) => $m->isUnlockedFor($student))?->id
            ?? $courseClass->modules->first()?->id;
    }

    $moduleOrder = $courseClass->modules->pluck('id')->values()->all();
    $discussionThreads = $courseClass->discussions->whereNull('parent_id');
    $initialTab = (session('success') === 'Pertanyaan/komentar terkirim.' || $errors->hasAny(['body', 'parent_id', 'module_id']))
        ? 'diskusi'
        : 'materi';
    $autoAdvanceOnLoad = str_contains((string) session('success', ''), 'ditandai selesai');
    $courseTabs = [
        ['id' => 'materi', 'label' => 'Materi & Tugas', 'count' => $courseClass->modules->count()],
        ['id' => 'diskusi', 'label' => 'Diskusi Kelas', 'count' => $discussionThreads->count()],
    ];
@endphp

<x-student-mobile-layout :title="$courseClass->subject->name">
    <x-student.page-hero
        :compact="true"
        :bleed="false"
        :backHref="route('student.courses.index')"
        backLabel="Semua Mata Pelajaran"
        :title="$courseClass->subject->name"
        :subtitle="$courseClass->teacher->user->name . ' • KKTP ' . $courseClass->subject->kktp"
    >
        <div class="w-full md:w-auto md:min-w-[230px] bg-white/10 border border-white/15 rounded-xl px-4 py-2.5">
            <div class="flex items-center justify-between gap-3 text-xs mb-1.5">
                <span class="text-[#C4D8F0] font-semibold">Progres Belajar</span>
                <span class="text-[#FBBF24] font-extrabold tabular-nums">{{ $completedCourseMaterials }}/{{ $totalCourseMaterials }} ({{ $courseProgressPct }}%)</span>
            </div>
            <div class="h-2 rounded-md bg-white/15 overflow-hidden" role="progressbar" aria-valuenow="{{ $courseProgressPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres belajar kelas">
                <div class="vl-progress-fill h-full rounded-md bg-[#FBBF24]" style="width: {{ $courseProgressPct }}%"></div>
            </div>
        </div>
    </x-student.page-hero>

    <div
        x-data="{
            activeTab: window.location.hash === '#diskusi' ? 'diskusi' : '{{ $initialTab }}',
            activeModuleId: {{ $defaultOpenModuleId ?? 'null' }},
            activeItems: @js($defaultActiveItems),
            moduleOrder: @js($moduleOrder),
            moduleItemsMap: @js($moduleItemsMap),
            showOutlineSheet: false,
            init() {
                const storageKey = 'course_{{ $courseClass->id }}_state';
                const autoAdvance = @js($autoAdvanceOnLoad);
                if (!autoAdvance) {
                    try {
                        const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
                        if (saved && this.moduleOrder.includes(saved.moduleId)) {
                            this.activeModuleId = saved.moduleId;
                            const validItems = this.moduleItemsMap[saved.moduleId] || [];
                            if (saved.itemKey && validItems.includes(saved.itemKey)) {
                                this.activeItems[saved.moduleId] = saved.itemKey;
                            }
                        }
                    } catch (e) {}
                }
                const persist = () => {
                    sessionStorage.setItem(storageKey, JSON.stringify({
                        moduleId: this.activeModuleId,
                        itemKey: this.activeItems[this.activeModuleId] || null,
                    }));
                };
                this.$watch('activeModuleId', persist);
                this.$watch('activeItems', persist);
            },
            selectModule(modId, itemKey = null) {
                this.activeModuleId = modId;
                const items = this.moduleItemsMap[modId] || [];
                if (itemKey) {
                    this.activeItems[modId] = itemKey;
                } else if (!this.activeItems[modId] && items.length > 0) {
                    this.activeItems[modId] = items[0];
                }
                this.scrollStage();
            },
            selectItem(modId, itemKey) {
                this.activeItems[modId] = itemKey;
            },
            currentItemIndex() {
                const items = this.moduleItemsMap[this.activeModuleId] || [];
                return items.indexOf(this.activeItems[this.activeModuleId]);
            },
            hasPrev() {
                const mIdx = this.moduleOrder.indexOf(this.activeModuleId);
                if (mIdx < 0) return false;
                return this.currentItemIndex() > 0 || mIdx > 0;
            },
            hasNext() {
                const mIdx = this.moduleOrder.indexOf(this.activeModuleId);
                if (mIdx < 0) return false;
                const items = this.moduleItemsMap[this.activeModuleId] || [];
                const iIdx = this.currentItemIndex();
                return (iIdx >= 0 && iIdx < items.length - 1) || mIdx < this.moduleOrder.length - 1;
            },
            prevItem() {
                const items = this.moduleItemsMap[this.activeModuleId] || [];
                const iIdx = this.currentItemIndex();
                if (iIdx > 0) {
                    this.activeItems[this.activeModuleId] = items[iIdx - 1];
                    this.scrollStage();
                    return;
                }
                const mIdx = this.moduleOrder.indexOf(this.activeModuleId);
                if (mIdx > 0) {
                    const prevModId = this.moduleOrder[mIdx - 1];
                    const prevItems = this.moduleItemsMap[prevModId] || [];
                    this.activeModuleId = prevModId;
                    if (prevItems.length > 0) {
                        this.activeItems[prevModId] = prevItems[prevItems.length - 1];
                    }
                    this.scrollStage();
                }
            },
            nextItem() {
                const items = this.moduleItemsMap[this.activeModuleId] || [];
                const iIdx = this.currentItemIndex();
                if (iIdx >= 0 && iIdx < items.length - 1) {
                    this.activeItems[this.activeModuleId] = items[iIdx + 1];
                    this.scrollStage();
                    return;
                }
                const mIdx = this.moduleOrder.indexOf(this.activeModuleId);
                if (mIdx >= 0 && mIdx < this.moduleOrder.length - 1) {
                    const nextModId = this.moduleOrder[mIdx + 1];
                    const nextItems = this.moduleItemsMap[nextModId] || [];
                    this.activeModuleId = nextModId;
                    if (nextItems.length > 0) {
                        this.activeItems[nextModId] = nextItems[0];
                    }
                    this.scrollStage();
                }
            },
            scrollStage() {
                this.$nextTick(() => {
                    document.getElementById('active-lesson-stage')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            },
            openAssignment(modId, assignId) {
                this.activeTab = 'materi';
                this.activeModuleId = modId;
                this.activeItems[modId] = 'assign-' + assignId;
                this.scrollStage();
            }
        }"
        class="space-y-3"
    >
        @include('student.courses.partials._remedial-banner')

        <!-- Mobile Section Switcher -->
        <x-student.tab-bar :tabs="$courseTabs" :sticky="true" label="Bagian Kelas" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Single-Focus Module & Lesson Stage -->
            <div id="active-lesson-stage" class="lg:col-span-8 space-y-2.5 scroll-mt-4" :class="activeTab === 'materi' ? 'block' : 'hidden lg:block'">
                @if($courseClass->modules->isNotEmpty())
                    @include('student.courses.partials._module-nav')

                    @foreach($courseClass->modules as $modIdx => $mod)
                        @php
                            $unlocked = $mod->isUnlockedFor($student);
                            $modMatIds = $mod->materials->pluck('id');
                            $modDone = $modMatIds->intersect($completedMaterialIds)->count();
                            $modTotal = $modMatIds->count();
                            $modAssignCount = $mod->assignments->count();
                            $totalModItems = $modTotal + $modAssignCount;
                        @endphp
                        <div id="module-{{ $mod->id }}"
                             x-show="activeModuleId === {{ $mod->id }}"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1.5"
                             x-transition:enter-end="opacity-100 translate-y-0">
                            <x-card :noPadding="true">
                                <x-slot:header>
                                    <div class="w-full flex items-start justify-between gap-2.5">
                                        <div class="flex items-start gap-2.5 sm:gap-3 flex-1 min-w-0">
                                            <span class="w-9 h-9 rounded-xl {{ $unlocked ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'bg-slate-200 text-slate-600' }} font-space font-extrabold text-sm flex items-center justify-center shrink-0 mt-0.5 tabular-nums">
                                                {{ $modIdx + 1 }}
                                            </span>
                                            <div class="flex-1 min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    @if(!$unlocked)
                                                        <x-badge variant="warning" size="xs" :dot="false">Terkunci</x-badge>
                                                    @elseif($modTotal > 0 && $modDone === $modTotal)
                                                        <x-badge variant="success" size="xs" :dot="false">Tuntas ({{ $modDone }}/{{ $modTotal }})</x-badge>
                                                    @else
                                                        <x-badge variant="lime" size="xs" :dot="false">{{ $modDone }}/{{ $modTotal }} Materi</x-badge>
                                                    @endif
                                                    @if($modAssignCount > 0)
                                                        <span class="text-xs font-bold text-slate-600">&bull; {{ $modAssignCount }} Tugas</span>
                                                    @endif
                                                </div>
                                                <h2 class="text-base font-extrabold font-space text-[#0B2D5C] tracking-tight leading-snug break-words">
                                                    {{ $mod->title }}
                                                </h2>
                                                @if($mod->learningObjective)
                                                    <p class="text-xs text-slate-600 leading-snug line-clamp-2">
                                                        {{ $mod->learningObjective->title }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </x-slot:header>

                                <div class="p-4 space-y-4">
                                    @if(!$unlocked)
                                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-700 flex items-start sm:items-center gap-3 text-xs text-amber-900 font-semibold leading-relaxed">
                                            <svg width="20" height="20" class="text-amber-700 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            <span>Modul ini terkunci. Selesaikan seluruh materi dan kuis pada modul sebelumnya terlebih dahulu.</span>
                                        </div>
                                    @elseif($totalModItems === 0)
                                        <p class="text-xs text-slate-600 text-center py-6">Belum ada materi atau tugas pada bab ini.</p>
                                    @else
                                        {{-- Compact Horizontal Item Step Chips (44px touch targets) --}}
                                        @if($totalModItems > 1)
                                            <div class="flex items-center gap-2 overflow-x-auto custom-scrollbar pb-1">
                                                @foreach($mod->materials as $matIdx => $mat)
                                                    @php
                                                        $done = in_array($mat->id, $completedMaterialIds, true);
                                                        $itemKey = 'mat-' . $mat->id;
                                                    @endphp
                                                    <button type="button"
                                                            @click="selectItem({{ $mod->id }}, '{{ $itemKey }}')"
                                                            :class="activeItems[{{ $mod->id }}] === '{{ $itemKey }}'
                                                                ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]'
                                                                : '{{ $done ? 'bg-emerald-50 text-emerald-800 border-emerald-700/35' : 'bg-[#F3F6FB] text-slate-700 border-[#647894] hover:border-[#0B2D5C]' }}'"
                                                            class="min-h-[44px] px-3.5 py-2 rounded-xl border text-xs font-bold whitespace-nowrap inline-flex items-center gap-1.5 shrink-0 transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                                        <span>{{ $matIdx + 1 }}. {{ \Illuminate\Support\Str::limit($mat->title, 22) }}</span>
                                                        @if($done)
                                                            <span class="text-xs" aria-hidden="true">&#10003;</span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                                @foreach($mod->assignments as $assignIdx => $assign)
                                                    @php
                                                        $sub = $submissions->get($assign->id);
                                                        $assignKey = 'assign-' . $assign->id;
                                                    @endphp
                                                    <button type="button"
                                                            @click="selectItem({{ $mod->id }}, '{{ $assignKey }}')"
                                                            :class="activeItems[{{ $mod->id }}] === '{{ $assignKey }}'
                                                                ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]'
                                                                : '{{ $sub ? 'bg-emerald-50 text-emerald-800 border-emerald-700/35' : 'bg-[#EBF2FA] text-[#0B2D5C] border-[#0B2D5C]/35' }}'"
                                                            class="min-h-[44px] px-3.5 py-2 rounded-xl border text-xs font-bold whitespace-nowrap inline-flex items-center gap-1.5 shrink-0 transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                                        <span>Tugas {{ $assignIdx + 1 }}</span>
                                                        @if($sub)
                                                            <span class="text-xs" aria-hidden="true">&#10003;</span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif

                                        {{-- Active Single Material or Assignment --}}
                                        @foreach($mod->materials as $matIdx => $mat)
                                            @include('student.courses.partials._material-panel', ['mod' => $mod, 'mat' => $mat, 'matIdx' => $matIdx])
                                        @endforeach

                                        @foreach($mod->assignments as $assignIdx => $assign)
                                            @include('student.courses.partials._assignment-panel', ['mod' => $mod, 'assign' => $assign, 'assignIdx' => $assignIdx])
                                        @endforeach
                                    @endif

                                    {{-- Stepper Prev / Next Footer --}}
                                    @if($courseClass->modules->count() > 1 || $totalModItems > 1)
                                        <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-2">
                                            <button type="button"
                                                    @click="prevItem()"
                                                    :disabled="!hasPrev()"
                                                    class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#647894] bg-white hover:bg-[#F3F6FB] text-[#0B2D5C] font-bold text-xs inline-flex items-center gap-1.5 transition-all active:scale-[0.98] disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M15 18l-6-6 6-6"/>
                                                </svg>
                                                <span>Sebelumnya</span>
                                            </button>

                                            <button type="button"
                                                    @click="showOutlineSheet = true"
                                                    class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#F3F6FB] text-[#0B2D5C] font-space font-bold text-xs inline-flex items-center gap-1.5 hover:bg-[#E6EEF8] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                                <span>Bab {{ $modIdx + 1 }}/{{ $courseClass->modules->count() }}</span>
                                                @if($totalModItems > 0)
                                                    <span class="text-slate-500" aria-hidden="true">&bull;</span>
                                                    <span class="tabular-nums" x-text="(Math.max(0, currentItemIndex()) + 1) + '/{{ $totalModItems }}'"></span>
                                                @endif
                                            </button>

                                            <button type="button"
                                                    @click="nextItem()"
                                                    :disabled="!hasNext()"
                                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition-all active:scale-[0.98] disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                                <span>Berikutnya</span>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M9 18l6-6-6-6"/>
                                                </svg>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </x-card>
                        </div>
                    @endforeach
                @else
                    <x-card><x-empty-state title="Belum ada modul pembelajaran" description="Guru pengampu belum menambahkan modul pada kelas ini." /></x-card>
                @endif
            </div>

            @include('student.courses.partials._discussion-sidebar')
        </div>
    </div>
</x-student-mobile-layout>
