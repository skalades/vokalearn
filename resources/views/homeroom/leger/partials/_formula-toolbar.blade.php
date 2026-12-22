<div class="bg-white rounded-2xl border border-[#0B2D5C]/15 shadow-xs overflow-hidden mb-4">
    {{-- Baris Formula / Inspeksi Sel Aktif (Gaya Formula Bar Excel) --}}
    <div class="px-3.5 sm:px-5 py-2.5 bg-[#F3F6FB] border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 text-xs">
        <div class="flex flex-wrap items-center gap-2 min-w-0">
            <span class="inline-flex items-center justify-center min-w-[46px] px-2.5 py-1 rounded-lg bg-[#0B2D5C] text-[#FBBF24] font-space font-extrabold text-xs tabular-nums shrink-0"
                  x-text="activeCell.coord || 'D4'">D4</span>
            <span class="px-2 py-0.5 rounded-md bg-white border border-[#647894] font-space font-bold text-slate-700 text-[11px] shrink-0" aria-hidden="true">fx</span>
            <div class="min-w-0 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-slate-700">
                <strong class="text-[#0B2D5C] truncate max-w-[220px] sm:max-w-xs" x-text="activeCell.studentName || 'Pilih sel nilai pada tabel'"></strong>
                <template x-if="activeCell.subjectName">
                    <span class="inline-flex flex-wrap items-center gap-x-1.5 text-slate-700">
                        <span class="text-slate-600" aria-hidden="true">&bull;</span>
                        <span class="font-semibold text-[#0B2D5C]" x-text="activeCell.subjectName"></span>
                        <span class="px-1.5 py-0.5 rounded bg-white border border-[#647894] text-[11px] font-semibold text-slate-700">
                            KKTP <span class="tabular-nums font-bold" x-text="activeCell.kktp"></span>
                        </span>
                        <span x-show="activeCell.stuId && activeCell.ccId && isScoreEmpty(activeCell.stuId, activeCell.ccId)" x-cloak
                              class="px-1.5 py-0.5 rounded bg-sky-50 border border-dashed border-sky-700 text-[11px] font-extrabold text-sky-900">
                            ? Nilai Kosong
                        </span>
                        <span x-show="activeCell.stuId && activeCell.ccId && isBelowKktp(activeCell.stuId, activeCell.ccId, activeCell.kktp)" x-cloak
                              class="px-1.5 py-0.5 rounded bg-rose-50 border border-rose-600 text-[11px] font-extrabold text-rose-900">
                            ! Di Bawah KKTP
                        </span>
                        <span class="text-[11px] text-slate-600" x-show="activeCell.teacherName && activeCell.teacherName !== '-'">
                            (Guru: <span x-text="activeCell.teacherName"></span>)
                        </span>
                    </span>
                </template>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                    x-show="students.length > 0 && columns.length > 0"
                    @click="openDescModal(activeCell.stuId, activeCell.ccId)"
                    class="cursor-pointer min-h-[44px] px-3.5 py-2 rounded-xl bg-white hover:bg-[#EBF2FA] border border-[#647894] text-[#0B2D5C] font-bold inline-flex items-center gap-1.5 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Edit Capaian Mapel</span>
            </button>
            <span class="hidden xl:inline-block text-[11px] text-slate-700">
                Pintasan: <kbd class="px-1.5 py-0.5 rounded bg-white border border-[#647894] font-mono text-[10px]">Enter</kbd>/<kbd class="px-1.5 py-0.5 rounded bg-white border border-[#647894] font-mono text-[10px]">&larr;&uarr;&darr;&rarr;</kbd> pindah sel, <kbd class="px-1.5 py-0.5 rounded bg-white border border-[#647894] font-mono text-[10px]">Ctrl+V</kbd> tempel kolom Excel
            </span>
        </div>
    </div>

    {{-- Baris Filter, Pencarian & Kontrol Tampilan --}}
    <div class="p-3.5 sm:px-5 sm:py-3 flex flex-col xl:flex-row xl:items-center justify-between gap-3 text-xs">
        <div class="flex flex-col sm:flex-row flex-wrap sm:items-center gap-2.5">
            {{-- Pencarian Siswa --}}
            <div class="relative w-full sm:w-60">
                <label for="leger-student-search" class="sr-only">Cari nama siswa, NIS, atau NISN</label>
                <input id="leger-student-search"
                       type="search"
                       x-model="search"
                       placeholder="Cari nama, NIS, atau NISN..."
                       class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white pl-9 pr-3 py-2 text-base sm:text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                <svg width="16" height="16" class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
            </div>

            {{-- Filter Baris Siswa --}}
            <div>
                <label for="leger-row-filter" class="sr-only">Filter baris siswa</label>
                <select id="leger-row-filter"
                        x-model="rowFilter"
                        class="cursor-pointer w-full sm:w-auto min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-bold text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                    <option value="all">Semua Siswa ({{ count($rows) }})</option>
                    <option value="attention">Perlu Tindak Lanjut (&lt; KKTP / Kosong)</option>
                    <option value="remedial">Di Bawah KKTP (!)</option>
                    <option value="incomplete">Ada Nilai Mapel Kosong (?)</option>
                    <option value="dirty">Baris Diubah (Belum Disimpan)</option>
                </select>
            </div>

            {{-- Filter Kelompok Mapel --}}
            <div>
                <label for="leger-cat-filter" class="sr-only">Filter kelompok mata pelajaran</label>
                <select id="leger-cat-filter"
                        x-model="categoryFilter"
                        class="cursor-pointer w-full sm:w-auto min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-bold text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                    <option value="all">Semua Kelompok Mapel ({{ count($columns) }})</option>
                    <option value="umum">Kelompok A &middot; Mapel Umum</option>
                    <option value="kejuruan">Kelompok B &middot; Kejuruan &amp; Pendukung</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Toggle Kolom Kehadiran & Keputusan --}}
            <button type="button"
                    @click="showAttendanceCols = !showAttendanceCols"
                    :aria-pressed="showAttendanceCols.toString()"
                    class="min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors inline-flex items-center gap-1.5 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                    :class="showAttendanceCols ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-white text-[#0B2D5C] border-[#647894] hover:bg-[#EBF2FA]'">
                <span>Absensi &amp; Keputusan</span>
            </button>

            {{-- Toggle Nama Lengkap Header --}}
            <button type="button"
                    @click="showFullSubjectNames = !showFullSubjectNames"
                    :aria-pressed="showFullSubjectNames.toString()"
                    class="min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors inline-flex items-center gap-1.5 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                    :class="showFullSubjectNames ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-white text-[#0B2D5C] border-[#647894] hover:bg-[#EBF2FA]'">
                <span>Nama Mapel Lengkap</span>
            </button>

            {{-- Mode Tampilan: Spreadsheet vs Kartu per Siswa (Responsif Mobile) --}}
            <div class="inline-flex rounded-xl border border-[#647894] bg-[#F3F6FB] p-0.5" role="group" aria-label="Pilih mode tampilan leger">
                <button type="button"
                        @click="viewMode = 'sheet'"
                        :aria-pressed="(viewMode === 'sheet').toString()"
                        class="cursor-pointer min-h-[44px] px-3.5 py-2 rounded-lg text-xs font-extrabold transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                        :class="viewMode === 'sheet' ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'text-[#0B2D5C] hover:bg-[#EBF2FA]'">
                    Tabel Leger
                </button>
                <button type="button"
                        @click="viewMode = 'cards'"
                        :aria-pressed="(viewMode === 'cards').toString()"
                        class="cursor-pointer min-h-[44px] px-3.5 py-2 rounded-lg text-xs font-extrabold transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                        :class="viewMode === 'cards' ? 'bg-[#0B2D5C] text-[#FBBF24]' : 'text-[#0B2D5C] hover:bg-[#EBF2FA]'">
                    Kartu Siswa
                </button>
            </div>
        </div>
    </div>

    {{-- Notifikasi Paste Clipboard --}}
    <div x-show="pasteNotice !== ''" x-cloak role="status" aria-live="polite"
         class="px-4 py-2.5 bg-emerald-50 border-t border-emerald-700/40 text-xs font-bold text-emerald-900 flex items-center justify-between gap-2">
        <span x-text="pasteNotice"></span>
        <button type="button" @click="pasteNotice = ''" class="cursor-pointer min-h-[44px] px-3 py-1.5 rounded-lg text-emerald-900 hover:bg-emerald-100 font-extrabold">Tutup</button>
    </div>
</div>
