@props([
    'href',
    'title',
    'subtitle' => null,
    'variant' => 'default',
])

@php
    $boxClass = match ($variant) {
        'forest' => 'bg-[#0B2D5C] text-white border-[#1D4E89] hover:bg-[#123E7A]',
        'lime' => 'bg-[#EBF2FA] text-[#0B2D5C] border-[#B9D3EE] hover:bg-[#DCE9F7]',
        default => 'bg-[#F6F9FD] text-slate-900 border-slate-200/80 hover:bg-[#EBF2FA]/60 hover:border-[#0B2D5C]/30',
    };
    $iconClass = match ($variant) {
        'forest' => 'bg-[#FBBF24] text-[#0B2D5C]',
        'lime' => 'bg-[#0B2D5C] text-[#FBBF24]',
        default => 'bg-white text-[#0B2D5C] border border-slate-200/80',
    };
    $subClass = $variant === 'forest' ? 'text-[#B8CFE8]' : 'text-slate-500';
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => "group p-3.5 rounded-2xl border flex items-center justify-between gap-3 transition-all duration-150 hover-lift {$boxClass}"]) }}>
    <div class="flex items-center gap-3 min-w-0">
        @isset($icon)
            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $iconClass }}">
                {{ $icon }}
            </div>
        @endisset
        <div class="min-w-0">
            <p class="text-xs font-extrabold tracking-tight truncate">{{ $title }}</p>
            @if($subtitle)
                <p class="text-[11px] truncate mt-0.5 {{ $subClass }}">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    <svg class="w-4 h-4 shrink-0 opacity-60 group-hover:opacity-100 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.3">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
    </svg>
</a>
