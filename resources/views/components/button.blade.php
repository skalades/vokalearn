@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'primary', 'navy-gold' => 'bg-[#0B2D5C] hover:bg-[#15488A] active:bg-[#071E3D] text-[#FBBF24] font-extrabold shadow-xs shadow-[#0B2D5C]/25 border border-transparent',
        'lime', 'gold' => 'bg-[#FBBF24] hover:bg-[#F59E0B] active:bg-[#D97706] text-[#0B2D5C] font-extrabold shadow-xs shadow-black/15',
        'forest', 'navy' => 'bg-[#0B2D5C] hover:bg-[#15488A] active:bg-[#071E3D] text-white font-bold shadow-xs shadow-[#0B2D5C]/25',
        'secondary' => 'bg-white hover:bg-[#F3F6FB] text-[#0B2D5C] border border-[#647894] shadow-2xs font-bold',
        'danger' => 'bg-rose-600 hover:bg-rose-700 text-white shadow-xs font-bold',
        'danger-outline' => 'bg-white hover:bg-rose-50 text-rose-700 border border-rose-600 font-bold',
        'success' => 'bg-emerald-700 hover:bg-emerald-800 text-white shadow-xs font-bold',
        'gold-outline' => 'bg-white/10 hover:bg-white/20 text-[#FBBF24] border border-[#FBBF24] font-extrabold shadow-xs',
        'ghost' => 'bg-transparent hover:bg-[#F3F6FB] text-[#0B2D5C] font-bold',
        'outline' => 'bg-transparent hover:bg-[#EBF2FA] text-[#0B2D5C] border border-[#0B2D5C]/30 font-bold',
        default => 'bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] font-extrabold',
    };

    $sizeClasses = match ($size) {
        'xs' => 'text-[11px] px-2.5 py-1 rounded-lg gap-1.5',
        'sm' => 'text-xs px-3 py-1.5 rounded-xl gap-1.5',
        'lg' => 'text-sm px-5 py-3 min-h-[44px] rounded-xl gap-2',
        default => 'text-xs px-4 py-2 rounded-xl gap-2',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => "inline-flex items-center justify-center tracking-tight transition-all duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer {$variantClasses} {$sizeClasses}"]) }}
>
    {{ $slot }}
</button>
