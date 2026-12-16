<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-extrabold font-space text-slate-900">Ujian CBT &amp; Koreksi Esai</h2>
            <p class="text-xs text-slate-500">Kelola token ujian, status publikasi, dan koreksi jawaban esai siswa.</p>
        </div>
        <x-button type="button" size="sm" variant="primary" onclick="document.getElementById('modal-add-exam').classList.remove('hidden')">
            + Terbitkan CBT
        </x-button>
    </div>

    @if($courseClass->exams->isEmpty())
        <x-card>
            <x-empty-state title="Belum ada ujian CBT" description="Terbitkan Kuis, ASTS, ASAS, UKK, atau ujian remedial dari Bank Soal yang telah disetujui." />
        </x-card>
    @else
        <div class="grid md:grid-cols-2 gap-4">
            @foreach($courseClass->exams as $ex)
                @php
                    $pendingEssays = $ex->attempts->where('needs_manual_grading', true)->where('status', 'submitted');
                @endphp
                <x-card class="flex flex-col justify-between">
                    <div class="space-y-3 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <x-badge variant="forest" size="xs" :dot="false">{{ $ex->typeLabel() }}</x-badge>
                                    @if($ex->is_makeup)
                                        <x-badge variant="warning" size="xs" :dot="false">Susulan</x-badge>
                                    @endif
                                    <x-badge :variant="$ex->is_published ? 'success' : 'neutral'" size="xs">{{ $ex->is_published ? 'Dibuka' : 'Tutup' }}</x-badge>
                                    @if($pendingEssays->isNotEmpty())
                                        <x-badge variant="warning" size="xs">{{ $pendingEssays->count() }} Esai Perlu Koreksi</x-badge>
                                    @endif
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900 truncate">{{ $ex->title }}</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $ex->attempts->count() }} Peserta &bull; {{ $ex->duration_minutes }} Menit &bull; Maks {{ $ex->max_attempts }}x
                                </p>
                            </div>
                            <span class="font-mono font-extrabold text-xs text-[#0B2D5C] bg-[#FBBF24] px-2.5 py-1 rounded-lg shrink-0">
                                {{ $ex->token }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-slate-100">
                            <form action="{{ route('teacher.exams.token.update', $ex) }}" method="POST" class="flex items-center gap-1 flex-1 min-w-[160px]">
                                @csrf
                                <input type="text" name="token" value="{{ $ex->token }}" minlength="4" maxlength="6" pattern="[A-Za-z0-9]{4,6}" required
                                       class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-mono uppercase text-[11px]">
                                <x-button type="submit" size="xs" variant="secondary">Set Token</x-button>
                            </form>
                            <form action="{{ route('teacher.exams.token.update', $ex) }}" method="POST">
                                @csrf
                                <input type="hidden" name="regenerate" value="1">
                                <x-button type="submit" size="xs" variant="lime">Acak</x-button>
                            </form>
                            <form action="{{ route('teacher.exams.toggle', $ex) }}" method="POST">
                                @csrf
                                <x-button type="submit" size="xs" variant="danger-outline">{{ $ex->is_published ? 'Tutup' : 'Buka' }}</x-button>
                            </form>
                            <a href="{{ route('teacher.exams.monitor', $ex) }}"
                               class="inline-flex items-center justify-center rounded-lg px-2.5 py-1 text-[11px] font-bold bg-[#EBF2FA] text-[#0B2D5C] border border-[#B9D3EE] hover:bg-[#e2efc9] transition-colors">
                                Monitoring ({{ $ex->attempts->where('status', 'in_progress')->count() }} aktif)
                            </a>
                            <x-button type="button" size="xs" variant="secondary" onclick="document.getElementById('modal-edit-exam-{{ $ex->id }}').classList.remove('hidden')">
                                Edit
                            </x-button>
                            <form action="{{ route('teacher.exams.destroy', $ex) }}" method="POST" onsubmit="return confirm('Hapus ujian CBT ini beserta seluruh riwayat percobaannya?')">
                                @csrf @method('DELETE')
                                <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                            </form>
                            @if($pendingEssays->isNotEmpty())
                                <x-button type="button" size="xs" variant="primary" onclick="document.getElementById('modal-grade-essays-{{ $ex->id }}').classList.remove('hidden')">
                                    Koreksi Esai ({{ $pendingEssays->count() }})
                                </x-button>
                            @endif
                        </div>
                    </div>
                </x-card>

                <x-modal id="modal-edit-exam-{{ $ex->id }}" :title="'Edit Ujian CBT: ' . $ex->title" subtitle="Perbarui jadwal, durasi, atau modul prasyarat ujian" maxWidth="max-w-xl">
                    <form action="{{ route('teacher.exams.update', $ex) }}" method="POST" class="space-y-3 text-xs">
                        @csrf @method('PUT')
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Judul Ujian / Kuis</label>
                            <input type="text" name="title" value="{{ $ex->title }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Tipe Asesmen</label>
                                <select name="exam_type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                                    @foreach(['kuis' => 'Kuis / Sumatif', 'asts' => 'ASTS (Tengah Semester)', 'asas' => 'ASAS (Akhir Semester)', 'ukk' => 'UKK', 'remedial' => 'Remedial'] as $k => $lbl)
                                        <option value="{{ $k }}" @selected($ex->exam_type === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Tautkan ke Bab/Modul (Prasyarat)</label>
                                <select name="module_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                                    <option value="">-- Tidak terikat modul --</option>
                                    @foreach($courseClass->modules as $modOpt)
                                        <option value="{{ $modOpt->id }}" @selected($ex->module_id == $modOpt->id)>Bab {{ $modOpt->order_index }}: {{ $modOpt->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Durasi (Menit)</label>
                                <input type="number" name="duration_minutes" value="{{ $ex->duration_minutes }}" min="5" max="240" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Maks Percobaan</label>
                                <input type="number" name="max_attempts" value="{{ $ex->max_attempts }}" min="1" max="5" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Waktu Buka</label>
                                <input type="datetime-local" name="start_at" value="{{ $ex->start_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 block mb-1">Waktu Tutup</label>
                                <input type="datetime-local" name="end_at" value="{{ $ex->end_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="hidden" name="shuffle_questions" value="0">
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="shuffle_questions" value="1" @checked($ex->shuffle_questions)> Acak Soal</label>
                            <input type="hidden" name="shuffle_options" value="0">
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="shuffle_options" value="1" @checked($ex->shuffle_options)> Acak Opsi</label>
                            <input type="hidden" name="is_makeup" value="0">
                            <label class="inline-flex items-center gap-1.5 text-amber-800 font-semibold"><input type="checkbox" name="is_makeup" value="1" @checked($ex->is_makeup)> Ujian Susulan</label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                            <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-edit-exam-{{ $ex->id }}').classList.add('hidden')">Batal</x-button>
                            <x-button type="submit" size="sm">Simpan Perubahan</x-button>
                        </div>
                    </form>
                </x-modal>

                @if($pendingEssays->isNotEmpty())
                    @php $essayQuestions = $ex->questions->where('question_type', 'esai'); @endphp
                    <x-modal id="modal-grade-essays-{{ $ex->id }}" :title="'Koreksi Esai: ' . $ex->title" :subtitle="$pendingEssays->count() . ' peserta menunggu penilaian manual'" maxWidth="max-w-2xl">
                        <div class="space-y-4">
                            @foreach($pendingEssays as $att)
                                <form action="{{ route('teacher.attempts.grade', $att) }}" method="POST" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
                                    @csrf
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-extrabold text-[#0B2D5C] text-sm">{{ $att->student->user->name }}</span>
                                        <span class="text-[11px] font-mono text-slate-500">Tab switch: {{ $att->tab_switch_count }}x</span>
                                    </div>
                                    @foreach($essayQuestions as $eq)
                                        <div class="p-3 rounded-lg bg-white border border-slate-200/80 space-y-1.5">
                                            <p class="font-semibold text-slate-800">{{ $eq->question_text }} <span class="text-slate-400">(Maks {{ $eq->points }} poin)</span></p>
                                            <p class="text-slate-900 whitespace-pre-line bg-slate-50 p-2 rounded"><strong>Jawaban:</strong> {{ $att->answers[$eq->id] ?? '(Kosong)' }}</p>
                                            <input type="number" name="essay_scores[{{ $eq->id }}]" min="0" max="{{ $eq->points }}" step="0.5" value="{{ $eq->points }}"
                                                   class="w-32 rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white" placeholder="Skor (0-{{ $eq->points }})">
                                        </div>
                                    @endforeach
                                    <div class="flex items-center justify-between gap-2 pt-1">
                                        <span class="text-[11px] text-slate-500">Otomatis digabung dengan nilai soal objektif.</span>
                                        <x-button type="submit" size="xs">Finalisasi Nilai</x-button>
                                    </div>
                                </form>
                            @endforeach
                        </div>
                    </x-modal>
                @endif
            @endforeach
        </div>
    @endif
</div>

<!-- Modal Terbitkan CBT -->
<x-modal id="modal-add-exam" title="Terbitkan Ujian CBT Baru" subtitle="Pilih soal berstatus Approved dari Bank Soal" maxWidth="max-w-2xl">
    <form action="{{ route('teacher.courses.exams.store', $courseClass) }}" method="POST" class="space-y-3 text-xs">
        @csrf
        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Judul Ujian / Kuis</label>
                <input type="text" name="title" placeholder="Contoh: Kuis Kontur & Skala Peta" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Tautkan ke Bab/Modul (Opsional — Prasyarat)</label>
                <select name="module_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    <option value="">-- Tidak terikat modul --</option>
                    @foreach($courseClass->modules as $modOpt)
                        <option value="{{ $modOpt->id }}">Bab {{ $modOpt->order_index }}: {{ $modOpt->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-3">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Tipe</label>
                <select name="exam_type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    <option value="kuis">Kuis / Sumatif</option>
                    <option value="asts">ASTS (Tengah Semester)</option>
                    <option value="asas">ASAS (Akhir Semester)</option>
                    <option value="ukk">UKK</option>
                    <option value="remedial">Remedial</option>
                </select>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Durasi (Menit)</label>
                <input type="number" name="duration_minutes" value="45" min="5" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Maks Percobaan</label>
                <input type="number" name="max_attempts" value="1" min="1" max="5" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Waktu Buka</label>
                <input type="datetime-local" name="start_at" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Waktu Tutup</label>
                <input type="datetime-local" name="end_at" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3 items-center">
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="shuffle_questions" value="1" checked> Acak Soal</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="shuffle_options" value="1" checked> Acak Opsi</label>
                <label class="inline-flex items-center gap-1.5 text-amber-800 font-semibold"><input type="checkbox" name="is_makeup" value="1"> Ujian Susulan</label>
            </div>
            <input type="text" name="token" minlength="4" maxlength="6" pattern="[A-Za-z0-9]{4,6}" placeholder="Token Kustom (opsional, 4-6)"
                   class="rounded-xl border border-slate-300 px-3 py-2 font-mono uppercase text-xs">
        </div>
        @if(($parallelCourseClasses ?? collect())->isNotEmpty())
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-slate-700">Terbitkan juga ke Kelas Paralel (Opsional)</span>
                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                        <input type="checkbox" name="shared_token" value="1"> Samakan token untuk semua kelas
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($parallelCourseClasses as $pcc)
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] cursor-pointer">
                            <input type="checkbox" name="parallel_course_class_ids[]" value="{{ $pcc->id }}">
                            <span class="font-semibold text-slate-800">{{ $pcc->schoolClass?->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif
        <div>
            <label class="font-bold text-slate-700 block mb-1">Pilih Soal dari Bank Soal</label>
            <div class="max-h-44 overflow-y-auto custom-scrollbar border border-slate-200 rounded-xl p-2.5 space-y-1.5 bg-slate-50">
                @forelse($availableQuestions as $qb)
                    <label class="flex items-start gap-2 text-[11px] bg-white p-2 rounded-lg border border-slate-100 cursor-pointer">
                        <input type="checkbox" name="question_ids[]" value="{{ $qb->id }}" class="mt-0.5">
                        <span class="leading-snug"><strong class="uppercase text-[#0B2D5C]">[{{ $qb->question_type }}]</strong> {{ $qb->question_text }}</span>
                    </label>
                @empty
                    <p class="text-[11px] text-slate-400 p-2 text-center">Belum ada soal berstatus Approved untuk tingkat &amp; mapel ini.</p>
                @endforelse
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-add-exam').classList.add('hidden')">Batal</x-button>
            <x-button type="submit" size="sm">+ Terbitkan CBT</x-button>
        </div>
    </form>
</x-modal>
