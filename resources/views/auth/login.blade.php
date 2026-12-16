<x-guest-layout title="Masuk | VokaLearn LMS SMK" :bare="true">
    <div class="min-h-dvh grid grid-cols-1 lg:grid-cols-[1.06fr_0.94fr] bg-[#F3F6FB]">
        <div class="order-1 lg:order-2 flex flex-col lg:sticky lg:top-0 lg:min-h-dvh lg:self-start bg-[#F3F6FB]">
            <header class="w-full max-w-[448px] sm:max-w-lg lg:max-w-none mx-auto px-5 pt-5 pb-2 sm:px-8 sm:pt-7 lg:px-10 lg:pt-6 lg:pb-0 flex items-center justify-between gap-3">
                <x-brand-mark theme="light" size="sm" class="lg:hidden" />
                <p class="hidden lg:block text-sm font-semibold text-slate-700">
                    Portal Autentikasi Sekolah
                </p>
                <span class="text-[13px] font-semibold text-slate-600 tabular-nums shrink-0">
                    v1.0.0
                </span>
            </header>

            <main id="main-content" tabindex="-1" class="flex-1 flex items-center justify-center px-5 py-5 sm:px-8 sm:py-8 lg:px-10 lg:py-4 focus:outline-none">
                @include('auth.partials._login-form')
            </main>

            @include('auth.partials._footer-verify')
        </div>

        @include('auth.partials._brand-panel', [
            'modules' => $modules ?? [],
            'demoAccounts' => $demoAccounts ?? [],
        ])
    </div>
</x-guest-layout>
