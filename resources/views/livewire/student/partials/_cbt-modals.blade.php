{{-- Submit Confirmation Modal & Image Lightbox Modal --}}
<div x-show="showConfirmSubmit"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="cbt-submit-title"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#071E3D]/65"
     @click.self="showConfirmSubmit = false">
    <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl border border-slate-300 overflow-hidden">
        <div class="px-5 py-4 bg-[#0B2D5C] text-white">
            <h3 id="cbt-submit-title" class="text-sm font-extrabold font-space">Kumpulkan Ujian CBT?</h3>
            <p class="text-xs text-[#C4D8F0] mt-0.5">Pastikan seluruh jawabanmu sudah diperiksa.</p>
        </div>
        <div class="p-5 space-y-4 text-xs">
            <div class="p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-200/80 flex items-center justify-between">
                <span class="font-semibold text-slate-600">Status Pengerjaan</span>
                <span class="font-extrabold text-[#0B2D5C]">{{ $answeredCount }} dari {{ $totalQuestions }} soal terjawab</span>
            </div>

            @if($answeredCount < $totalQuestions)
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-700 text-amber-950 font-semibold">
                    Masih ada {{ $totalQuestions - $answeredCount }} soal yang belum dijawab. Yakin ingin mengumpulkan sekarang?
                </div>
            @endif

            <div class="flex items-center gap-2.5 pt-1">
                <x-button type="button"
                          @click="showConfirmSubmit = false"
                          variant="secondary"
                          size="md"
                          class="flex-1 min-h-[44px]">
                    Periksa Lagi
                </x-button>
                <x-button type="button"
                          wire:click="submitExam"
                          wire:loading.attr="disabled"
                          variant="primary"
                          size="md"
                          class="flex-1 min-h-[44px]">
                    <span wire:loading.remove wire:target="submitExam">Ya, Kumpulkan</span>
                    <span wire:loading wire:target="submitExam">Mengirim...</span>
                </x-button>
            </div>
        </div>
    </div>
</div>

<div x-show="zoomImageSrc"
     x-cloak
     role="dialog"
     aria-modal="true"
     aria-label="Perbesaran gambar soal"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#071E3D]/85"
     @click="zoomImageSrc = null">
    <button type="button"
            @click="zoomImageSrc = null"
            aria-label="Tutup Gambar"
            class="fixed top-4 right-4 w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6L6 18M6 6l12 12"/>
        </svg>
    </button>
    <img :src="zoomImageSrc" alt="Perbesaran Gambar Soal" width="960" height="640" class="max-w-full max-h-[85dvh] rounded-xl object-contain shadow-2xl" @click.stop>
</div>

<div x-show="showExitConfirm"
     x-cloak
     role="dialog"
     aria-modal="true"
     aria-labelledby="cbt-exit-title"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#071E3D]/65"
     @click.self="showExitConfirm = false">
    <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl border border-slate-300 overflow-hidden">
        <div class="px-5 py-4 bg-[#0B2D5C] text-white">
            <h3 id="cbt-exit-title" class="text-sm font-extrabold font-space">Keluar ke Daftar Ujian?</h3>
            <p class="text-xs text-[#C4D8F0] mt-0.5">Progres jawaban yang sudah dipilih tersimpan otomatis, namun timer ujian tetap berjalan.</p>
        </div>
        <div class="p-5 flex items-center gap-2.5 text-xs">
            <x-button type="button" @click="showExitConfirm = false" variant="secondary" size="md" class="flex-1 min-h-[44px]">
                Lanjut Mengerjakan
            </x-button>
            <a href="{{ route('student.exams.index') }}"
               class="flex-1 min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold transition-colors">
                Ya, Kembali
            </a>
        </div>
    </div>
</div>

<div x-show="isAutoSubmitting"
     x-cloak
     role="alertdialog"
     aria-modal="true"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#071E3D]/75">
    <div class="bg-white rounded-2xl max-w-xs w-full p-5 text-center shadow-2xl border border-slate-300 space-y-2.5">
        <div class="w-11 h-11 rounded-xl bg-[#0B2D5C] text-[#FBBF24] mx-auto flex items-center justify-center">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h3 class="text-sm font-extrabold font-space text-[#0B2D5C]">Waktu Ujian Berakhir</h3>
        <p class="text-xs text-slate-600">Sedang mengumpulkan seluruh jawabanmu...</p>
    </div>
</div>
