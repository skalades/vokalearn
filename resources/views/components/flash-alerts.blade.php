@props([
    'spacingClass' => 'mb-5',
    'paddingClass' => 'px-4 py-3',
])

@if(session('success'))
    <div role="status" x-data="{ open: true }" x-show="open" class="{{ $spacingClass }} {{ $paddingClass }} rounded-xl bg-emerald-50 border border-emerald-700 text-emerald-950 text-xs font-bold flex items-center justify-between gap-2.5 shadow-2xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <svg width="16" height="16" class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" @click="open = false" aria-label="Tutup notifikasi sukses" class="min-w-[44px] min-h-[44px] -my-2 -mr-2 inline-flex items-center justify-center rounded-xl text-emerald-800 hover:text-emerald-950 hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 cursor-pointer shrink-0">
            <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
@endif
@if(session('info'))
    <div role="status" x-data="{ open: true }" x-show="open" class="{{ $spacingClass }} {{ $paddingClass }} rounded-xl bg-sky-50 border border-sky-700 text-sky-950 text-xs font-bold flex items-center justify-between gap-2.5 shadow-2xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <svg width="16" height="16" class="w-4 h-4 text-sky-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('info') }}</span>
        </div>
        <button type="button" @click="open = false" aria-label="Tutup notifikasi informasi" class="min-w-[44px] min-h-[44px] -my-2 -mr-2 inline-flex items-center justify-center rounded-xl text-sky-800 hover:text-sky-950 hover:bg-sky-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-800 cursor-pointer shrink-0">
            <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
@endif
@if(session('error') || $errors->any())
    <div role="alert" x-data="{ open: true }" x-show="open" class="{{ $spacingClass }} {{ $paddingClass }} rounded-xl bg-rose-50 border border-rose-600 text-rose-900 text-xs font-bold flex items-center justify-between gap-2.5 shadow-2xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <svg width="16" height="16" class="w-4 h-4 text-rose-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') ?? $errors->first() }}</span>
        </div>
        <button type="button" @click="open = false" aria-label="Tutup notifikasi galat" class="min-w-[44px] min-h-[44px] -my-2 -mr-2 inline-flex items-center justify-center rounded-xl text-rose-800 hover:text-rose-950 hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-800 cursor-pointer shrink-0">
            <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
@endif
