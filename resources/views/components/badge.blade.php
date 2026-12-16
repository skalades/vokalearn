@props([
    'variant' => 'neutral',
    'dot' => true,
    'size' => 'md',
    'pulse' => null,
])

@php
    $normalized = strtolower(str_replace([' ', '-'], '_', $variant));
    $shouldPulse = $pulse ?? in_array($normalized, ['pending', 'menunggu', 'proses', 'perlu_remedial', 'in_progress'], true);

    $colorClasses = match ($normalized) {
        'forest' => 'bg-forest text-lime-accent border-[#1D4E89]',
        'lime' => 'bg-[#EBF2FA] text-forest border-[#B9D3EE]',
        'success', 'hadir', 'hadir_penuh', 'approved', 'aktif', 'active', 'tuntas', 'locked', 'lulus', 'kompeten', 'sangat_kompeten' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'warning', 'terlambat', 'pending', 'menunggu', 'proses', 'submitted', 'sedang_remedial', 'tidak_checkout', 'revision' => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'danger', 'alfa', 'bolos_mapel', 'rejected', 'nonaktif', 'inactive', 'perlu_remedial', 'tinggal_kelas' => 'bg-rose-50 text-rose-700 border-rose-200/80',
        'info', 'izin', 'dispen', 'naik_kelas' => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'purple', 'sakit' => 'bg-purple-50 text-purple-700 border-purple-200/80',
        'teal', 'sedang_pkl', 'praktik' => 'bg-teal-50 text-teal-700 border-teal-200/80',
        'indigo', 'teori' => 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
        'draft' => 'bg-slate-100 text-slate-600 border-slate-200/90',
        default => 'bg-cream-bg text-forest border-slate-200/80',
    };

    $dotColors = match ($normalized) {
        'forest' => 'bg-lime-accent',
        'lime' => 'bg-forest',
        'success', 'hadir', 'hadir_penuh', 'approved', 'aktif', 'active', 'tuntas', 'locked', 'lulus', 'kompeten', 'sangat_kompeten' => 'bg-emerald-500',
        'warning', 'terlambat', 'pending', 'menunggu', 'proses', 'submitted', 'sedang_remedial', 'tidak_checkout', 'revision' => 'bg-amber-500',
        'danger', 'alfa', 'bolos_mapel', 'rejected', 'nonaktif', 'inactive', 'perlu_remedial', 'tinggal_kelas' => 'bg-rose-500',
        'info', 'izin', 'dispen', 'naik_kelas' => 'bg-sky-500',
        'purple', 'sakit' => 'bg-purple-500',
        'teal', 'sedang_pkl', 'praktik' => 'bg-teal-500',
        'indigo', 'teori' => 'bg-indigo-500',
        'draft' => 'bg-slate-400',
        default => 'bg-slate-400',
    };

    $sizeClasses = match ($size) {
        'xs' => 'text-[10px] px-2 py-0.5 font-semibold',
        'sm' => 'text-[11px] px-2.5 py-0.5 font-bold',
        'lg' => 'text-xs px-3 py-1 font-bold',
        default => 'text-[11px] px-2.5 py-0.5 font-semibold',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-lg border shadow-2xs transition-colors duration-150 whitespace-nowrap shrink-0 {$colorClasses} {$sizeClasses}"]) }}>
    @if($dot)
        <span class="relative flex h-1.5 w-1.5 shrink-0" aria-hidden="true">
            <span class="relative inline-flex rounded-full h-1.5 w-1.5 {{ $dotColors }}"></span>
        </span>
    @endif
    <span>{{ $slot }}</span>
</span>
