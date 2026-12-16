@props([
    'title',
    'subtitle' => null,
    'backHref' => null,
    'backLabel' => 'Kembali',
    'bleed' => true,
    'compact' => false,
    'showMobileLogout' => false,
])

@php
    $containerRadius = $bleed ? 'rounded-b-2xl sm:rounded-2xl' : 'rounded-2xl';
    $containerPadding = $compact
        ? 'px-4 py-4 sm:px-6 sm:py-5'
        : 'px-4 pt-4 pb-5 sm:px-6 sm:py-6 lg:px-8 lg:py-6';
@endphp

<section aria-label="{{ $title }}" {{ $attributes->merge(['class' => "vl-stu-enter relative bg-[#0B2D5C] {$containerRadius} {$containerPadding} text-white shadow-md shadow-[#0B2D5C]/12 overflow-hidden"]) }}>
    <x-hero-crest-backdrop variant="compact" />

    <div class="relative z-10 space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if($backHref)
                    <a href="{{ $backHref }}"
                       aria-label="{{ $backLabel }}"
                       class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 hover:bg-white/20 active:scale-95 border border-white/20 flex items-center justify-center text-white transition-all shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </a>
                @endif
                <div class="min-w-0">
                    <h1 class="text-[clamp(1.2rem,2.4vw,1.65rem)] font-extrabold font-space tracking-tight text-white leading-snug truncate">
                        {{ $title }}
                    </h1>
                    @if($subtitle)
                        <p class="text-[13px] sm:text-sm text-[#C4D8F0] font-medium leading-snug truncate mt-0.5">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @isset($right)
                    {{ $right }}
                @endisset

                @if($showMobileLogout && !$backHref)
                    <form action="{{ route('logout') }}" method="POST" class="lg:hidden shrink-0">
                        @csrf
                        <button type="submit" aria-label="Keluar dari VokaLearn" title="Keluar"
                                class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-xl bg-white/10 hover:bg-white/20 active:scale-95 border border-white/20 flex items-center justify-center text-white transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <path d="m16 17 5-5-5-5M21 12H9"/>
                            </svg>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if(trim($slot) !== '')
            <div>
                {{ $slot }}
            </div>
        @endif
    </div>
</section>
