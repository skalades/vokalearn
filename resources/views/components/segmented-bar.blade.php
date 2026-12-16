@props([
    'segments' => [],
    'emptyText' => 'Belum ada data hari ini',
])

@php
    $total = collect($segments)->sum('value');
@endphp

<div {{ $attributes->merge(['class' => 'space-y-2.5']) }}>
    @if($total > 0)
        <div class="h-3 w-full rounded-full bg-slate-100 overflow-hidden flex gap-0.5 p-0.5">
            @foreach($segments as $seg)
                @php
                    $val = (float) ($seg['value'] ?? 0);
                    $pct = $total > 0 ? round(($val / $total) * 100, 2) : 0;
                @endphp
                @if($val > 0)
                    <div
                        class="h-full rounded-full transition-all duration-500 {{ $seg['color'] ?? 'bg-[#0B2D5C]' }}"
                        style="width: {{ max($pct, 2) }}%"
                        title="{{ ($seg['label'] ?? '') . ': ' . $val . ' (' . round($pct) . '%)' }}"
                    ></div>
                @endif
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px]">
            @foreach($segments as $seg)
                @php
                    $val = (float) ($seg['value'] ?? 0);
                    $pct = $total > 0 ? round(($val / $total) * 100) : 0;
                @endphp
                <div class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full {{ $seg['color'] ?? 'bg-[#0B2D5C]' }} shrink-0"></span>
                    <span class="text-slate-600 font-medium">{{ $seg['label'] ?? '' }}:</span>
                    <span class="font-bold font-mono text-slate-900 tabular-nums">{{ $val }}</span>
                    <span class="text-slate-400">({{ $pct }}%)</span>
                </div>
            @endforeach
        </div>
    @else
        <div class="h-3 w-full rounded-full bg-slate-100"></div>
        <p class="text-[11px] text-slate-400 font-medium">{{ $emptyText }}</p>
    @endif
</div>
