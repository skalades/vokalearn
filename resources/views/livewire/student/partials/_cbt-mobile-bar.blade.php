{{-- Mobile Fixed Bottom Navigation Bar + Slide-up Question Navigator Sheet --}}
@if($totalQuestions > 0)
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-sm border-t border-slate-300 px-3 pt-2 pb-[max(0.625rem,env(safe-area-inset-bottom))] shadow-[0_-8px_24px_rgba(11,45,92,0.08)]">
        <div class="max-w-lg mx-auto flex items-center gap-2">
            <button type="button"
                    @click="prev()"
                    :disabled="activeIndex === 0"
                    aria-label="Soal sebelumnya"
                    class="min-h-[44px] px-3 rounded-xl border border-[#647894] bg-white text-[#0B2D5C] font-bold text-xs inline-flex items-center justify-center gap-1 transition-all active:scale-[0.98] disabled:opacity-40 disabled:pointer-events-none cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 18l-6-6 6-6"/>
                </svg>
                <span>Sebelum</span>
            </button>

            <button type="button"
                    @click="showNavSheet = true"
                    aria-label="Buka daftar nomor soal"
                    class="min-h-[44px] flex-1 px-3 rounded-xl bg-[#F3F6FB] hover:bg-[#EBF2FA] border border-[#647894] text-[#0B2D5C] font-space font-bold text-xs inline-flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                <svg width="16" height="16" class="w-4 h-4 text-[#0B2D5C] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <span>Soal <span x-text="activeIndex + 1"></span>/{{ $totalQuestions }}</span>
                <span class="px-1.5 py-0.5 rounded-md bg-[#0B2D5C] text-[#FBBF24] text-xs font-mono">{{ $answeredCount }}/{{ $totalQuestions }}</span>
            </button>

            <button type="button"
                    x-show="activeIndex < {{ $totalQuestions - 1 }}"
                    @click="next()"
                    aria-label="Soal berikutnya"
                    class="min-h-[44px] px-3.5 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-extrabold text-xs inline-flex items-center justify-center gap-1 shadow-xs transition-all active:scale-[0.98] cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                <span>Lanjut</span>
                <svg width="16" height="16" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 18l6-6-6-6"/>
                </svg>
            </button>

            <button type="button"
                    x-show="activeIndex >= {{ $totalQuestions - 1 }}"
                    x-cloak
                    @click="showConfirmSubmit = true"
                    aria-label="Kumpulkan ujian CBT"
                    class="min-h-[44px] px-3.5 rounded-xl bg-[#FBBF24] text-[#0B2D5C] border border-[#0B2D5C]/40 font-extrabold text-xs inline-flex items-center justify-center gap-1 shadow-xs transition-all active:scale-[0.98] cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                <span>Kumpulkan</span>
            </button>
        </div>
    </div>

    {{-- Mobile Question Navigator Bottom Sheet --}}
    <div x-show="showNavSheet"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         role="dialog"
         aria-modal="true"
         aria-labelledby="cbt-nav-sheet-title"
         class="lg:hidden fixed inset-0 z-50 flex items-end justify-center bg-[#071E3D]/65"
         @click.self="showNavSheet = false">
        <div class="w-full max-w-lg bg-white rounded-t-2xl border-t border-slate-300 shadow-2xl overflow-hidden max-h-[82dvh] flex flex-col">
            <div class="px-5 py-3.5 bg-[#0B2D5C] text-white flex items-center justify-between">
                <div>
                    <h3 id="cbt-nav-sheet-title" class="text-sm font-extrabold font-space">Navigasi Nomor Soal</h3>
                    <p class="text-xs text-[#C4D8F0]">Ketuk nomor untuk lompat langsung ke soal</p>
                </div>
                <button type="button"
                        @click="showNavSheet = false"
                        aria-label="Tutup Navigasi Soal"
                        class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6L6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-4 overflow-y-auto custom-scrollbar">
                @include('livewire.student.partials._cbt-navigator-grid', ['navScope' => 'mobile'])
            </div>
        </div>
    </div>
@endif
