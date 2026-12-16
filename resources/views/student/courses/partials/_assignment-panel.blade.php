{{-- Single Focused Assignment View --}}
@php
    $sub = $submissions->get($assign->id);
    $assignKey = 'assign-' . $assign->id;
@endphp

<div id="assign-{{ $assign->id }}"
     x-show="activeItems[{{ $mod->id }}] === '{{ $assignKey }}'"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1.5"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="rounded-2xl bg-[#F3F6FB] border border-[#0B2D5C]/35 p-4 sm:p-5 space-y-3.5 text-sm scroll-mt-20">
    <div class="flex items-start gap-3 pb-3 border-b border-[#0B2D5C]/15">
        <span class="w-8 h-8 rounded-xl bg-[#0B2D5C] text-[#FBBF24] flex items-center justify-center shrink-0 mt-0.5">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </span>
        <div class="min-w-0 flex-1 space-y-1">
            <p class="text-xs font-bold text-slate-600">Tugas {{ $assignIdx + 1 }}</p>
            <h4 class="font-extrabold font-space text-[#0B2D5C] text-base leading-snug break-words">{{ $assign->title }}</h4>
            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                @if($assign->is_remedial)
                    <x-badge variant="warning" size="xs" :dot="false">Remedial</x-badge>
                @endif
                <x-badge :variant="$assign->type" size="xs" :dot="false">{{ ucfirst($assign->type) }}</x-badge>
                @if($sub?->final_score !== null)
                    <x-badge variant="forest" size="xs" :dot="false">Nilai: {{ $sub->final_score }}</x-badge>
                @elseif($sub)
                    <x-badge variant="success" size="xs" :dot="false">Dikumpulkan</x-badge>
                @else
                    <x-badge variant="warning" size="xs" :dot="false">Belum Dikumpulkan</x-badge>
                @endif
            </div>
        </div>
    </div>

    @if($assign->instructions)
        <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed break-words">{{ $assign->instructions }}</p>
    @endif

    @if($assign->due_at)
        <p class="text-xs font-mono font-semibold text-[#0B2D5C] bg-white block sm:inline-block px-3 py-2 rounded-xl border border-slate-300 leading-relaxed tabular-nums">
            Tenggat: {{ $assign->due_at->format('d M Y H:i') }} {{ $assign->allow_late ? "(Terlambat: potongan {$assign->late_penalty_percent}%)" : '(Ketat)' }}
        </p>
    @endif

    @if($assign->type === 'praktik' && is_array($assign->rubric_schema))
        <div class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-300 leading-relaxed">
            <strong class="text-[#0B2D5C]">Rubrik penilaian:</strong> {{ collect($assign->rubric_schema)->pluck('criterion')->implode(' • ') }}
        </div>
    @endif

    @if($sub)
        <div class="p-3.5 rounded-xl bg-white border border-emerald-700/35 text-xs space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-emerald-800">Dikumpulkan: {{ $sub->submitted_at?->format('d M H:i') }}</span>
                @if($sub->final_score !== null)
                    <span class="px-2.5 py-0.5 rounded-lg bg-[#0B2D5C] text-[#FBBF24] font-extrabold tabular-nums">Nilai: {{ $sub->final_score }}</span>
                @endif
            </div>
            @if($sub->file_path)
                <a href="{{ \App\Services\SchoolStorageService::secureUrl($sub->file_path) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-[44px] text-[#0B2D5C] font-bold underline">Lihat Berkas Terkirim</a>
            @endif
            @if($sub->teacher_feedback)
                <p class="text-slate-700 pt-2 border-t border-slate-200 leading-relaxed">Catatan Guru: {{ $sub->teacher_feedback }}</p>
            @endif
        </div>
    @endif

    @php
        $isSubmissionClosed = $assign->isPastDue() && ! $assign->allow_late;
    @endphp

    @if(!$student->isAlumni())
        @if($isSubmissionClosed)
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-700 text-xs font-semibold text-amber-900 flex items-center gap-2">
                <svg width="16" height="16" class="text-amber-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Batas waktu pengumpulan tugas telah berakhir (ketat).</span>
            </div>
        @else
            <form action="{{ route('student.assignments.submit', $assign) }}" method="POST" enctype="multipart/form-data"
                  x-data="{ submitting: false }" @submit="submitting = true"
                  class="space-y-3 pt-1">
                @csrf
                <div>
                    <label for="submission-text-{{ $assign->id }}" class="block text-xs font-bold text-[#0B2D5C] mb-1.5">Jawaban atau tautan hasil praktik</label>
                    <textarea id="submission-text-{{ $assign->id }}"
                              name="submission_text" rows="3"
                              placeholder="Tulis jawaban atau tautan hasil kerja praktik..."
                              x-effect="if (activeModuleId === {{ $mod->id }} && activeItems[{{ $mod->id }}] === '{{ $assignKey }}') { $nextTick(() => { $el.style.height = 'auto'; if ($el.scrollHeight > 0) { $el.style.height = Math.min(Math.max($el.scrollHeight, 84), 190) + 'px'; } }); }"
                              @input="$el.style.height = 'auto'; if ($el.scrollHeight > 0) { $el.style.height = Math.min(Math.max($el.scrollHeight, 84), 190) + 'px'; }"
                              class="w-full min-h-[84px] rounded-xl border border-[#647894] bg-white px-3.5 py-2.5 text-sm text-[#0B2D5C] placeholder:text-slate-600 leading-relaxed focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">{{ $sub?->submission_text }}</textarea>
                </div>

                <x-file-picker
                    :id="'assign-file-' . $assign->id"
                    name="file"
                    :compress="true"
                    buttonText="Pilih Berkas"
                    emptyText="Belum ada berkas dipilih"
                    buttonVariant="forest"
                    hint="Maksimal 25 MB. Foto praktik otomatis dikompresi di perangkat."
                />

                <x-button type="submit" size="md" variant="primary" class="w-full min-h-[44px]" x-bind:disabled="submitting">
                    <span x-text="submitting ? 'Mengirim Tugas...' : @js($sub ? 'Perbarui Pengumpulan' : 'Kumpulkan Tugas')"></span>
                </x-button>
            </form>
        @endif
    @endif
</div>
