@props([
    'title' => '',
    'value' => 0,
    'subtitle' => null,
    'color' => 'forest',
    'badge' => null,
    'badgeVariant' => 'neutral',
    'iconName' => null,
    'href' => null,
    'interactive' => false,
    'compactMobile' => false,
    'textValue' => false,
    'valueId' => null,
    'subtitleId' => null,
    'dotId' => null,
    'progress' => null,
])

@php
    $colorMap = [
        'forest' => 'bg-[#0B2D5C]/10 text-[#0B2D5C] border-[#0B2D5C]/20',
        'lime' => 'bg-[#EBF2FA] text-[#0B2D5C] border-[#B9D3EE]',
        'indigo' => 'bg-indigo-50 text-indigo-600 border-indigo-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
        'amber' => 'bg-amber-50 text-amber-600 border-amber-100',
        'rose' => 'bg-rose-50 text-rose-600 border-rose-100',
        'blue' => 'bg-sky-50 text-sky-600 border-sky-100',
        'teal' => 'bg-teal-50 text-teal-600 border-teal-100',
    ];
    $barColorMap = [
        'forest' => 'bg-[#0B2D5C]',
        'lime' => 'bg-[#D97706]',
        'indigo' => 'bg-indigo-500',
        'emerald' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'blue' => 'bg-sky-500',
        'teal' => 'bg-teal-500',
    ];
    $iconBox = $colorMap[$color] ?? $colorMap['forest'];
    $barColor = $barColorMap[$color] ?? $barColorMap['forest'];
    $hasCustomIcon = isset($icon) && trim($icon) !== '';
    $isInteractive = (bool) ($href || $interactive);
    $tag = $href ? 'a' : ($interactive ? 'button' : 'div');
    $progressVal = is_numeric($progress) ? max(0, min(100, (float) $progress)) : null;

    $cardPadding = $compactMobile ? 'p-3.5 sm:p-5' : 'p-4 sm:p-5';
    $titleSize = $compactMobile ? 'text-xs' : 'text-[13px]';
    $valueSize = $textValue
        ? ($compactMobile ? 'text-sm sm:text-base' : 'text-sm sm:text-lg')
        : ($compactMobile ? 'text-xl sm:text-[28px]' : 'text-2xl sm:text-[28px]');
    $subtitleSize = $compactMobile ? 'mt-1 sm:mt-1.5 text-xs' : 'mt-1.5 text-xs';
    $iconWrapSize = $compactMobile ? 'w-9 h-9 sm:w-10 sm:h-10' : 'w-10 h-10';
    $iconSvgSize = $compactMobile ? 'w-4 h-4 sm:w-5 sm:h-5' : 'w-5 h-5';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @elseif($interactive) type="button" @endif
    {{ $attributes->merge(['class' => "vl-tile group block w-full text-left bg-white rounded-2xl border border-slate-300/80 {$cardPadding} shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] " . ($isInteractive ? 'hover:border-[#0B2D5C]/50 hover:shadow-md hover:shadow-[#0B2D5C]/6 min-h-[44px]' : '')]) }}
>
    <div class="flex items-start justify-between gap-2.5 sm:gap-3">
        <div class="min-w-0 flex-1">
            <p class="{{ $titleSize }} font-bold text-slate-600 line-clamp-2 leading-snug">{{ $title }}</p>
            <div class="mt-1 sm:mt-1.5 flex items-baseline gap-1.5 sm:gap-2">
                <p @if($valueId) id="{{ $valueId }}" @endif class="{{ $valueSize }} font-extrabold font-space text-[#0B2D5C] tracking-tight tabular-nums leading-tight">{{ $value }}</p>
                @if($isInteractive)
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-600 group-hover:text-[#0B2D5C] group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                @endif
            </div>
            @if($subtitle)
                <p @if($subtitleId) id="{{ $subtitleId }}" @endif class="{{ $subtitleSize }} text-slate-600 font-medium line-clamp-2 leading-snug">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="flex flex-col items-end gap-2 shrink-0">
            @if($hasCustomIcon)
                <div class="vl-tile-icon relative {{ $iconWrapSize }} rounded-xl border flex items-center justify-center {{ $iconBox }}">
                    {{ $icon }}
                    @if($dotId)
                        <span id="{{ $dotId }}" aria-hidden="true" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-500 ring-2 ring-white"></span>
                    @endif
                </div>
            @elseif($iconName)
                <div class="vl-tile-icon relative {{ $iconWrapSize }} rounded-xl border flex items-center justify-center {{ $iconBox }}">
                    @switch($iconName)
                        @case('building')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            @break
                        @case('users')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            @break
                        @case('academic-cap')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                            @break
                        @case('book')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            @break
                        @case('layers')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            @break
                        @case('clipboard')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            @break
                        @case('check-circle')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @break
                        @case('alert')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            @break
                        @case('chart')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            @break
                        @case('award')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path stroke-linecap="round" stroke-linejoin="round" d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                            @break
                        @case('clock')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @break
                        @case('shield')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            @break
                        @case('map-pin')
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s7-5.5 7-12a7 7 0 1 0-14 0c0 6.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            @break
                        @default
                            <svg width="20" height="20" class="{{ $iconSvgSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    @endswitch
                    @if($dotId)
                        <span id="{{ $dotId }}" aria-hidden="true" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-500 ring-2 ring-white"></span>
                    @endif
                </div>
            @endif
            @if($badge)
                <x-badge :variant="$badgeVariant" size="xs">{{ $badge }}</x-badge>
            @endif
        </div>
    </div>

    @if(!is_null($progressVal))
        <div class="mt-2.5 sm:mt-3 pt-2 sm:pt-2.5 border-t border-slate-100">
            <div class="h-1.5 w-full rounded-md bg-slate-200 overflow-hidden">
                <div class="vl-progress-fill h-full rounded-md {{ $barColor }}" style="width: {{ $progressVal }}%"></div>
            </div>
        </div>
    @endif
</{{ $tag }}>
