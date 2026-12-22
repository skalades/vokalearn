@props([
    'id',
    'name',
    'label' => null,
    'hint' => null,
    'accept' => null,
    'capture' => null,
    'compress' => false,
    'buttonText' => 'Pilih Berkas',
    'emptyText' => 'Belum ada berkas dipilih',
    'buttonVariant' => 'forest',
    'multiple' => false,
])

@php
    $btnClasses = match ($buttonVariant) {
        'lime' => 'bg-[#FBBF24] text-[#0B2D5C] hover:bg-[#F59E0B]',
        'secondary' => 'bg-white text-[#0B2D5C] border border-[#647894] hover:bg-[#F3F6FB]',
        default => 'bg-[#0B2D5C] text-[#FBBF24] hover:bg-[#15488A]',
    };
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }} data-voka-file-picker data-empty-text="{{ $emptyText }}">
    @if($label)
        <label for="{{ $id }}" class="block text-xs font-bold text-[#0B2D5C]">{{ $label }}</label>
    @endif

    <label for="{{ $id }}"
           class="group flex items-center justify-between gap-3 w-full min-h-[44px] rounded-xl border border-dashed border-[#647894] bg-[#F3F6FB] hover:bg-[#EBF2FA]/70 hover:border-[#0B2D5C] focus-within:ring-2 focus-within:ring-[#0B2D5C] focus-within:border-[#0B2D5C] p-2 transition-colors cursor-pointer">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="px-3 py-1.5 rounded-lg text-xs font-extrabold shrink-0 transition-colors {{ $btnClasses }}">
                {{ $buttonText }}
            </span>
            <span id="{{ $id }}-filename" data-file-picker-label class="text-xs font-medium text-slate-600 truncate">
                {{ $emptyText }}
            </span>
            <span data-file-picker-meta class="text-xs font-mono text-slate-600 shrink-0"></span>
        </div>
        <svg width="16" height="16" class="w-4 h-4 text-slate-600 group-hover:text-[#0B2D5C] shrink-0 mr-1 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
        </svg>
        <input
            type="file"
            id="{{ $id }}"
            name="{{ $name }}"
            @if($accept) accept="{{ $accept }}" @endif
            @if($capture) capture="{{ $capture }}" @endif
            @if($multiple) multiple @endif
            @if($compress) data-compress-image @endif
            class="sr-only"
        >
    </label>

    @if($hint)
        <p class="text-xs text-slate-600">{{ $hint }}</p>
    @endif
</div>
