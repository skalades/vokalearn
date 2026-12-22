@props([
    'title' => null,
    'subtitle' => null,
    'noPadding' => false,
    'accent' => null,
])

@php
    $accentBorder = match ($accent) {
        'forest' => 'border-t-2 border-t-[#0B2D5C]',
        'lime' => 'border-t-2 border-t-[#F59E0B]',
        'rose' => 'border-t-2 border-t-rose-500',
        'amber' => 'border-t-2 border-t-amber-500',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => "bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden {$accentBorder}"]) }}>
    @if($title || isset($headerActions) || isset($header))
        <div class="px-4 py-3.5 sm:px-5 sm:py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            @isset($header)
                {{ $header }}
            @else
                <div class="flex items-center gap-2.5 min-w-0">
                    @isset($headerIcon)
                        <div class="w-8 h-8 rounded-xl bg-[#EBF2FA] text-[#0B2D5C] border border-[#B9D3EE] flex items-center justify-center shrink-0">
                            {{ $headerIcon }}
                        </div>
                    @endisset
                    <div class="min-w-0">
                        @if($title)
                            <h3 class="text-sm font-extrabold font-space text-slate-900 tracking-tight line-clamp-2 leading-snug">{{ $title }}</h3>
                        @endif
                        @if($subtitle)
                            <p class="text-xs text-slate-600 mt-0.5 font-medium leading-relaxed">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>
                @isset($headerActions)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $headerActions }}</div>
                @endisset
            @endisset
        </div>
    @endif

    <div class="{{ $noPadding ? '' : 'p-4 sm:p-5' }} min-w-0">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-4 py-3 sm:px-5 bg-slate-50/70 border-t border-slate-100 text-xs text-slate-500">
            {{ $footer }}
        </div>
    @endisset
</div>
