@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'context' => null,
    'showClock' => true,
    'stackedActions' => false,
])

@php
    $user = auth()->user();
    $displayBadge = $badge ?? ($user?->roleLabel() ?? 'VokaLearn');
    $displayContext = $context ?? ($user?->school?->name ?? 'VokaLearn Multi-Tenant Platform');
    $tzIana = $user?->school?->timezone ?: 'Asia/Jakarta';
    $tzAbbr = $user?->school?->timezoneAbbreviation() ?? 'WIB';
@endphp

<div {{ $attributes->merge(['class' => 'relative z-10 bg-[#0B2D5C] rounded-2xl p-5 sm:p-6 lg:px-7 lg:py-6 text-white shadow-md shadow-[#0B2D5C]/12 mb-6 overflow-hidden']) }}>
    <x-hero-crest-backdrop variant="compact" />

    <div class="relative z-10 space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-white/15">
            <div class="flex items-center gap-2 flex-wrap min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-extrabold bg-[#FBBF24] text-[#0B2D5C]">
                    {{ $displayBadge }}
                </span>
                <span class="text-white/35" aria-hidden="true">&bull;</span>
                <span class="text-xs font-semibold text-[#DAE7F7] truncate">{{ $displayContext }}</span>
            </div>

            @if($showClock)
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-white/10 border border-white/15 text-xs font-mono font-bold text-[#FBBF24]"
                     x-data="{
                        time: '{{ now()->format('H:i') }}',
                        schoolTz: @js($tzIana),
                        init() {
                            const fmt = new Intl.DateTimeFormat('en-GB', { timeZone: this.schoolTz, hour: '2-digit', minute: '2-digit', hour12: false });
                            const update = () => { this.time = fmt.format(new Date()); };
                            update();
                            setInterval(update, 15000);
                        }
                     }">
                    <span class="text-[#DAE7F7] font-sans font-semibold">{{ now()->isoFormat('dddd, D MMM Y') }}</span>
                    <span class="text-white/30" aria-hidden="true">&bull;</span>
                    <span class="tabular-nums" x-text="time">{{ now()->format('H:i') }}</span>
                    <span class="text-[#DAE7F7] font-sans">{{ $tzAbbr }}</span>
                </div>
            @endif
        </div>

        <div class="{{ $stackedActions ? 'flex flex-col gap-3.5' : 'flex flex-col lg:flex-row lg:items-center justify-between gap-4' }}">
            <div class="min-w-0 flex-1">
                <h1 class="text-xl sm:text-2xl lg:text-[26px] font-extrabold font-space tracking-tight text-white leading-tight">{{ $title }}</h1>
                @if($subtitle)
                    <p class="text-xs sm:text-sm text-[#DAE7F7] mt-1 font-medium leading-relaxed max-w-2xl">{{ $subtitle }}</p>
                @endif
            </div>
            @if(trim($slot) !== '')
                <div class="flex flex-wrap items-center gap-2 {{ $stackedActions ? '' : 'lg:justify-end' }}">
                    {{ $slot }}
                </div>
            @endif
        </div>

        @isset($meta)
            <div class="pt-3 border-t border-white/15">
                {{ $meta }}
            </div>
        @endisset
    </div>
</div>
