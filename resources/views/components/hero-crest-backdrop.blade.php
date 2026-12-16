@props([
    'variant' => 'full',
])

@php
    $isCompact = $variant === 'compact';
@endphp

{{-- Top 3-Segment Srimandata Crest Signature Strip (70% Gold, 22% Steel Sky, 8% Crest Crimson) --}}
<div aria-hidden="true" class="pointer-events-none absolute top-0 inset-x-0 h-1.5 flex overflow-hidden">
    <span class="vl-bar-segment vl-bar-segment--practice h-full w-[70%] bg-[#FBBF24]"></span>
    <span class="vl-bar-segment vl-bar-segment--theory h-full w-[22%] bg-[#7CA5D6]"></span>
    <span class="vl-bar-segment h-full w-[8%] bg-[#DC2626]"></span>
</div>

{{-- Architectural Topographic & Srimandata Compass Contour Artwork (GPU-composited, pointer-reactive, finite draw) --}}
<div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden select-none">
    <svg
        width="{{ $isCompact ? '320' : '420' }}"
        height="{{ $isCompact ? '220' : '300' }}"
        viewBox="0 0 420 300"
        fill="none"
        class="vl-hero-layer-outer absolute -right-14 {{ $isCompact ? '-top-12 w-[260px] sm:w-[320px] opacity-80' : '-top-10 w-[290px] sm:w-[370px] lg:w-[420px] opacity-95' }} h-auto"
    >
        <circle cx="310" cy="128" r="146" fill="#123E7A" fill-opacity="0.45" />
        <circle cx="310" cy="128" r="102" fill="#071E3D" fill-opacity="0.52" />

        <circle
            cx="310"
            cy="128"
            r="146"
            pathLength="100"
            stroke="#7CA5D6"
            stroke-opacity="0.28"
            stroke-width="1.25"
            stroke-dasharray="100"
            class="vl-svg-draw"
        />
        <circle
            cx="310"
            cy="128"
            r="122"
            stroke="#7CA5D6"
            stroke-opacity="0.24"
            stroke-width="1"
            stroke-dasharray="6 8"
        />

        <path
            d="M150 128H204M310 12V54M310 202V248M382 128H416"
            pathLength="100"
            stroke="#7CA5D6"
            stroke-opacity="0.28"
            stroke-width="1.2"
            stroke-linecap="round"
            stroke-dasharray="100"
            class="vl-svg-draw vl-svg-draw--d1"
        />
        <path
            d="M212 48L238 74M382 182L404 204M212 208L238 182"
            pathLength="100"
            stroke="#FBBF24"
            stroke-opacity="0.28"
            stroke-width="1.2"
            stroke-linecap="round"
            stroke-dasharray="100"
            class="vl-svg-draw vl-svg-draw--d2"
        />
    </svg>

    <svg
        width="{{ $isCompact ? '240' : '320' }}"
        height="{{ $isCompact ? '180' : '240' }}"
        viewBox="0 0 320 240"
        fill="none"
        class="vl-hero-layer-inner absolute -right-6 {{ $isCompact ? '-top-6 w-[190px] sm:w-[230px]' : '-top-2 w-[210px] sm:w-[270px] lg:w-[310px]' }} h-auto"
    >
        <path
            d="M126 112A96 96 0 0 1 286 44"
            pathLength="100"
            stroke="#FBBF24"
            stroke-opacity="0.5"
            stroke-width="2"
            stroke-linecap="round"
            stroke-dasharray="100"
            class="vl-svg-draw vl-svg-draw--d1"
        />
        <path
            d="M154 166A74 74 0 0 0 282 154"
            pathLength="100"
            stroke="#7CA5D6"
            stroke-opacity="0.38"
            stroke-width="1.5"
            stroke-linecap="round"
            stroke-dasharray="100"
            class="vl-svg-draw vl-svg-draw--d2"
        />
        <circle cx="126" cy="112" r="3.5" fill="#FBBF24" fill-opacity="0.82" />
        <circle cx="222" cy="18" r="2.75" fill="#7CA5D6" fill-opacity="0.7" />
        <circle cx="154" cy="166" r="3" fill="#DC2626" fill-opacity="0.82" />
    </svg>
</div>
