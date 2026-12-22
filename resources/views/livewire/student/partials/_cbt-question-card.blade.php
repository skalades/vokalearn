{{-- Single Active Question Card --}}
@php
    $isQuestionAnswered = $answeredFlags[$q->id] ?? false;
    $renderedOptions = $this->shuffledOptionsFor($q);
@endphp

<div id="q-nav-{{ $idx + 1 }}"
     wire:key="cbt-q-{{ $q->id }}"
     x-show="activeIndex === {{ $idx }}"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1.5"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3.5 text-xs">

    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-space font-extrabold text-xs flex items-center justify-center shrink-0 tabular-nums">
                {{ $idx + 1 }}
            </span>
            <div class="min-w-0">
                <span class="font-extrabold text-[#0B2D5C] text-sm block leading-tight tabular-nums">
                    Soal {{ $idx + 1 }} <span class="font-medium text-slate-600">dari {{ $totalQuestions }}</span>
                </span>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            @if($isQuestionAnswered)
                <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-700/35 text-xs font-bold">
                    Terjawab
                </span>
            @endif
            <span class="px-2.5 py-0.5 rounded-lg bg-[#F3F6FB] text-[#0B2D5C] text-xs font-mono font-bold">
                {{ ucwords(str_replace('_', ' ', $q->question_type)) }} &bull; {{ $q->points }} Poin
            </span>
        </div>
    </div>

    <p class="text-sm sm:text-[15px] font-semibold text-slate-900 leading-relaxed whitespace-pre-line">{{ $q->question_text }}</p>

    @if($q->media_path)
        <div class="space-y-1">
            <button type="button"
                    @click="zoomImageSrc = {{ Js::from(\App\Services\SchoolStorageService::secureUrl($q->media_path, true)) }}"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 overflow-hidden cursor-zoom-in group">
                <img src="{{ \App\Services\SchoolStorageService::secureUrl($q->media_path, true) }}"
                     alt="Gambar Soal {{ $idx + 1 }}"
                     width="640"
                     height="360"
                     class="max-h-44 sm:max-h-72 w-auto mx-auto object-contain group-hover:scale-[1.01] transition-transform">
            </button>
            <p class="text-xs text-slate-600 text-center">Ketuk gambar untuk memperbesar</p>
        </div>
    @endif

    @if($q->code_snippet)
        <pre class="p-3 rounded-xl bg-slate-900 text-emerald-300 font-mono text-[11px] sm:text-xs max-h-44 sm:max-h-64 overflow-auto custom-scrollbar">{{ $q->code_snippet }}</pre>
    @endif

    @if(in_array($q->question_type, ['pg', 'benar_salah'], true) && count($renderedOptions) > 0)
        <fieldset class="space-y-2">
            <legend class="sr-only">Pilihan jawaban soal {{ $idx + 1 }}</legend>
            @foreach($renderedOptions as $key => $label)
                @php
                    $isSelected = ($answers[$q->id] ?? null) === (string) $key;
                    $displayLetter = $q->question_type === 'benar_salah' ? $key : chr(65 + $loop->index);
                @endphp
                <label class="flex items-center gap-2.5 sm:gap-3 min-h-[44px] p-2.5 sm:p-3 rounded-xl border transition-all cursor-pointer select-none focus-within:ring-2 focus-within:ring-[#0B2D5C] focus-within:border-[#0B2D5C] {{ $isSelected ? 'bg-[#EBF2FA] border-[#0B2D5C] ring-1 ring-[#0B2D5C]/25' : 'bg-white border-[#647894] hover:border-[#0B2D5C] hover:bg-[#F3F6FB]/50 active:bg-[#F3F6FB]' }}">
                    <input type="radio"
                           name="q_{{ $q->id }}"
                           value="{{ $key }}"
                           wire:click="saveAnswer({{ $q->id }}, {{ Js::from((string) $key) }})"
                           @checked($isSelected)
                           class="sr-only">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center font-space font-extrabold text-xs shrink-0 {{ $isSelected ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'bg-[#F3F6FB] text-[#0B2D5C]' }}">
                        {{ $displayLetter }}
                    </span>
                    <span class="text-xs sm:text-sm font-medium text-slate-800 leading-snug">{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>
    @elseif($q->question_type === 'pg_kompleks' && count($renderedOptions) > 0)
        <fieldset class="space-y-2">
            <legend class="text-xs text-slate-600 font-semibold mb-1">Pilih satu atau lebih jawaban yang benar:</legend>
            @foreach($renderedOptions as $key => $label)
                @php
                    $selectedList = (array) ($answers[$q->id] ?? []);
                    $isChecked = in_array((string) $key, $selectedList, true);
                    $displayLetter = chr(65 + $loop->index);
                @endphp
                <label class="flex items-center gap-2.5 sm:gap-3 min-h-[44px] p-2.5 sm:p-3 rounded-xl border transition-all cursor-pointer select-none focus-within:ring-2 focus-within:ring-[#0B2D5C] focus-within:border-[#0B2D5C] {{ $isChecked ? 'bg-[#EBF2FA] border-[#0B2D5C] ring-1 ring-[#0B2D5C]/25' : 'bg-white border-[#647894] hover:border-[#0B2D5C] hover:bg-[#F3F6FB]/50 active:bg-[#F3F6FB]' }}">
                    <input type="checkbox"
                           wire:click="toggleComplexOption({{ $q->id }}, {{ Js::from((string) $key) }})"
                           @checked($isChecked)
                           class="w-4 h-4 rounded border-[#647894] text-[#0B2D5C] shrink-0 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                    <span class="text-xs sm:text-sm font-medium text-slate-800 leading-snug">
                        <strong class="font-space text-[#0B2D5C]">{{ $displayLetter }}.</strong> {{ $label }}
                    </span>
                </label>
            @endforeach
        </fieldset>
    @elseif($q->question_type === 'isian_singkat')
        <div class="space-y-1.5">
            <label for="cbt-input-{{ $q->id }}" class="block text-xs font-bold text-[#0B2D5C]">Jawaban singkat soal {{ $idx + 1 }}</label>
            <input id="cbt-input-{{ $q->id }}"
                   type="text"
                   value="{{ is_scalar($answers[$q->id] ?? null) ? $answers[$q->id] : '' }}"
                   wire:change="saveAnswer({{ $q->id }}, $event.target.value)"
                   placeholder="Ketik jawaban singkat..."
                   class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3.5 py-2.5 text-sm text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
        </div>
    @else
        <div class="space-y-1.5">
            <label for="cbt-essay-{{ $q->id }}" class="block text-xs font-bold text-[#0B2D5C]">Jawaban esai soal {{ $idx + 1 }}</label>
            <textarea id="cbt-essay-{{ $q->id }}"
                      rows="4"
                      wire:change="saveAnswer({{ $q->id }}, $event.target.value)"
                      placeholder="Ketik jawaban esai Anda dengan lengkap..."
                      class="w-full rounded-xl border border-[#647894] bg-white px-3.5 py-2.5 text-sm text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">{{ is_scalar($answers[$q->id] ?? null) ? $answers[$q->id] : '' }}</textarea>
        </div>
    @endif
</div>
