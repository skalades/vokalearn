{{-- Collapsible Remedial Alert Banner (R-02: zero em dashes, smooth x-transition, 44px targets) --}}
@if($remedials->isNotEmpty())
    <div x-data="{ openRemedial: false }" class="rounded-2xl bg-rose-50 border border-rose-700 text-xs overflow-hidden">
        <button type="button"
                @click="openRemedial = !openRemedial"
                :aria-expanded="openRemedial ? 'true' : 'false'"
                class="w-full min-h-[52px] px-4 py-3 flex items-center justify-between gap-2 text-left hover:bg-rose-100/60 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-7 h-7 rounded-lg bg-rose-700 text-white font-extrabold text-xs flex items-center justify-center shrink-0" aria-hidden="true">!</span>
                <div class="min-w-0">
                    <p class="font-extrabold text-rose-950 text-sm truncate">
                        Program Penguatan &amp; Remedial ({{ $remedials->count() }})
                    </p>
                    <p class="text-xs text-rose-900 sm:hidden" x-show="!openRemedial">Ketuk untuk melihat tugas atau ujian remedial</p>
                </div>
            </div>
            <span class="px-3 py-1.5 rounded-xl bg-white border border-rose-700/40 text-rose-900 font-bold text-xs shrink-0"
                  x-text="openRemedial ? 'Tutup' : 'Lihat'"></span>
        </button>

        <div x-show="openRemedial"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-1"
             class="px-4 pb-4 pt-3 border-t border-rose-700/30 grid sm:grid-cols-2 gap-3">
            @foreach($remedials as $rem)
                <div class="p-3.5 rounded-xl bg-white border border-rose-700/30 text-xs space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-rose-900">Skor Awal: {{ $rem->initial_score }} (KKTP {{ $rem->kktp }})</span>
                        <x-badge :variant="$rem->status" size="xs" :dot="false">{{ ucwords(str_replace('_', ' ', $rem->status)) }}</x-badge>
                    </div>
                    @if($rem->learningObjective)
                        <p class="text-slate-700">TP: {{ $rem->learningObjective->code }}: {{ $rem->learningObjective->title }}</p>
                    @endif
                    @if($rem->remedialAssignment)
                        <button
                            type="button"
                            @click="openAssignment({{ $rem->remedialAssignment->module_id }}, {{ $rem->remedialAssignment->id }})"
                            class="min-h-[44px] inline-flex items-center text-left font-extrabold text-[#0B2D5C] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] rounded-lg"
                        >
                            Buka Tugas Remedial: {{ $rem->remedialAssignment->title }}
                        </button>
                    @endif
                    @if($rem->remedialExam)
                        <a href="{{ route('student.exams.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold w-full sm:w-auto transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Buka Ujian Remedial: {{ $rem->remedialExam->title }}
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
