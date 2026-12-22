{{-- Sticky Compact CBT Timer & Anti-Cheat Header --}}
<div class="sticky top-2 lg:top-16 z-30 bg-[#0B2D5C] text-white rounded-2xl px-3.5 py-2.5 sm:px-5 sm:py-3.5 shadow-lg shadow-[#0B2D5C]/20 border border-white/10">
    <div class="flex items-center justify-between gap-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <button type="button"
               aria-label="Kembali ke Daftar Ujian"
               title="Kembali ke Daftar Ujian"
               @click="showExitConfirm = true"
               class="lg:hidden w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
            </button>
            <div class="min-w-0">
                <p class="text-xs sm:text-sm font-extrabold font-space truncate">{{ $attempt->exam->title }}</p>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5 text-[11px]">
                    <span class="text-[#B8CFE8]">
                        Terjawab <strong class="text-white">{{ $answeredCount }}/{{ $totalQuestions }}</strong>
                        <span class="hidden sm:inline">({{ $progressPct }}%)</span>
                    </span>
                    <span class="text-white/25">&bull;</span>
                    <span class="font-semibold {{ $tabSwitchCount > 0 ? 'text-amber-300' : 'text-[#FBBF24]' }}">
                        Tab: {{ $tabSwitchCount }}x
                    </span>
                    <span class="hidden sm:inline text-white/25">&bull;</span>
                    <span wire:loading wire:target="saveAnswer,toggleComplexOption" class="text-amber-300 font-semibold">Menyimpan...</span>
                    <span wire:loading.remove wire:target="saveAnswer,toggleComplexOption" class="hidden sm:inline text-[#B8CFE8]">Tersimpan</span>
                </div>
            </div>
        </div>

        <div class="shrink-0 flex items-center gap-2">
            <span x-show="seconds <= 300" x-cloak role="status" class="inline-block px-2 py-1 rounded-lg bg-rose-600/30 border border-rose-300/70 text-rose-50 text-[11px] sm:text-xs font-bold">
                Waktu hampir habis
            </span>
            <div class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl font-mono font-black text-sm sm:text-base tabular-nums shadow-xs transition-colors"
                 :class="seconds <= 300 ? 'bg-rose-600 text-white' : 'bg-[#FBBF24] text-[#0B2D5C]'"
                 aria-live="off"
                 x-text="formatTime()"></div>
        </div>
    </div>

    <div wire:offline class="mt-2 px-3 py-2 rounded-xl bg-amber-100 border border-amber-700 text-amber-950 text-xs font-bold" role="alert">
        Koneksi internet terputus. Jawaban menunggu sambungan kembali untuk tersimpan ke server.
    </div>

    <div class="mt-2 sm:mt-2.5 h-1.5 rounded-md bg-white/15 overflow-hidden">
        <div class="h-full rounded-md bg-[#FBBF24] transition-all duration-300" style="width: {{ $progressPct }}%"></div>
    </div>
</div>
