@props([
    'tabs' => [],
    'model' => 'activeTab',
    'label' => 'Navigasi Bagian',
    'sticky' => false,
    'mobileOnly' => true,
])

@php
    $countCols = match (count($tabs)) {
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        4 => 'grid-cols-2 sm:grid-cols-4',
        5 => 'grid-cols-3 sm:grid-cols-5',
        default => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6',
    };
    $visibilityClass = $mobileOnly ? 'lg:hidden' : '';
    $stickyClass = $sticky ? 'sticky top-2 lg:top-[68px] z-20' : '';
    $tabIds = array_values(array_map(fn ($t) => $t['id'], $tabs));
@endphp

<div {{ $attributes->merge(['class' => trim("{$visibilityClass} {$stickyClass} grid {$countCols} gap-1.5 p-1.5 rounded-2xl bg-white border border-slate-300/80 shadow-xs")]) }}
     role="tablist"
     aria-label="{{ $label }}"
     @keydown.arrow-right.prevent="(() => {
        const ids = @js($tabIds);
        const next = ids[(ids.indexOf({{ $model }}) + 1) % ids.length];
        {{ $model }} = next;
        $nextTick(() => $el.querySelector(`[data-tab-id='${next}']`)?.focus());
     })()"
     @keydown.arrow-left.prevent="(() => {
        const ids = @js($tabIds);
        const prev = ids[(ids.indexOf({{ $model }}) - 1 + ids.length) % ids.length];
        {{ $model }} = prev;
        $nextTick(() => $el.querySelector(`[data-tab-id='${prev}']`)?.focus());
     })()"
     @keydown.home.prevent="(() => {
        const ids = @js($tabIds);
        {{ $model }} = ids[0];
        $nextTick(() => $el.querySelector(`[data-tab-id='${ids[0]}']`)?.focus());
     })()"
     @keydown.end.prevent="(() => {
        const ids = @js($tabIds);
        const last = ids[ids.length - 1];
        {{ $model }} = last;
        $nextTick(() => $el.querySelector(`[data-tab-id='${last}']`)?.focus());
     })()">
    @foreach($tabs as $tab)
        @php
            $tabId = $tab['id'];
            $tabLabel = $tab['label'];
            $tabCount = $tab['count'] ?? null;
            $tabDot = $tab['dot'] ?? null;
        @endphp
        <button
            type="button"
            role="tab"
            data-tab-id="{{ $tabId }}"
            :aria-selected="({{ $model }} === '{{ $tabId }}').toString()"
            :tabindex="{{ $model }} === '{{ $tabId }}' ? 0 : -1"
            @click="{{ $model }} = '{{ $tabId }}'"
            :class="{{ $model }} === '{{ $tabId }}'
                ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs'
                : 'text-slate-700 hover:bg-[#F3F6FB] hover:text-[#0B2D5C]'"
            class="min-h-[44px] px-2.5 py-2 rounded-xl text-xs sm:text-[13px] font-extrabold transition-all duration-150 active:scale-[0.98] flex items-center justify-center gap-1.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
        >
            @if($tabDot)
                <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $tabDot }}" aria-hidden="true"></span>
            @endif
            <span class="truncate">{{ $tabLabel }}</span>
            @if(!is_null($tabCount))
                <span class="px-1.5 py-0.5 rounded-md text-[11px] font-bold tabular-nums shrink-0"
                      :class="{{ $model }} === '{{ $tabId }}' ? 'bg-white/15 text-white' : 'bg-[#F3F6FB] text-slate-700'">
                    {{ $tabCount }}
                </span>
            @endif
        </button>
    @endforeach
</div>
