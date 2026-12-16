{{-- Horizontal Module Strip + Accessible Outline Bottom Sheet Modal --}}
<div class="flex items-center gap-2">
    <div class="flex-1 flex items-center gap-2 overflow-x-auto custom-scrollbar pb-1">
        @foreach($courseClass->modules as $modIdx => $mod)
            @php
                $unlocked = $mod->isUnlockedFor($student);
                $modMatIds = $mod->materials->pluck('id');
                $modDone = $modMatIds->intersect($completedMaterialIds)->count();
                $modTotal = $modMatIds->count();
                $modCompleted = $unlocked && $modTotal > 0 && $modDone === $modTotal;
            @endphp
            <button type="button"
                    @click="selectModule({{ $mod->id }})"
                    :aria-current="activeModuleId === {{ $mod->id }} ? 'step' : null"
                    :class="activeModuleId === {{ $mod->id }}
                        ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C] shadow-xs'
                        : 'bg-white text-slate-700 border-[#647894] hover:border-[#0B2D5C]'"
                    class="min-h-[44px] px-3.5 py-2 rounded-xl border text-xs font-extrabold whitespace-nowrap inline-flex items-center gap-1.5 transition-all active:scale-[0.98] shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                <span>Bab {{ $modIdx + 1 }}</span>
                @if(!$unlocked)
                    <svg width="14" height="14" class="text-amber-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                @elseif($modCompleted)
                    <span class="w-4 h-4 rounded-md bg-emerald-600 text-white text-[10px] flex items-center justify-center shrink-0" aria-hidden="true">&#10003;</span>
                @else
                    <span class="text-xs font-mono opacity-85 tabular-nums">{{ $modDone }}/{{ $modTotal }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <button type="button"
            @click="showOutlineSheet = true"
            aria-label="Lihat Daftar Bab dan Materi"
            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white border border-[#647894] text-[#0B2D5C] hover:bg-[#F3F6FB] text-xs font-extrabold inline-flex items-center gap-1.5 shrink-0 mb-1 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>
            <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
        </svg>
        <span class="sm:hidden">Isi</span>
        <span class="hidden sm:inline">Daftar Isi</span>
    </button>
</div>

{{-- Outline Bottom Sheet / Modal (R-32: Escape to close, role="dialog", solid backdrop) --}}
<div x-show="showOutlineSheet"
     x-cloak
     @keydown.escape.window="showOutlineSheet = false"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="outline-sheet-title"
     class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-[#071E3D]/65"
     @click.self="showOutlineSheet = false">
    <div x-show="showOutlineSheet"
         x-transition:enter="transition ease-out duration-220"
         x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
         class="w-full max-w-lg bg-white rounded-t-2xl sm:rounded-2xl border-t sm:border border-slate-300 shadow-2xl overflow-hidden max-h-[82dvh] flex flex-col">
        <div class="px-5 py-3.5 bg-[#0B2D5C] text-white flex items-center justify-between gap-2">
            <div>
                <h3 id="outline-sheet-title" class="text-sm font-extrabold font-space">Daftar Bab &amp; Materi</h3>
                <p class="text-xs text-[#C4D8F0]">Ketuk materi atau tugas untuk langsung membuka</p>
            </div>
            <button type="button"
                    @click="showOutlineSheet = false"
                    aria-label="Tutup Daftar Isi"
                    class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="p-4 overflow-y-auto custom-scrollbar space-y-3 text-xs">
            @foreach($courseClass->modules as $modIdx => $mod)
                @php
                    $unlocked = $mod->isUnlockedFor($student);
                @endphp
                <div class="rounded-2xl border border-slate-300/80 overflow-hidden">
                    <button type="button"
                            @click="selectModule({{ $mod->id }}); showOutlineSheet = false"
                            class="w-full min-h-[44px] px-4 py-2.5 bg-[#F3F6FB] border-b border-slate-200 flex items-center justify-between gap-2 text-left hover:bg-[#E6EEF8] transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#0B2D5C]">
                        <span class="font-extrabold text-[#0B2D5C] leading-snug text-xs sm:text-[13px]">
                            Bab {{ $modIdx + 1 }}: {{ $mod->title }}
                        </span>
                        @if(!$unlocked)
                            <x-badge variant="warning" size="xs" :dot="false">Terkunci</x-badge>
                        @endif
                    </button>
                    @if($unlocked)
                        <div class="divide-y divide-slate-200/80 bg-white">
                            @foreach($mod->materials as $matIdx => $mat)
                                @php $done = in_array($mat->id, $completedMaterialIds, true); @endphp
                                <button type="button"
                                        @click="selectModule({{ $mod->id }}, 'mat-{{ $mat->id }}'); showOutlineSheet = false"
                                        :class="activeModuleId === {{ $mod->id }} && activeItems[{{ $mod->id }}] === 'mat-{{ $mat->id }}' ? 'bg-[#EBF2FA] font-bold text-[#0B2D5C]' : 'text-slate-700 hover:bg-slate-50'"
                                        class="w-full min-h-[44px] px-4 py-2.5 flex items-center justify-between gap-2 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#0B2D5C]">
                                    <span class="truncate">{{ $matIdx + 1 }}. {{ $mat->title }}</span>
                                    <span class="text-xs font-bold shrink-0 {{ $done ? 'text-emerald-700' : 'text-slate-600' }}">
                                        {{ $done ? 'Selesai' : strtoupper($mat->content_type) }}
                                    </span>
                                </button>
                            @endforeach
                            @foreach($mod->assignments as $assignIdx => $assign)
                                @php $sub = $submissions->get($assign->id); @endphp
                                <button type="button"
                                        @click="selectModule({{ $mod->id }}, 'assign-{{ $assign->id }}'); showOutlineSheet = false"
                                        :class="activeModuleId === {{ $mod->id }} && activeItems[{{ $mod->id }}] === 'assign-{{ $assign->id }}' ? 'bg-[#EBF2FA] font-bold text-[#0B2D5C]' : 'text-slate-700 hover:bg-slate-50'"
                                        class="w-full min-h-[44px] px-4 py-2.5 flex items-center justify-between gap-2 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#0B2D5C]">
                                    <span class="truncate">Tugas {{ $assignIdx + 1 }}: {{ $assign->title }}</span>
                                    <span class="text-xs font-bold shrink-0 {{ $sub ? 'text-emerald-700' : 'text-amber-800' }}">
                                        {{ $sub ? ($sub->final_score !== null ? 'Nilai ' . $sub->final_score : 'Terkumpul') : 'Tugas' }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
