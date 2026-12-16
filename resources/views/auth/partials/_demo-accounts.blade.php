@php
    $demoAccounts = $demoAccounts ?? [];
@endphp

@if(count($demoAccounts) > 0)
    <div class="pt-4 border-t border-white/15">
        <button
            type="button"
            id="demo-drawer-toggle"
            aria-expanded="false"
            aria-controls="demo-drawer-panel"
            class="group w-full min-h-[44px] flex items-center justify-between gap-3 text-left rounded-xl px-3 py-2 -mx-3 touch-manipulation hover:bg-white/[0.06] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]"
        >
            <span class="inline-flex items-center gap-2 text-xs font-bold text-[#DAE7F7] group-hover:text-white">
                <span>Akun Demo Lokal ({{ count($demoAccounts) }} peran)</span>
                <span class="text-[#7CA5D6]" aria-hidden="true">&bull;</span>
                <span class="font-semibold text-[#FBBF24]">Isi cepat</span>
            </span>
            <svg
                id="demo-drawer-chevron"
                width="16"
                height="16"
                class="vl-module-chevron w-4 h-4 text-[#C4D8F0] group-hover:text-[#FBBF24] shrink-0"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
        </button>

        <div id="demo-drawer-panel" hidden class="vl-panel-enter pt-2.5">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih akun demo lokal">
                @foreach($demoAccounts as $account)
                    <button
                        type="button"
                        data-demo-email="{{ $account['email'] }}"
                        data-demo-role="{{ $account['role'] }}"
                        data-demo-module="{{ $account['target_module'] ?? 0 }}"
                        aria-pressed="false"
                        class="vl-demo-btn min-h-[44px] px-3 py-2 touch-manipulation rounded-xl bg-[#071E3D] border border-[#7CA5D6]/60 hover:border-[#FBBF24] hover:bg-[#123E7A] text-xs font-bold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] aria-pressed:border-[#FBBF24] aria-pressed:bg-[#FBBF24] aria-pressed:text-[#0B2D5C]"
                    >
                        {{ $account['role'] }}
                    </button>
                @endforeach
            </div>
            <p id="demo-fill-status" aria-live="polite" class="mt-2 text-xs font-medium text-[#FBBF24] empty:hidden"></p>
        </div>
    </div>
@endif
