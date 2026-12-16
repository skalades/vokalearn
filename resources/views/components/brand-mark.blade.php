@props([
    'theme' => 'dark',
    'size' => 'md',
    'showSubtitle' => true,
    'logoPath' => null,
])

@php
    $resolvedLogo = null;
    $candidates = array_filter([
        $logoPath,
        'images/vokalearn-logo.svg',
        'images/vokalearn-logo.png',
    ]);

    foreach ($candidates as $candidate) {
        if (file_exists(public_path($candidate))) {
            $resolvedLogo = asset($candidate);
            break;
        }
    }

    $dimensions = match ($size) {
        'sm' => ['px' => 36, 'box' => 'w-9 h-9 rounded-xl text-sm', 'imgWrap' => 'w-9 h-9 rounded-xl p-0.5', 'title' => 'text-base', 'sub' => 'text-xs'],
        'lg' => ['px' => 52, 'box' => 'w-13 h-13 rounded-2xl text-lg', 'imgWrap' => 'w-13 h-13 rounded-2xl p-1', 'title' => 'text-xl', 'sub' => 'text-sm'],
        default => ['px' => 42, 'box' => 'w-10.5 h-10.5 rounded-xl text-base', 'imgWrap' => 'w-10.5 h-10.5 rounded-xl p-0.5', 'title' => 'text-lg', 'sub' => 'text-[13px]'],
    };

    $isDark = $theme === 'dark';
    $monogramClasses = $isDark
        ? 'bg-[#FBBF24] text-[#0B2D5C]'
        : 'bg-[#0B2D5C] text-[#FBBF24]';
    $logoFrameClasses = $isDark
        ? 'bg-white shadow-xs ring-1 ring-white/25'
        : 'bg-white shadow-2xs ring-1 ring-[#0B2D5C]/12';
    $titleClasses = $isDark ? 'text-white' : 'text-[#0B2D5C]';
    $subtitleClasses = $isDark ? 'text-[#FBBF24]' : 'text-slate-600';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    @if($resolvedLogo)
        <div class="shrink-0 flex items-center justify-center {{ $dimensions['imgWrap'] }} {{ $logoFrameClasses }}">
            <img
                src="{{ $resolvedLogo }}"
                alt="Lambang VokaLearn SMK"
                width="{{ $dimensions['px'] }}"
                height="{{ $dimensions['px'] }}"
                fetchpriority="high"
                class="w-full h-full object-contain"
            >
        </div>
    @else
        <div
            aria-hidden="true"
            class="{{ $dimensions['box'] }} {{ $monogramClasses }} font-black font-space flex items-center justify-center shrink-0 tracking-tight select-none"
        >
            VL
        </div>
    @endif

    <div class="min-w-0">
        <p class="{{ $dimensions['title'] }} {{ $titleClasses }} font-extrabold font-space tracking-tight leading-tight truncate">
            VokaLearn
        </p>
        @if($showSubtitle)
            <p class="{{ $dimensions['sub'] }} {{ $subtitleClasses }} font-semibold leading-snug truncate">
                LMS SMK Multi-Sekolah
            </p>
        @endif
    </div>
</div>
