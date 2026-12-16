<!-- Modal Edit Bank Soal -->
<div
    x-show="editOpen"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="qb-edit-modal-title"
    class="fixed inset-0 z-50 bg-[#071E3D]/65 flex items-center justify-center p-4"
    @click.self="editOpen = false"
    @keydown.escape.window="if (editOpen) editOpen = false"
>
    <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-[#0B2D5C]/15 overflow-hidden max-h-[90dvh] flex flex-col">
        <div class="px-5 py-4 bg-[#0B2D5C] text-white flex items-center justify-between gap-3 border-b border-[#123E7A]">
            <div>
                <h3 id="qb-edit-modal-title" class="text-sm sm:text-base font-bold font-space">Edit Soal Bank Soal</h3>
                <p class="text-xs text-[#DAE7F7] mt-0.5">Perbarui pertanyaan, opsi jawaban, kunci, bobot poin, atau gambar soal.</p>
            </div>
            <button type="button" aria-label="Tutup dialog edit soal" @click="editOpen = false" class="min-w-[44px] min-h-[44px] -my-1 -mr-2 inline-flex items-center justify-center rounded-xl text-[#DAE7F7] hover:text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24] cursor-pointer shrink-0">
                <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-5 overflow-y-auto custom-scrollbar">
            <form :action="editAction" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Mata Pelajaran</label>
                    <select name="subject_id" x-model="editForm.subject_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Tingkat Kelas</label>
                        <select name="grade_level" x-model="editForm.grade_level" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="10">Tingkat X</option>
                            <option value="11">Tingkat XI</option>
                            <option value="12">Tingkat XII</option>
                            <option value="13">Tingkat XIII</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">CP / TP (Opsional)</label>
                        <select name="learning_objective_id" x-model="editForm.learning_objective_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="">-- Kaitkan CP/TP --</option>
                            @foreach($objectives as $obj)
                                <option value="{{ $obj->id }}">{{ $obj->code }} — {{ Str::limit($obj->title, 20) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Tipe Soal</label>
                        <select name="question_type" x-model="editForm.question_type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="pg">Pilihan Ganda</option>
                            <option value="pg_kompleks">PG Kompleks (A,C)</option>
                            <option value="benar_salah">Benar / Salah</option>
                            <option value="isian_singkat">Isian Singkat</option>
                            <option value="esai">Esai</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Bobot Poin</label>
                        <input type="number" name="points" x-model="editForm.points" min="1" max="100" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Pertanyaan</label>
                    <textarea name="question_text" x-model="editForm.question_text" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1">Code Snippet (Opsional)</label>
                    <textarea name="code_snippet" x-model="editForm.code_snippet" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono"></textarea>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <template x-if="editForm.media_url">
                        <div class="flex items-center justify-between gap-3">
                            <img :src="editForm.media_url" alt="Gambar Soal" class="h-16 w-auto rounded-lg border border-slate-200 object-cover">
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-700">
                                <input type="checkbox" name="remove_media" value="1" x-model="editForm.remove_media">
                                Hapus gambar saat ini
                            </label>
                        </div>
                    </template>
                    <x-file-picker
                        id="qb-edit-media"
                        name="media"
                        label="Ganti / Unggah Gambar Soal (Opsional)"
                        accept="image/*"
                        :compress="true"
                        button-text="Pilih Gambar"
                        empty-text="Belum ada gambar dipilih"
                        button-variant="secondary"
                    />
                </div>

                <div class="space-y-2" x-show="editForm.question_type === 'pg' || editForm.question_type === 'pg_kompleks'">
                    <label class="font-bold text-slate-700 block">Pilihan Jawaban (A–E)</label>
                    @foreach(['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E'] as $optKey => $optLabel)
                        <div class="flex items-center gap-2">
                            <span
                                class="w-7 h-8 rounded-lg font-space font-extrabold text-xs flex items-center justify-center shrink-0 transition-colors"
                                :class="(editForm.question_type === 'pg' && editForm.correct_answer.toUpperCase() === '{{ $optLabel }}') ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'bg-slate-100 text-slate-700'"
                            >{{ $optLabel }}</span>
                            <input
                                type="text"
                                name="option_{{ $optKey }}"
                                x-model="editForm.option_{{ $optKey }}"
                                placeholder="Teks Opsi {{ $optLabel }}"
                                class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5"
                                :class="(editForm.question_type === 'pg' && editForm.correct_answer.toUpperCase() === '{{ $optLabel }}') ? 'border-[#0B2D5C] bg-[#EBF2FA]/50 font-semibold' : ''"
                            >
                        </div>
                    @endforeach
                </div>

                <div x-show="editForm.question_type !== 'esai'" class="space-y-1.5">
                    <label class="font-bold text-slate-700 block">Kunci Jawaban</label>
                    <div class="flex flex-wrap items-center gap-1.5" x-show="editForm.question_type === 'pg'">
                        @foreach(['A', 'B', 'C', 'D', 'E'] as $ansOpt)
                            <button type="button" @click="editForm.correct_answer = '{{ $ansOpt }}'"
                                    :class="editForm.correct_answer.toUpperCase() === '{{ $ansOpt }}' ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-[#EBF2FA]'"
                                    class="px-3 py-1 rounded-lg border font-space font-extrabold text-xs transition-colors cursor-pointer">
                                {{ $ansOpt }}
                            </button>
                        @endforeach
                        <span class="text-[11px] text-slate-500 ml-1 truncate"
                              x-text="editForm['option_' + editForm.correct_answer.toLowerCase()] ? '→ ' + editForm['option_' + editForm.correct_answer.toLowerCase()] : ''"></span>
                    </div>
                    <input type="text" name="correct_answer" x-model="editForm.correct_answer" placeholder="cth: B atau A,C atau Benar" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>

                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                    <input type="checkbox" name="needs_review" value="1" x-model="editForm.needs_review">
                    Simpan sebagai Draft (perlu review Kajur sebelum dipakai ujian)
                </label>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <x-button type="button" variant="secondary" size="sm" @click="editOpen = false">Batal</x-button>
                    <x-button type="submit" variant="primary" size="sm">Simpan Perubahan</x-button>
                </div>
            </form>
        </div>
    </div>
</div>
