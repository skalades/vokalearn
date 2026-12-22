@php
    $totalQuestions = $questions->count();
    $answeredFlags = [];
    foreach ($questions as $q) {
        $val = $answers[$q->id] ?? null;
        $answeredFlags[$q->id] = is_array($val) ? count($val) > 0 : trim((string) $val) !== '';
    }
    $answeredCount = collect($answeredFlags)->filter()->count();
    $progressPct = $totalQuestions > 0 ? (int) round(($answeredCount / $totalQuestions) * 100) : 0;
@endphp

<div class="space-y-3.5 lg:space-y-5"
     x-data="{
        seconds: {{ $remainingSeconds }},
        totalQuestions: {{ $totalQuestions }},
        activeIndex: 0,
        showNavSheet: false,
        showConfirmSubmit: false,
        showExitConfirm: false,
        isAutoSubmitting: false,
        zoomImageSrc: null,
        _timer: null,
        _visHandler: null,
        _keyHandler: null,
        init() {
            const storageKey = 'cbt_attempt_idx_{{ $attempt->id }}';
            const saved = parseInt(sessionStorage.getItem(storageKey) ?? '0', 10);
            if (!Number.isNaN(saved) && this.totalQuestions > 0) {
                this.activeIndex = Math.max(0, Math.min(saved, this.totalQuestions - 1));
            }
            this.$watch('activeIndex', (val) => {
                sessionStorage.setItem(storageKey, String(val));
            });

            const deadlineMs = Date.now() + (Math.max(0, this.seconds) * 1000);
            this._timer = setInterval(() => {
                const remaining = Math.max(0, Math.ceil((deadlineMs - Date.now()) / 1000));
                this.seconds = remaining;
                if (remaining <= 0) {
                    clearInterval(this._timer);
                    this.isAutoSubmitting = true;
                    if (document.activeElement instanceof HTMLElement) {
                        document.activeElement.blur();
                    }
                    setTimeout(() => $wire.submitExam(), 80);
                }
            }, 1000);

            this._visHandler = () => {
                if (document.hidden) {
                    $wire.recordTabSwitch();
                }
            };
            document.addEventListener('visibilitychange', this._visHandler);

            this._keyHandler = (e) => {
                if (this.showNavSheet || this.showConfirmSubmit || this.showExitConfirm || this.zoomImageSrc) {
                    if (e.key === 'Escape') {
                        this.showNavSheet = false;
                        this.showConfirmSubmit = false;
                        this.showExitConfirm = false;
                        this.zoomImageSrc = null;
                    }
                    return;
                }
                const tag = document.activeElement?.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA') {
                    return;
                }
                if (e.key === 'ArrowRight') {
                    this.next();
                } else if (e.key === 'ArrowLeft') {
                    this.prev();
                }
            };
            window.addEventListener('keydown', this._keyHandler);
        },
        destroy() {
            if (this._timer) clearInterval(this._timer);
            if (this._visHandler) document.removeEventListener('visibilitychange', this._visHandler);
            if (this._keyHandler) window.removeEventListener('keydown', this._keyHandler);
        },
        goTo(index) {
            if (this.totalQuestions <= 0) return;
            this.activeIndex = Math.max(0, Math.min(index, this.totalQuestions - 1));
            this.showNavSheet = false;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        prev() {
            if (this.activeIndex > 0) {
                this.goTo(this.activeIndex - 1);
            }
        },
        next() {
            if (this.activeIndex < this.totalQuestions - 1) {
                this.goTo(this.activeIndex + 1);
            }
        },
        formatTime() {
            const m = Math.floor(this.seconds / 60).toString().padStart(2, '0');
            const s = (this.seconds % 60).toString().padStart(2, '0');
            return `${m}:${s}`;
        }
     }">

    @include('livewire.student.partials._cbt-header')

    @if($totalQuestions > 0)
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">
            {{-- Active Single Question Viewport --}}
            <div class="lg:col-span-8 space-y-3.5">
                @foreach($questions as $idx => $q)
                    @include('livewire.student.partials._cbt-question-card', ['q' => $q, 'idx' => $idx])
                @endforeach

                {{-- Desktop Question Stepper Controls --}}
                <div class="hidden lg:flex items-center justify-between gap-3 pt-1">
                    <x-button type="button"
                              variant="secondary"
                              size="md"
                              class="min-h-[44px]"
                              @click="prev()"
                              x-bind:disabled="activeIndex === 0">
                        Soal Sebelumnya
                    </x-button>

                    <span class="text-xs font-bold text-slate-600 tabular-nums">
                        Soal <span class="text-[#0B2D5C] font-extrabold" x-text="activeIndex + 1"></span> dari {{ $totalQuestions }}
                    </span>

                    <div class="flex items-center gap-2">
                        <x-button type="button"
                                  variant="primary"
                                  size="md"
                                  class="min-h-[44px]"
                                  x-show="activeIndex < {{ $totalQuestions - 1 }}"
                                  @click="next()">
                            Soal Berikutnya
                        </x-button>
                        <x-button type="button"
                                  variant="lime"
                                  size="md"
                                  class="min-h-[44px]"
                                  x-show="activeIndex >= {{ $totalQuestions - 1 }}"
                                  x-cloak
                                  @click="showConfirmSubmit = true">
                            Kumpulkan Jawaban
                        </x-button>
                    </div>
                </div>
            </div>

            {{-- Desktop Sticky Question Navigator & Submit Panel --}}
            <div class="hidden lg:block lg:col-span-4 lg:sticky lg:top-40 space-y-4">
                <x-card title="Navigasi Nomor Soal" subtitle="Klik nomor untuk lompat ke soal">
                    @include('livewire.student.partials._cbt-navigator-grid', ['navScope' => 'desktop'])
                </x-card>
            </div>
        </div>
    @else
        <x-card>
            <x-empty-state title="Belum ada soal pada ujian ini" description="Hubungi guru pengawas atau kembali ke daftar ujian." />
        </x-card>
    @endif

    @include('livewire.student.partials._cbt-mobile-bar')
    @include('livewire.student.partials._cbt-modals')
</div>
