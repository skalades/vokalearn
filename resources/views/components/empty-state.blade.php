@props([
    'title' => 'Belum Ada Data',
    'description' => 'Data untuk bagian ini belum tersedia.',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'py-10 px-4 text-center flex flex-col items-center justify-center']) }}>
    <div class="w-12 h-12 rounded-2xl bg-[#F3F6FB] border border-[#647894]/40 flex items-center justify-center text-[#0B2D5C] mb-3">
        <svg width="24" height="24" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
    </div>
    <h4 class="text-sm font-bold text-slate-800">{{ $title }}</h4>
    <p class="text-xs text-slate-600 max-w-sm mt-1">{{ $description }}</p>
    @if($actionLabel && $actionUrl)
        <a href="{{ $actionUrl }}" class="mt-4 inline-flex items-center min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
            {{ $actionLabel }}
        </a>
    @endif
</div>
