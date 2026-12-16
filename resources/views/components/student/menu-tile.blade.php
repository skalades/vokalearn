@props([
    'href' => null,
    'title',
    'subtitle' => null,
    'badge' => null,
    'featured' => false,
    'progress' => null,
])

@php
    $tag = $href ? 'a' : 'button';
    $badgeCount = is_numeric($badge) ? (int) $badge : 0;
    $hasAttention = $badgeCount > 0;
    $progressVal = is_numeric($progress) ? max(0, min(100, (int) $progress)) : null;

    $surfaceClasses = $hasAttention
        ? 'bg-[#FEF9E7] border-[#0B2D5C]/45'
        : 'bg-white border-slate-300/80 hover:border-[#0B2D5C]/55';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @else type="button" @endif
    {{ $attributes->merge([
        'class' => "vl-tile group relative {$surfaceClasses} rounded-2xl border p-3.5 sm:p-4 text-left flex flex-col justify-between gap-3 hover:shadow-md hover:shadow-[#0B2D5C]/8 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] " . ($featured ? 'min-h-[124px]' : 'min-h-[108px]')
    ]) }}
>
    <div class="flex items-start justify-between gap-2">
        <div class="vl-tile-icon w-10 h-10 sm:w-11 sm:h-11 rounded-xl {{ $hasAttention ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'bg-[#E6EEF8] text-[#0B2D5C] group-hover:bg-[#FBBF24]' }} flex items-center justify-center shrink-0">
            {{ $icon }}
        </div>

        @if($hasAttention)
            <span aria-hidden="true" class="min-w-[24px] h-6 px-2 rounded-lg bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold font-space flex items-center justify-center tabular-nums">
                {{ $badgeCount }}
            </span>
        @endif
    </div>

    <div class="min-w-0 space-y-1.5">
        <div>
            <p class="text-sm font-extrabold font-space text-[#0B2D5C] leading-snug truncate">
                {{ $title }}
            </p>
            @if($subtitle)
                <p class="text-xs text-slate-600 font-medium leading-snug mt-0.5 line-clamp-2">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @if(!is_null($progressVal))
            <div class="h-1.5 w-full rounded-md bg-slate-200 overflow-hidden" aria-hidden="true">
                <div class="vl-progress-fill h-full rounded-md bg-[#0B2D5C]" style="width: {{ $progressVal }}%"></div>
            </div>
        @endif

        @if($hasAttention)
            <span class="sr-only"> ({{ $badgeCount }} perlu perhatian)</span>
        @endif
    </div>
</{{ $tag }}>
