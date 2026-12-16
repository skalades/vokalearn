@php
    $pendingModuleGrades = $mod->assignments->sum(fn ($a) => $a->submissions->whereNull('final_score')->count());
@endphp

<div x-data="{ open: {{ $isFirst ? 'true' : 'false' }} }" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    <!-- Accordion Header -->
    <div class="px-4 py-3.5 sm:px-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
        <button type="button" @click="open = !open" class="flex items-start gap-3 text-left min-w-0 flex-1 cursor-pointer group">
            <span class="mt-0.5 w-7 h-7 rounded-lg bg-[#EBF2FA] text-[#0B2D5C] flex items-center justify-center shrink-0 transition-transform duration-150"
                  :class="open ? 'rotate-90' : ''">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 group-hover:text-[#0B2D5C] transition-colors truncate">{{ $mod->title }}</h3>
                    @if($mod->is_sequential)
                        <x-badge variant="lime" size="xs" :dot="false">Prasyarat Berurutan</x-badge>
                    @endif
                    @if($pendingModuleGrades > 0)
                        <x-badge variant="warning" size="xs">{{ $pendingModuleGrades }} Perlu Dinilai</x-badge>
                    @endif
                </div>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">
                    {{ $mod->learningObjective ? $mod->learningObjective->code . ': ' . $mod->learningObjective->title : 'Modul Pembelajaran' }}
                    <span class="mx-1.5 text-slate-300">&bull;</span>
                    <span>{{ $mod->materials->count() }} Materi</span>
                    <span class="mx-1.5 text-slate-300">&bull;</span>
                    <span>{{ $mod->assignments->count() }} Tugas</span>
                </p>
            </div>
        </button>

        <div class="flex flex-wrap items-center gap-1.5 shrink-0 pl-10 sm:pl-0">
            <x-button type="button" size="xs" variant="secondary" onclick="document.getElementById('modal-edit-module-{{ $mod->id }}').classList.remove('hidden')">
                Edit Bab
            </x-button>
            <form action="{{ route('teacher.modules.destroy', $mod) }}" method="POST" onsubmit="return confirm('Hapus bab/modul ini?')">
                @csrf @method('DELETE')
                <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
            </form>
        </div>
    </div>

    <!-- Accordion Body -->
    <div x-show="open" x-cloak class="p-4 sm:p-5 space-y-5 bg-slate-50/40">
        <!-- Materi Pembelajaran -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Materi Pembelajaran ({{ $mod->materials->count() }})</p>
                <x-button type="button" size="xs" variant="secondary" onclick="document.getElementById('modal-add-material-{{ $mod->id }}').classList.remove('hidden')">
                    + Tambah Materi
                </x-button>
            </div>

            @forelse($mod->materials as $mat)
                <div class="p-3 rounded-xl bg-white border border-slate-200/80 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $mat->title }}</span>
                            <span class="text-[10px] uppercase px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold border border-slate-200">{{ $mat->content_type }}</span>
                        </div>
                        @if($mat->body)
                            <p class="text-[11px] text-slate-500 mt-1 line-clamp-1">{{ $mat->body }}</p>
                        @endif
                        @if($mat->file_path || $mat->video_url || $mat->external_url)
                            <div class="flex flex-wrap gap-3 mt-1.5 text-[11px]">
                                @if($mat->file_path)
                                    <a href="{{ \App\Services\SchoolStorageService::secureUrl($mat->file_path) }}" target="_blank" rel="noopener noreferrer" class="text-[#0B2D5C] font-bold underline">Berkas Lampiran</a>
                                @endif
                                @if($mat->video_url)
                                    <a href="{{ $mat->video_url }}" target="_blank" class="text-blue-700 font-bold underline">Video</a>
                                @endif
                                @if($mat->external_url)
                                    <a href="{{ $mat->external_url }}" target="_blank" class="text-indigo-700 font-bold underline">Tautan Eksternal</a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <x-button type="button" size="xs" variant="secondary" onclick="document.getElementById('modal-edit-material-{{ $mat->id }}').classList.remove('hidden')">
                            Edit
                        </x-button>
                        <form action="{{ route('teacher.materials.destroy', $mat) }}" method="POST" onsubmit="return confirm('Hapus materi ini?')">
                            @csrf @method('DELETE')
                            <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-3.5 rounded-xl bg-white border border-dashed border-slate-200 text-xs text-slate-400 text-center">
                    Belum ada materi di bab ini.
                </div>
            @endforelse
        </div>

        <!-- Tugas Teori & Praktik -->
        <div class="space-y-2.5 pt-4 border-t border-slate-200/70">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Tugas Teori &amp; Praktik ({{ $mod->assignments->count() }})</p>
                <x-button type="button" size="xs" variant="lime" onclick="document.getElementById('modal-add-assignment-{{ $mod->id }}').classList.remove('hidden')">
                    + Buat Tugas
                </x-button>
            </div>

            @forelse($mod->assignments as $assign)
                @php
                    $totalSubs = $assign->submissions->count();
                    $ungradedSubs = $assign->submissions->whereNull('final_score')->count();
                @endphp
                <div class="p-3.5 rounded-xl border border-slate-200/90 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-slate-900">{{ $assign->title }}</span>
                            <x-badge :variant="$assign->type" size="xs" :dot="false">{{ ucfirst($assign->type) }}</x-badge>
                            @if($assign->is_remedial)
                                <x-badge variant="warning" size="xs" :dot="false">Remedial</x-badge>
                            @endif
                            @if($ungradedSubs > 0)
                                <x-badge variant="danger" size="xs">{{ $ungradedSubs }} Belum Dinilai</x-badge>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500">
                            {{ $totalSubs }} Kumpulan
                            @if($assign->due_at)
                                <span class="mx-1.5 text-slate-300">&bull;</span>
                                <span class="font-mono">Due: {{ $assign->due_at->format('d/m/Y H:i') }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <x-button type="button" size="xs" :variant="$ungradedSubs > 0 ? 'primary' : 'secondary'"
                                  onclick="document.getElementById('modal-grade-assignment-{{ $assign->id }}').classList.remove('hidden')">
                            Periksa &amp; Nilai ({{ $totalSubs }})
                        </x-button>
                        <x-button type="button" size="xs" variant="secondary"
                                  onclick="document.getElementById('modal-edit-assignment-{{ $assign->id }}').classList.remove('hidden')">
                            Edit
                        </x-button>
                        <form action="{{ route('teacher.assignments.destroy', $assign) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?')">
                            @csrf @method('DELETE')
                            <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-3.5 rounded-xl bg-white border border-dashed border-slate-200 text-xs text-slate-400 text-center">
                    Belum ada tugas pada bab ini.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal Edit Bab -->
<x-modal id="modal-edit-module-{{ $mod->id }}" title="Edit Pengaturan Bab" :subtitle="$mod->title">
    <form action="{{ route('teacher.modules.update', $mod) }}" method="POST" class="space-y-3 text-xs">
        @csrf @method('PUT')
        <div>
            <label class="font-bold text-slate-700 block mb-1">Judul Bab / Modul</label>
            <input type="text" name="title" value="{{ $mod->title }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Tujuan Pembelajaran (TP)</label>
                <select name="learning_objective_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    <option value="">-- Tanpa TP --</option>
                    @foreach($objectives as $obj)
                        <option value="{{ $obj->id }}" @selected($mod->learning_objective_id == $obj->id)>{{ $obj->code }}: {{ Str::limit($obj->title, 35) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Urutan Bab</label>
                <input type="number" name="order_index" value="{{ $mod->order_index }}" min="1" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
            <input type="checkbox" name="is_sequential" value="1" @checked($mod->is_sequential)>
            <span>Prasyarat Berurutan (wajib selesai modul sebelumnya)</span>
        </label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-edit-module-{{ $mod->id }}').classList.add('hidden')">Batal</x-button>
            <x-button type="submit" size="sm">Simpan Perubahan</x-button>
        </div>
    </form>
</x-modal>

<!-- Modal Tambah Materi -->
<x-modal id="modal-add-material-{{ $mod->id }}" title="Tambah Materi Pembelajaran" :subtitle="'Bab: ' . $mod->title" maxWidth="max-w-xl">
    <form action="{{ route('teacher.modules.materials.store', $mod) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
        @csrf
        <div class="grid sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <label class="font-bold text-slate-700 block mb-1">Judul Sub-Materi</label>
                <input type="text" name="title" placeholder="Contoh: Pengukuran Beda Tinggi" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Tipe Konten</label>
                <select name="content_type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    <option value="text">Teks</option>
                    <option value="pdf">Dokumen PDF</option>
                    <option value="slide">Slide Presentasi</option>
                    <option value="video">Video Embed (YouTube/Drive)</option>
                    <option value="link">Link Eksternal</option>
                </select>
            </div>
        </div>
        <div>
            <label class="font-bold text-slate-700 block mb-1">Ringkasan / Isi Materi Teks</label>
            <textarea name="body" rows="3" placeholder="Ringkasan atau catatan materi..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="font-bold text-slate-700 block mb-1">URL Video (Opsional)</label>
                <input type="url" name="video_url" placeholder="https://youtube.com/..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Link Eksternal (Opsional)</label>
                <input type="url" name="external_url" placeholder="https://..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>
        <x-file-picker
            :id="'module-material-file-' . $mod->id"
            name="file"
            label="Unggah Berkas (Opsional)"
            button-text="Pilih Berkas"
            empty-text="Belum ada berkas dipilih"
            button-variant="secondary"
        />
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-add-material-{{ $mod->id }}').classList.add('hidden')">Batal</x-button>
            <x-button type="submit" size="sm">+ Simpan Materi</x-button>
        </div>
    </form>
</x-modal>

<!-- Modal Buat Tugas -->
<x-modal id="modal-add-assignment-{{ $mod->id }}" title="Buat Tugas Teori / Praktik" :subtitle="'Bab: ' . $mod->title" maxWidth="max-w-2xl">
    <form action="{{ route('teacher.modules.assignments.store', $mod) }}" method="POST" class="space-y-3 text-xs">
        @csrf
        <div class="grid sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <label class="font-bold text-slate-700 block mb-1">Judul Tugas</label>
                <input type="text" name="title" placeholder="Contoh: Praktik Pengukuran Poligon Tertutup" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Jenis Tugas</label>
                <select name="type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    <option value="teori">Tugas Teori</option>
                    <option value="praktik">Praktik + Rubrik</option>
                </select>
            </div>
        </div>
        <div>
            <label class="font-bold text-slate-700 block mb-1">Instruksi Pengerjaan</label>
            <textarea name="instructions" rows="3" placeholder="Jelaskan langkah kerja dan format pengumpulan..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
        </div>
        <div class="grid sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Batas Waktu (Deadline)</label>
                <input type="datetime-local" name="due_at" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Penalti Terlambat (%)</label>
                <input type="number" name="late_penalty_percent" value="0" min="0" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="flex flex-col gap-1.5 pb-1">
                <input type="hidden" name="allow_late" value="0">
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="allow_late" value="1" checked> Izinkan terlambat</label>
                <input type="hidden" name="is_remedial" value="0">
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_remedial" value="1"> Tugas Remedial</label>
            </div>
        </div>
        <div>
            <label class="font-bold text-slate-700 block mb-1">Kriteria Rubrik Praktik (Opsional)</label>
            <textarea name="rubric_criteria" rows="2" placeholder="1 kriteria per baris (kosongkan untuk default rubrik SMK)" class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-add-assignment-{{ $mod->id }}').classList.add('hidden')">Batal</x-button>
            <x-button type="submit" size="sm">+ Terbitkan Tugas</x-button>
        </div>
    </form>
</x-modal>

<!-- Modal Periksa & Nilai Tugas -->
@foreach($mod->assignments as $assign)
    <x-modal id="modal-grade-assignment-{{ $assign->id }}" :title="'Penilaian: ' . $assign->title" :subtitle="$assign->submissions->count() . ' Kumpulan • Tipe: ' . ucfirst($assign->type)" maxWidth="max-w-3xl">
        <div class="space-y-4 text-xs">
            @if($assign->submissions->count() > 1)
                <form action="{{ route('teacher.assignments.bulk-grade', $assign) }}" method="POST" class="p-3 rounded-xl bg-amber-50/80 border border-amber-200 space-y-2.5">
                    @csrf
                    <p class="font-bold text-amber-900">Bulk Grading (Nilai Massal Sekaligus)</p>
                    <div class="flex flex-wrap gap-2 items-center">
                        <input type="number" name="bulk_score" min="0" max="100" value="85" required class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white" placeholder="Nilai">
                        <input type="text" name="bulk_feedback" placeholder="Catatan umpan balik massal..." class="flex-1 min-w-[180px] rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                        <x-button type="submit" size="xs" variant="lime">Terapkan Terpilih</x-button>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] pt-1">
                        @foreach($assign->submissions as $sub)
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="submission_ids[]" value="{{ $sub->id }}" checked>
                                <span>{{ $sub->student->user->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </form>
            @endif

            @forelse($assign->submissions as $sub)
                <form action="{{ route('teacher.submissions.grade', $sub) }}" method="POST" class="p-3.5 rounded-xl bg-[#F3F6FB] border border-[#B9D3EE]/70 space-y-2.5">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#0B2D5C] text-sm">{{ $sub->student->user->name }}</span>
                        <div class="flex items-center gap-2">
                            @if($sub->file_path)
                                <a href="{{ \App\Services\SchoolStorageService::secureUrl($sub->file_path) }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[#0B2D5C] font-bold hover:bg-slate-50">Unduh Berkas</a>
                            @endif
                            <x-badge :variant="$sub->final_score !== null ? 'success' : 'warning'" size="xs" :dot="false">
                                {{ $sub->final_score !== null ? 'Nilai: ' . $sub->final_score : 'Belum Dinilai' }}
                            </x-badge>
                        </div>
                    </div>
                    @if($sub->submission_text)
                        <p class="text-[11px] text-slate-700 bg-white/80 rounded-lg p-2.5 border border-slate-200/60">{{ $sub->submission_text }}</p>
                    @endif
                    @if($assign->type === 'praktik' && is_array($assign->rubric_schema))
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach($assign->rubric_schema as $rub)
                                <div>
                                    <label class="text-[10px] font-bold text-slate-700 block truncate">{{ $rub['criterion'] }}</label>
                                    <input type="number" name="rubric_scores[{{ $rub['criterion'] }}]" value="{{ $sub->rubric_scores[$rub['criterion']] ?? 85 }}" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white mt-0.5">
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">Skor Akhir (0–100)</label>
                            <input type="number" name="final_score" value="{{ $sub->final_score ?? 85 }}" min="0" max="100" class="w-32 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                        </div>
                    @endif
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" name="teacher_feedback" value="{{ $sub->teacher_feedback }}" placeholder="Umpan balik guru..." class="flex-1 min-w-[180px] rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-700"><input type="checkbox" name="is_portfolio" value="1" @checked($sub->is_portfolio)> Portofolio</label>
                        <x-button type="submit" size="xs">Simpan Nilai</x-button>
                    </div>
                </form>
            @empty
                <div class="p-6 text-center text-slate-400">
                    Belum ada siswa yang mengumpulkan tugas ini.
                </div>
            @endforelse
        </div>
    </x-modal>

    <x-modal id="modal-edit-assignment-{{ $assign->id }}" :title="'Edit Tugas: ' . $assign->title" maxWidth="max-w-2xl">
        <form action="{{ route('teacher.assignments.update', $assign) }}" method="POST" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div class="grid sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="font-bold text-slate-700 block mb-1">Judul Tugas</label>
                    <input type="text" name="title" value="{{ $assign->title }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Jenis Tugas</label>
                    <select name="type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                        <option value="teori" @selected($assign->type === 'teori')>Tugas Teori</option>
                        <option value="praktik" @selected($assign->type === 'praktik')>Praktik + Rubrik</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Instruksi Pengerjaan</label>
                <textarea name="instructions" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $assign->instructions }}</textarea>
            </div>
            <div class="grid sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Batas Waktu</label>
                    <input type="datetime-local" name="due_at" value="{{ $assign->due_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Penalti Terlambat (%)</label>
                    <input type="number" name="late_penalty_percent" value="{{ $assign->late_penalty_percent }}" min="0" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="flex flex-col gap-1.5 pb-1">
                    <input type="hidden" name="allow_late" value="0">
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="allow_late" value="1" @checked($assign->allow_late)> Izinkan terlambat</label>
                    <input type="hidden" name="is_remedial" value="0">
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_remedial" value="1" @checked($assign->is_remedial)> Tugas Remedial</label>
                </div>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Kriteria Rubrik Praktik (1 per baris)</label>
                <textarea name="rubric_criteria" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ is_array($assign->rubric_schema) ? collect($assign->rubric_schema)->pluck('criterion')->implode("\n") : '' }}</textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-edit-assignment-{{ $assign->id }}').classList.add('hidden')">Batal</x-button>
                <x-button type="submit" size="sm">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-modal>
@endforeach

@foreach($mod->materials as $mat)
    <x-modal id="modal-edit-material-{{ $mat->id }}" :title="'Edit Materi: ' . $mat->title" maxWidth="max-w-xl">
        <form action="{{ route('teacher.materials.update', $mat) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div class="grid sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="font-bold text-slate-700 block mb-1">Judul Sub-Materi</label>
                    <input type="text" name="title" value="{{ $mat->title }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Tipe Konten</label>
                    <select name="content_type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                        @foreach(['text' => 'Teks', 'pdf' => 'Dokumen PDF', 'slide' => 'Slide Presentasi', 'video' => 'Video Embed', 'link' => 'Link Eksternal'] as $ct => $ctLabel)
                            <option value="{{ $ct }}" @selected($mat->content_type === $ct)>{{ $ctLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Isi / Ringkasan</label>
                <textarea name="body" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $mat->body }}</textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">URL Video</label>
                    <input type="url" name="video_url" value="{{ $mat->video_url }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Link Eksternal</label>
                    <input type="url" name="external_url" value="{{ $mat->external_url }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <x-file-picker :id="'edit-mat-file-' . $mat->id" name="file" label="Ganti Berkas (Opsional)" button-text="Pilih Berkas" empty-text="Pertahankan berkas lama" button-variant="secondary" />
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-edit-material-{{ $mat->id }}').classList.add('hidden')">Batal</x-button>
                <x-button type="submit" size="sm">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-modal>
@endforeach
