@props([
    'id',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $id }}-title"
     class="fixed inset-0 z-50 hidden bg-[#071E3D]/65 flex items-center justify-center p-4"
     onclick="if(event.target === this) this.classList.add('hidden')"
     onkeydown="if(event.key === 'Escape') this.classList.add('hidden')">
    <div class="bg-white rounded-2xl {{ $maxWidth }} w-full shadow-2xl border border-[#0B2D5C]/15 overflow-hidden max-h-[90dvh] flex flex-col">
        <div class="px-5 py-4 bg-[#0B2D5C] text-white flex items-center justify-between gap-3 border-b border-[#123E7A]">
            <div class="min-w-0">
                <h3 id="{{ $id }}-title" class="text-sm sm:text-base font-bold font-space">{{ $title }}</h3>
                @if($subtitle)
                    <p class="text-xs text-[#C4D8F0] mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button"
                    aria-label="Tutup dialog"
                    onclick="document.getElementById('{{ $id }}').classList.add('hidden')"
                    class="min-w-[44px] min-h-[44px] -my-1 -mr-2 inline-flex items-center justify-center rounded-xl text-[#DAE7F7] hover:text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] cursor-pointer shrink-0">
                <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-5 overflow-y-auto custom-scrollbar">
            {{ $slot }}
        </div>
    </div>
</div>
