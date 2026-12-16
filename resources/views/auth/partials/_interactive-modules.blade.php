@php
    $modules = $modules ?? [];
@endphp

@if(count($modules) > 0)
    <div id="vl-pillar-spotlight" class="pt-5 border-t border-white/15 space-y-3.5">
        <div
            role="tablist"
            aria-label="Pilar Akademik VokaLearn"
            class="flex flex-wrap items-center gap-2"
        >
            @foreach($modules as $idx => $module)
                <button
                    type="button"
                    role="tab"
                    id="vl-pillar-tab-{{ $idx }}"
                    data-pillar-tab="{{ $idx }}"
                    aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    aria-controls="vl-pillar-panel-{{ $idx }}"
                    tabindex="{{ $idx === 0 ? '0' : '-1' }}"
                    class="min-h-[44px] px-3 py-2 rounded-xl text-xs font-bold touch-manipulation transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] {{ $idx === 0 ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'bg-[#071E3D]/85 text-[#DAE7F7] border border-[#7CA5D6]/45 hover:border-[#FBBF24]' }}"
                >
                    <span class="font-space font-extrabold tabular-nums mr-1">{{ $module['index'] }}</span>
                    <span>{{ $module['short_label'] ?? $module['title'] }}</span>
                </button>
            @endforeach
        </div>

        @foreach($modules as $idx => $module)
            <div
                role="tabpanel"
                id="vl-pillar-panel-{{ $idx }}"
                aria-labelledby="vl-pillar-tab-{{ $idx }}"
                data-pillar-panel="{{ $idx }}"
                @if($idx !== 0) hidden @endif
                class="vl-panel-enter min-h-[3.25rem]"
            >
                <p class="text-sm font-bold text-white leading-snug">
                    {{ $module['title'] }}
                </p>
                <p class="text-[13px] text-[#C4D8F0] leading-relaxed mt-0.5 max-w-[48ch]">
                    {{ $module['description'] }}
                </p>
            </div>
        @endforeach
    </div>
@endif
