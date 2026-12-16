@php
    $modules = $modules ?? [];
    $demoAccounts = $demoAccounts ?? [];
@endphp

<aside
    aria-label="Identitas dan Cakupan Platform VokaLearn"
    class="relative overflow-hidden order-2 lg:order-1 bg-[#0B2D5C] text-white px-5 py-8 sm:px-8 sm:py-10 lg:px-12 lg:py-10 flex flex-col justify-between"
>
    <x-hero-crest-backdrop variant="full" />

    <div class="relative z-10 w-full max-w-lg mx-auto lg:max-w-lg lg:mx-0 flex flex-col justify-between flex-1 gap-10">
        <div class="hidden lg:block">
            <x-brand-mark theme="dark" size="lg" />
        </div>

        <div class="vl-animate-enter my-auto space-y-7">
            <div>
                <h2 class="text-[clamp(1.5rem,1.2rem+1.25vw,2.2rem)] font-extrabold font-space leading-[1.18] tracking-tight text-white text-balance">
                    Ruang belajar dan administrasi akademik SMK dalam satu portal.
                </h2>
                <p class="mt-3 text-sm text-[#DAE7F7] leading-relaxed max-w-[46ch]">
                    Terhubung untuk siswa, guru, wali kelas, orang tua, dan pengelola sekolah.
                </p>
            </div>

            {{-- Clean Hairline SMK 30:70 Proportion Motif (No Heavy Box Wrapper) --}}
            <div class="space-y-2 max-w-md">
                <div class="flex items-baseline justify-between gap-2 text-xs">
                    <span class="font-semibold text-[#C4D8F0]">Kurikulum SMK</span>
                    <span class="font-space font-bold text-[#FBBF24] tabular-nums">30% Teori / 70% Praktik</span>
                </div>
                <div
                    class="flex h-2 w-full gap-1.5"
                    role="img"
                    aria-label="Proporsi kurikulum SMK: 30 persen teori dan 70 persen praktik kejuruan"
                >
                    <span class="vl-bar-segment vl-bar-segment--theory h-full w-[30%] rounded-xs bg-[#7CA5D6]"></span>
                    <span class="vl-bar-segment vl-bar-segment--practice h-full w-[70%] rounded-xs bg-[#FBBF24]"></span>
                </div>
            </div>

            @include('auth.partials._interactive-modules', ['modules' => $modules])
        </div>

        @env('local')
            @include('auth.partials._demo-accounts', ['demoAccounts' => $demoAccounts])
        @endenv
    </div>
</aside>
