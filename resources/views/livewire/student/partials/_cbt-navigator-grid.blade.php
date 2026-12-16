{{-- Shared Question Number Grid & Submit Panel (used in Desktop Sidebar & Mobile Sheet) --}}
<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-[#0B2D5C] inline-block"></span> Terjawab
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-[#EBF2FA] border border-[#0B2D5C] inline-block"></span> Aktif
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-slate-100 border border-slate-300 inline-block"></span> Belum
        </span>
    </div>

    <div class="grid grid-cols-5 sm:grid-cols-6 lg:grid-cols-5 gap-2">
        @foreach($questions as $idx => $q)
            @php
                $isAnswered = $answeredFlags[$q->id] ?? false;
            @endphp
            <button type="button"
                    wire:key="nav-btn-{{ $navScope }}-{{ $q->id }}"
                    @click="goTo({{ $idx }})"
                    aria-label="Buka soal nomor {{ $idx + 1 }}{{ $isAnswered ? ' (sudah terjawab)' : ' (belum dijawab)' }}"
                    :class="activeIndex === {{ $idx }}
                        ? '{{ $isAnswered ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C] ring-2 ring-[#FBBF24] ring-offset-1' : 'bg-[#EBF2FA] text-[#0B2D5C] border-[#0B2D5C] ring-2 ring-[#0B2D5C]/35' }}'
                        : '{{ $isAnswered ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-slate-50 text-[#0B2D5C] border-[#647894] hover:border-[#0B2D5C]' }}'"
                    class="min-h-[44px] min-w-[44px] rounded-xl font-space font-bold text-xs flex items-center justify-center border transition-all cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                {{ $idx + 1 }}
            </button>
        @endforeach
    </div>

    <div class="pt-3.5 border-t border-slate-100 space-y-2.5">
        <div class="flex items-center justify-between text-xs text-slate-600">
            <span>Terjawab</span>
            <span class="font-extrabold text-[#0B2D5C]">{{ $answeredCount }} dari {{ $totalQuestions }} soal</span>
        </div>
        <x-button type="button"
                  @click="showNavSheet = false; showConfirmSubmit = true"
                  wire:loading.attr="disabled"
                  variant="primary"
                  size="lg"
                  class="w-full">
            Kumpulkan Jawaban Ujian CBT
        </x-button>
    </div>
</div>
