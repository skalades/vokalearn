@props([
    'label' => null,
    'value' => 0,
    'max' => 100,
    'suffix' => '%',
    'color' => 'forest',
    'showValue' => true,
    'height' => 'h-2',
])

@php
    $pct = $max > 0 ? min(100, max(0, round(($value / $max) * 100, 1))) : 0;
    $fillClass = match ($color) {
        'lime' => 'bg-[#F59E0B]',
        'emerald' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'blue' => 'bg-sky-500',
        'teal' => 'bg-teal-500',
        'indigo' => 'bg-indigo-500',
        default => 'bg-[#0B2D5C]',
    };
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if($label || $showValue)
        <div class="flex items-center justify-between gap-2 text-xs">
            @if($label)
                <span class="font-semibold text-slate-700 truncate">{{ $label }}</span>
            @endif
            @if($showValue)
                <span class="font-mono font-bold text-[#0B2D5C] shrink-0 tabular-nums">
                    @if($suffix === '%' && $max == 100)
                        {{ $pct }}%
                    @else
                        {{ $value }} / {{ $max }}{{ $suffix !== '%' ? ' ' . $suffix : '' }}
                    @endif
                </span>
            @endif
        </div>
    @endif
    <div class="w-full {{ $height }} rounded-full bg-slate-100 overflow-hidden">
        <div class="{{ $height }} rounded-full transition-all duration-500 {{ $fillClass }}" style="width: {{ $pct }}%"></div>
    </div>
</div>
