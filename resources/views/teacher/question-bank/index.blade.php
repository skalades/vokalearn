<x-app-layout title="Bank Soal Terstruktur — Guru">
    <x-page-header title="Bank Soal & Pengaturan Token CBT" subtitle="Kelola soal terstruktur (PG, PG Kompleks, Benar/Salah, Isian, Esai) untuk mata pelajaran yang Anda ampu serta atur Token Ujian CBT." />

    @if(session('import_errors'))
        <div x-data="{ open: true }" class="mb-6 rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-950 shadow-2xs">
            <div class="flex items-center justify-between gap-2">
                <p class="font-extrabold">
                    Detail Baris yang Dilewati Saat Import ({{ count(session('import_errors')) }} baris)
                </p>
                <button type="button" @click="open = !open" class="text-[11px] font-bold underline cursor-pointer" x-text="open ? 'Sembunyikan' : 'Tampilkan'"></button>
            </div>
            <ul x-show="open" class="mt-2.5 max-h-44 overflow-y-auto space-y-1 list-disc list-inside text-[11px] text-amber-900">
                @foreach(session('import_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('teacher.question-bank.partials._exam-tokens')

    @php
        $questionPayloads = $questions->getCollection()->mapWithKeys(function ($q) {
            $rawAnswer = $q->correct_answer['value'] ?? null;
            $formattedAnswer = is_array($rawAnswer) ? implode(',', $rawAnswer) : (string) ($rawAnswer ?? '');

            return [
                (string) $q->id => [
                    'id' => $q->id,
                    'subject_id' => $q->subject_id,
                    'learning_objective_id' => $q->learning_objective_id,
                    'grade_level' => $q->grade_level,
                    'question_type' => $q->question_type,
                    'points' => $q->points,
                    'question_text' => $q->question_text,
                    'code_snippet' => $q->code_snippet ?? '',
                    'option_a' => $q->options['A'] ?? '',
                    'option_b' => $q->options['B'] ?? '',
                    'option_c' => $q->options['C'] ?? '',
                    'option_d' => $q->options['D'] ?? '',
                    'option_e' => $q->options['E'] ?? '',
                    'correct_answer' => $formattedAnswer,
                    'needs_review' => $q->review_status === 'draft',
                    'media_url' => $q->media_path ? \App\Services\SchoolStorageService::secureUrl($q->media_path, true) : '',
                    'update_url' => route('teacher.question-bank.update', $q),
                ],
            ];
        });
    @endphp

    <script type="application/json" id="qb-question-payloads">@json($questionPayloads)</script>

    <div
        class="grid lg:grid-cols-3 gap-6"
        x-data="{
            createType: 'pg',
            createAnswer: '',
            editOpen: false,
            editAction: '',
            payloads: JSON.parse(document.getElementById('qb-question-payloads')?.textContent || '{}'),
            editForm: {
                subject_id: '',
                learning_objective_id: '',
                grade_level: '10',
                question_type: 'pg',
                points: 10,
                question_text: '',
                code_snippet: '',
                option_a: '',
                option_b: '',
                option_c: '',
                option_d: '',
                option_e: '',
                correct_answer: '',
                needs_review: false,
                media_url: '',
                remove_media: false,
            },
            openEdit(questionId) {
                const item = this.payloads[String(questionId)];
                if (!item) return;
                this.editAction = item.update_url;
                this.editForm = {
                    subject_id: String(item.subject_id ?? ''),
                    learning_objective_id: item.learning_objective_id ? String(item.learning_objective_id) : '',
                    grade_level: String(item.grade_level ?? '10'),
                    question_type: item.question_type ?? 'pg',
                    points: item.points ?? 10,
                    question_text: item.question_text ?? '',
                    code_snippet: item.code_snippet ?? '',
                    option_a: item.option_a ?? '',
                    option_b: item.option_b ?? '',
                    option_c: item.option_c ?? '',
                    option_d: item.option_d ?? '',
                    option_e: item.option_e ?? '',
                    correct_answer: item.correct_answer ?? '',
                    needs_review: Boolean(item.needs_review),
                    media_url: item.media_url ?? '',
                    remove_media: false,
                };
                this.editOpen = true;
            }
        }"
        @keydown.escape.window="editOpen = false"
    >
        <div class="space-y-6">
        <x-card title="Tambah Soal Baru" subtitle="Hanya untuk mapel yang Anda ampu">
            @if($subjects->isEmpty())
                <x-empty-state title="Belum ada mapel diampu" description="Anda belum ditugaskan mengampu kelas mata pelajaran. Hubungi Admin Sekolah untuk penugasan." />
            @else
                <form action="{{ route('teacher.question-bank.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2.5 text-xs">
                    @csrf
                    <select name="subject_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <select name="grade_level" class="rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="10">Tingkat X</option>
                            <option value="11">Tingkat XI</option>
                            <option value="12">Tingkat XII</option>
                            <option value="13">Tingkat XIII</option>
                        </select>
                        <select name="learning_objective_id" class="rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="">-- Kaitkan CP/TP --</option>
                            @foreach($objectives as $obj)
                                <option value="{{ $obj->id }}">{{ $obj->code }} — {{ Str::limit($obj->title, 20) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <select name="question_type" x-model="createType" class="rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="pg">Pilihan Ganda</option>
                            <option value="pg_kompleks">PG Kompleks (A,C)</option>
                            <option value="benar_salah">Benar / Salah</option>
                            <option value="isian_singkat">Isian Singkat</option>
                            <option value="esai">Esai</option>
                        </select>
                        <input type="number" name="points" value="10" min="1" max="100" class="rounded-xl border border-slate-300 px-3 py-2" placeholder="Bobot Poin">
                    </div>
                    <textarea name="question_text" rows="3" placeholder="Pertanyaan..." required class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                    <textarea name="code_snippet" rows="2" placeholder="Code snippet (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono"></textarea>
                    <x-file-picker
                        id="qb-create-media"
                        name="media"
                        label="Gambar Soal (Opsional)"
                        accept="image/*"
                        :compress="true"
                        button-text="Pilih Gambar"
                        empty-text="Belum ada gambar dipilih"
                        button-variant="secondary"
                    />
                    <div class="space-y-1.5" x-show="createType === 'pg' || createType === 'pg_kompleks'">
                        <label class="text-[11px] font-bold text-slate-600 block">Pilihan Jawaban (A–E)</label>
                        @foreach(['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E'] as $optKey => $optLabel)
                            <div class="flex items-center gap-1.5">
                                <span class="w-7 h-7 rounded-lg bg-[#0B2D5C]/10 text-[#0B2D5C] font-space font-extrabold text-[11px] flex items-center justify-center shrink-0">{{ $optLabel }}</span>
                                <input type="text" name="option_{{ $optKey }}" placeholder="Teks Opsi {{ $optLabel }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5">
                            </div>
                        @endforeach
                    </div>
                    <div x-show="createType !== 'esai'" class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600 block">Kunci Jawaban</label>
                        <div class="flex flex-wrap gap-1.5" x-show="createType === 'pg'">
                            @foreach(['A', 'B', 'C', 'D', 'E'] as $ansOpt)
                                <button type="button" @click="createAnswer = '{{ $ansOpt }}'"
                                        :class="createAnswer.toUpperCase() === '{{ $ansOpt }}' ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-[#EBF2FA]'"
                                        class="px-2.5 py-1 rounded-lg border font-space font-extrabold text-[11px] transition-colors cursor-pointer">
                                    {{ $ansOpt }}
                                </button>
                            @endforeach
                        </div>
                        <input type="text" name="correct_answer" x-model="createAnswer" placeholder="Pilih A–E atau ketik (cth: A,C / Benar)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                        <input type="checkbox" name="needs_review" value="1">
                        Simpan sebagai Draft (perlu review Kajur sebelum dipakai ujian)
                    </label>
                    <x-button type="submit" variant="primary" class="w-full">+ Simpan ke Bank Soal</x-button>
                </form>
            @endif
        </x-card>

        @include('teacher.question-bank.partials._import-card')
        </div>

        <x-card title="Daftar Bank Soal" subtitle="Soal pada mata pelajaran yang Anda ampu" class="lg:col-span-2" :noPadding="true">
            <div class="p-4 border-b border-slate-100">
                <form method="GET" action="{{ route('teacher.question-bank.index') }}" class="grid sm:grid-cols-4 gap-2 text-xs">
                    <select name="subject_id" class="rounded-xl border border-slate-300 px-2.5 py-1.5">
                        <option value="">Semua Mapel Diampu</option>
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                    <select name="question_type" class="rounded-xl border border-slate-300 px-2.5 py-1.5">
                        <option value="">Semua Tipe</option>
                        <option value="pg" @selected(request('question_type') === 'pg')>PG</option>
                        <option value="pg_kompleks" @selected(request('question_type') === 'pg_kompleks')>PG Kompleks</option>
                        <option value="benar_salah" @selected(request('question_type') === 'benar_salah')>Benar/Salah</option>
                        <option value="isian_singkat" @selected(request('question_type') === 'isian_singkat')>Isian Singkat</option>
                        <option value="esai" @selected(request('question_type') === 'esai')>Esai</option>
                    </select>
                    <select name="grade_level" class="rounded-xl border border-slate-300 px-2.5 py-1.5">
                        <option value="">Semua Tingkat</option>
                        <option value="10" @selected(request('grade_level') == 10)>X</option>
                        <option value="11" @selected(request('grade_level') == 11)>XI</option>
                        <option value="12" @selected(request('grade_level') == 12)>XII</option>
                        <option value="13" @selected(request('grade_level') == 13)>XIII</option>
                    </select>
                    <x-button type="submit" size="xs" variant="secondary">Filter</x-button>
                </form>
            </div>
            <x-table-container>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Mapel &amp; Tipe</th>
                            <th class="px-4 py-3">Pertanyaan</th>
                            <th class="px-4 py-3">Poin</th>
                            <th class="px-4 py-3">Review Kajur</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($questions as $q)
                            <tr class="hover:bg-[#F8FAF6] transition-colors">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-900">{{ $q->subject->name }}</p>
                                    <span class="text-[10px] uppercase font-mono text-slate-500">{{ $q->question_type }} &bull; Kls {{ $q->grade_level }}</span>
                                    @if($q->learningObjective)
                                        <span class="block text-[10px] text-[#0B2D5C] font-semibold">{{ $q->learningObjective->code }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-slate-800">{{ Str::limit($q->question_text, 90) }}</p>
                                    @if($q->media_path)
                                        <span class="block text-[10px] text-blue-700 font-semibold mt-0.5">[Ada Gambar]</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-bold font-mono">{{ $q->points }}</td>
                                <td class="px-4 py-3"><x-badge :variant="$q->review_status" size="xs">{{ ucfirst($q->review_status) }}</x-badge></td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @can('manage', $q)
                                            <x-button
                                                type="button"
                                                size="xs"
                                                variant="secondary"
                                                :data-question-id="$q->id"
                                                @click="openEdit($el.dataset.questionId)"
                                            >
                                                Edit
                                            </x-button>
                                            <form action="{{ route('teacher.question-bank.destroy', $q) }}" method="POST" onsubmit="return confirm('Hapus soal ini?')">
                                                @csrf @method('DELETE')
                                                <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                            </form>
                                        @else
                                            <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty-state title="Belum ada soal ditemukan" description="Tambahkan soal baru untuk mapel yang Anda ampu atau ubah filter pencarian." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-container>
            <div class="p-4">{{ $questions->links() }}</div>
        </x-card>

        @include('teacher.question-bank.partials._edit-modal')
    </div>
</x-app-layout>
