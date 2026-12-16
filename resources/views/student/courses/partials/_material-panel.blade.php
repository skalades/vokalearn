{{-- Single Focused Material View --}}
@php
    $done = in_array($mat->id, $completedMaterialIds, true);
    $embedUrl = $mat->embedVideoUrl();
    $itemKey = 'mat-' . $mat->id;
@endphp

<div x-show="activeItems[{{ $mod->id }}] === '{{ $itemKey }}'"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1.5"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="rounded-2xl {{ $done ? 'bg-emerald-50/50 border-emerald-700/35' : 'bg-[#F8FAF6] border-slate-300/80' }} border p-4 sm:p-5 space-y-3.5 text-sm">
    <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-200">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-8 h-8 rounded-xl {{ $done ? 'bg-emerald-700 text-white' : 'bg-[#0B2D5C] text-[#FBBF24]' }} flex items-center justify-center shrink-0 mt-0.5">
                @if($done)
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                @else
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                @endif
            </span>
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-600">Materi {{ $matIdx + 1 }}</p>
                <h4 class="font-extrabold font-space text-[#0B2D5C] text-base leading-snug break-words">{{ $mat->title }}</h4>
            </div>
        </div>
        <x-badge :variant="$done ? 'aktif' : 'neutral'" size="xs" :dot="false">
            {{ $done ? 'Selesai' : strtoupper($mat->content_type) }}
        </x-badge>
    </div>

    @if($mat->body)
        <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed break-words">{{ $mat->body }}</p>
    @endif

    @if($embedUrl)
        <div class="rounded-xl overflow-hidden border border-slate-300 aspect-video bg-black">
            <iframe src="{{ $embedUrl }}" title="Video {{ $mat->title }}" width="1280" height="720" class="w-full h-full" allowfullscreen loading="lazy"></iframe>
        </div>
    @endif

    @if($mat->file_path || $mat->external_url || (!$done && !$student->isAlumni()))
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2.5 pt-1">
            @if($mat->file_path || $mat->external_url)
                <div class="flex flex-col sm:flex-row sm:flex-wrap gap-2">
                    @if($mat->file_path)
                        <a href="{{ \App\Services\SchoolStorageService::secureUrl($mat->file_path) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-xs font-extrabold transition-colors w-full sm:w-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Buka / Unduh Berkas
                        </a>
                    @endif
                    @if($mat->external_url)
                        <a href="{{ $mat->external_url }}" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#F3F6FB] border border-[#647894] text-[#0B2D5C] text-xs font-extrabold transition-colors w-full sm:w-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Buka Tautan Materi
                        </a>
                    @endif
                </div>
            @endif
            @if(!$done && !$student->isAlumni())
                <form action="{{ route('student.materials.complete', $mat) }}" method="POST" x-data="{ submitting: false }" @submit="submitting = true" class="w-full sm:w-auto sm:ml-auto">
                    @csrf
                    <x-button type="submit" size="md" variant="lime" x-bind:disabled="submitting" class="w-full sm:w-auto min-h-[44px]">
                        <span x-show="!submitting">Tandai Selesai</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </form>
            @endif
        </div>
    @endif
</div>
