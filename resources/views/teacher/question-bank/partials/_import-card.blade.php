<x-card title="Import Massal Bank Soal" subtitle="Unggah file .xlsx atau .csv untuk menambah banyak soal sekaligus">
    @if($subjects->isEmpty())
        <x-empty-state title="Belum ada mapel diampu" description="Anda belum ditugaskan mengampu kelas mata pelajaran. Hubungi Admin Sekolah untuk penugasan." />
    @else
        <div class="space-y-3 text-xs">
            <div class="p-3 rounded-xl bg-[#EBF2FA] border border-[#B9D3EE] space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-extrabold text-[#0B2D5C]">1. Unduh Template Resmi</span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('teacher.question-bank.template', ['format' => 'xlsx']) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0B2D5C] text-[#FBBF24] font-extrabold text-[11px] hover:bg-[#15488A] transition-colors">
                            Template .xlsx
                        </a>
                        <a href="{{ route('teacher.question-bank.template', ['format' => 'csv']) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-[#0B2D5C]/20 text-[#0B2D5C] font-bold text-[11px] hover:bg-slate-50 transition-colors">
                            Template .csv
                        </a>
                    </div>
                </div>
                <p class="text-[11px] text-[#0B2D5C]/80 leading-relaxed">
                    Mendukung tipe <code>pg</code>, <code>pg_kompleks</code> (kunci <code>A,C</code>), <code>benar_salah</code>, <code>isian_singkat</code>, dan <code>esai</code>. Kolom <code>kode_tp</code> &amp; <code>kode_mapel</code> bersifat opsional.
                </p>
            </div>

            <form action="{{ route('teacher.question-bank.import') }}" method="POST" enctype="multipart/form-data" class="space-y-2.5">
                @csrf
                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Mapel Default</label>
                    <select name="subject_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Tingkat Default</label>
                    <select name="grade_level" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                        <option value="10">Tingkat X (10)</option>
                        <option value="11">Tingkat XI (11)</option>
                        <option value="12">Tingkat XII (12)</option>
                        <option value="13">Tingkat XIII (13)</option>
                    </select>
                </div>

                <x-file-picker
                    id="qb-import-file"
                    name="file"
                    label="2. Pilih Berkas Soal (.xlsx / .csv)"
                    accept=".xlsx,.xls,.csv,.txt"
                    button-text="Pilih File Soal"
                    empty-text="Belum ada berkas dipilih"
                    button-variant="lime"
                    hint="Maksimal 5 MB. Baris yang tidak valid akan dilewati tanpa menggagalkan baris valid."
                />

                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                    <input type="checkbox" name="needs_review" value="1">
                    Import sebagai Draft (perlu review Kajur sebelum ujian)
                </label>

                <x-button type="submit" variant="primary" class="w-full">Import Soal ke Bank Soal</x-button>
            </form>
        </div>
    @endif
</x-card>
