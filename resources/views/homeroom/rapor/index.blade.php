@php $isHomeroomRole = auth()->user()->hasRole('wali-kelas') && ! request()->routeIs('homeroom.p5.*'); @endphp
<x-app-layout :title="$isHomeroomRole ? 'Leger, Rapor Digital SMK & P5 | Wali Kelas' : 'Projek & Rapor P5 | Koordinator'">
    <x-page-header :title="$isHomeroomRole ? 'Penarikan Nilai, Leger, Rapor & P5' : 'Pengelolaan Projek & Rapor P5'" :subtitle="'Kelas: ' . ($schoolClass?->name ?? 'Semua Tingkat') . ' | Semester: ' . ($activeYear?->label ?? '-')" :stackedActions="true">
        <form method="GET" action="{{ $isHomeroomRole ? route('homeroom.rapor.index') : route('homeroom.p5.index') }}" class="flex flex-wrap items-center gap-2">
            @if($isHomeroomRole && ($homeroomClasses ?? collect())->count() > 1)
                <select name="class_id" aria-label="Pilih Kelas" onchange="this.form.submit()" class="cursor-pointer min-h-[44px] rounded-xl border border-white/40 bg-white/10 text-white px-3 py-2 text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    @foreach($homeroomClasses as $hc)
                        <option value="{{ $hc->id }}" class="text-slate-900" @selected($schoolClass?->id === $hc->id)>{{ $hc->name }}</option>
                    @endforeach
                </select>
            @elseif($isHomeroomRole && $schoolClass)
                <input type="hidden" name="class_id" value="{{ $schoolClass->id }}">
            @endif
            <select name="academic_year_id" aria-label="Pilih Tahun Ajaran" onchange="this.form.submit()" class="cursor-pointer min-h-[44px] rounded-xl border border-white/40 bg-white/10 text-white px-3 py-2 text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                @foreach($academicYears ?? [] as $ay)
                    @php
                        $ayCnt = (int) (($yearReportCounts ?? [])[$ay->id] ?? 0);
                        $ayClassLabel = ($yearClassLabels ?? [])[$ay->id] ?? null;
                    @endphp
                    <option value="{{ $ay->id }}" class="text-slate-900" @selected($activeYear?->id === $ay->id)>
                        {{ $ay->label }}{{ $ayClassLabel ? " - {$ayClassLabel}" : '' }}{{ $ayCnt > 0 ? " ({$ayCnt} rapor)" : '' }}
                    </option>
                @endforeach
            </select>
        </form>
        @if($isHomeroomRole && $schoolClass)
            @php
                $isViewingOtherClassArchive = $reportCards->isNotEmpty()
                    && $reportCards->every(fn ($rc) => (int) $rc->class_id !== (int) $schoolClass->id);
            @endphp
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('homeroom.leger.index', array_filter(['class_id' => $schoolClass->id, 'academic_year_id' => $activeYear?->id])) }}"
                   class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-[#EBF2FA] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                    <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M9 3v18"/></svg>
                    <span>Buku Leger (Spreadsheet)</span>
                </a>
                @if(! $isViewingOtherClassArchive)
                    <form action="{{ route('homeroom.rapor.generate') }}" method="POST">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $schoolClass->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                        <x-button type="submit" variant="lime" class="min-h-[44px] focus-visible:outline-white">Tarik Nilai &amp; Bentuk Leger</x-button>
                    </form>
                    <form action="{{ route('homeroom.rapor.publish-all') }}" method="POST">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $schoolClass->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                        <x-button type="submit" variant="gold-outline" class="min-h-[44px] focus-visible:outline-white">Rilis Semua Rapor Kelas</x-button>
                    </form>
                @else
                    <x-badge variant="info" size="lg" :dot="false">
                        Mode Arsip {{ $reportCards->first()->schoolClass?->name }}
                    </x-badge>
                @endif
            </div>
        @endif
    </x-page-header>

    @if($isHomeroomRole)
    @if(($pendingRevisionCount ?? 0) > 0)
        <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div>
                <p class="font-extrabold text-amber-950">{{ $pendingRevisionCount }} pengajuan perbaikan biodata atau nilai siswa menunggu persetujuan</p>
                <p class="text-amber-900 mt-0.5">Termasuk pengajuan koreksi nilai dari semester sebelumnya. Setiap persetujuan tercatat di Audit Log.</p>
            </div>
            <a href="{{ route('homeroom.revisions.index') }}"
               class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-extrabold shrink-0 hover:bg-[#15488A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                Tinjau Pengajuan
            </a>
        </div>
    @endif

    <x-card title="Tanda Tangan & NIP Rapor (Wali Kelas & Kepala Sekolah)" subtitle="Perbarui nama, NIP, serta unggah PNG transparan atau JPG/WEBP (maks 2 MB) agar otomatis tampil pada PDF rapor." class="mb-6">
        <form action="{{ route('homeroom.rapor.signatures.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div class="grid md:grid-cols-2 gap-4">
                <!-- Tanda Tangan & NIP Wali Kelas Aktif -->
                <div class="p-4 rounded-xl bg-[#F3F6FB] border border-slate-300 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-[#0B2D5C]">Wali Kelas Saat Ini</p>
                            <p class="text-xs text-slate-600 mt-0.5">{{ auth()->user()->name }}</p>
                        </div>
                        <x-badge :variant="$teacher?->signature_path ? 'aktif' : 'draft'" size="xs" :dot="false">
                            {{ $teacher?->signature_path ? 'TTD Tersimpan' : 'Belum ada TTD' }}
                        </x-badge>
                    </div>

                    @if($teacher)
                        <div class="grid sm:grid-cols-2 gap-2.5">
                            <div>
                                <label for="teacher-name-{{ $teacher->id }}" class="block text-xs font-bold text-slate-700 mb-1">Nama Wali Kelas</label>
                                <input id="teacher-name-{{ $teacher->id }}" type="text" name="teachers[{{ $teacher->id }}][name]" value="{{ $teacher->user?->name }}"
                                       class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                            </div>
                            <div>
                                <label for="teacher-nip-{{ $teacher->id }}" class="block text-xs font-bold text-slate-700 mb-1">NIP Wali Kelas</label>
                                <input id="teacher-nip-{{ $teacher->id }}" type="text" name="teachers[{{ $teacher->id }}][nip]" value="{{ $teacher->nip }}" placeholder="Isi NIP jika ada"
                                       class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-mono text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                            </div>
                        </div>

                        @if($teacher->signature_path)
                            <div class="p-2.5 rounded-lg bg-white border border-slate-300 flex items-center justify-between gap-3">
                                <img src="{{ \App\Services\SchoolStorageService::secureUrl($teacher->signature_path, inline: true) }}"
                                     alt="Preview Tanda Tangan Wali Kelas"
                                     width="180"
                                     height="56"
                                     class="w-auto h-14 max-w-[180px] object-contain">
                                <label class="min-h-[44px] px-2 inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer shrink-0">
                                    <input type="checkbox" name="remove_teacher_signatures[{{ $teacher->id }}]" value="1" class="w-4 h-4 rounded border-rose-600 text-rose-700">
                                    <span>Hapus</span>
                                </label>
                            </div>
                        @endif

                        <x-file-picker
                            :id="'teacher_signature_' . $teacher->id"
                            :name="'teacher_signatures[' . $teacher->id . ']'"
                            label="Unggah / Ganti TTD Wali Kelas"
                            accept=".png,.jpg,.jpeg,.webp"
                            buttonText="Pilih Gambar"
                            emptyText="Belum ada berkas dipilih"
                        />
                    @endif
                </div>

                <!-- Tanda Tangan & NIP Kepala Sekolah -->
                <div class="p-4 rounded-xl bg-[#F3F6FB] border border-slate-300 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-[#0B2D5C]">Kepala Sekolah (Default)</p>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $school?->headmaster_name ?? 'Kepala Sekolah' }}</p>
                        </div>
                        <x-badge :variant="$school?->headmaster_signature_path ? 'aktif' : 'draft'" size="xs" :dot="false">
                            {{ $school?->headmaster_signature_path ? 'TTD Tersimpan' : 'Belum ada TTD' }}
                        </x-badge>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-2.5">
                        <div>
                            <label for="headmaster_name" class="block text-xs font-bold text-slate-700 mb-1">Nama Kepala Sekolah</label>
                            <input id="headmaster_name" type="text" name="headmaster_name" value="{{ $school?->headmaster_name }}"
                                   class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                        </div>
                        <div>
                            <label for="headmaster_nip" class="block text-xs font-bold text-slate-700 mb-1">NIP Kepala Sekolah</label>
                            <input id="headmaster_nip" type="text" name="headmaster_nip" value="{{ $school?->headmaster_nip }}" placeholder="Isi NIP Kepala Sekolah"
                                   class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-mono text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                        </div>
                    </div>

                    @if($school?->headmaster_signature_path)
                        <div class="p-2.5 rounded-lg bg-white border border-slate-300 flex items-center justify-between gap-3">
                            <img src="{{ \App\Services\SchoolStorageService::secureUrl($school->headmaster_signature_path, inline: true) }}"
                                 alt="Preview Tanda Tangan Kepala Sekolah"
                                 width="180"
                                 height="56"
                                 class="w-auto h-14 max-w-[180px] object-contain">
                            <label class="min-h-[44px] px-2 inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer shrink-0">
                                <input type="checkbox" name="remove_headmaster_signature" value="1" class="w-4 h-4 rounded border-rose-600 text-rose-700">
                                <span>Hapus</span>
                            </label>
                        </div>
                    @endif

                    <x-file-picker
                        id="headmaster_signature"
                        name="headmaster_signature"
                        label="Unggah / Ganti TTD Kepala Sekolah"
                        accept=".png,.jpg,.jpeg,.webp"
                        buttonText="Pilih Gambar"
                        emptyText="Belum ada berkas dipilih"
                    />
                </div>
            </div>

            @if(($historicalHomeroomTeachers ?? collect())->isNotEmpty())
                <div class="pt-3 border-t border-slate-200 space-y-3">
                    <div>
                        <p class="font-extrabold text-[#0B2D5C] text-xs">Wali Kelas Sebelumnya (Arsip Siswa Kelas Ini)</p>
                        <p class="text-xs text-slate-600 mt-0.5">Wali kelas saat ini dapat melengkapi atau memperbaiki nama, NIP, dan tanda tangan wali kelas sebelumnya agar cetakan arsip rapor tetap akurat.</p>
                    </div>
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach($historicalHomeroomTeachers as $histTeacher)
                            <div class="p-4 rounded-xl bg-[#F3F6FB] border border-slate-300 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-extrabold text-[#0B2D5C]">{{ $histTeacher->user?->name ?? 'Wali Kelas Sebelumnya' }}</p>
                                        <p class="text-xs text-slate-600 mt-0.5">Arsip: {{ $histTeacher->signed_periods_label ?: 'Semester sebelumnya' }}</p>
                                    </div>
                                    <x-badge variant="info" size="xs" :dot="false">Wali Sebelumnya</x-badge>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="teacher-name-{{ $histTeacher->id }}" class="block text-xs font-bold text-slate-700 mb-1">Nama Wali Sebelumnya</label>
                                        <input id="teacher-name-{{ $histTeacher->id }}" type="text" name="teachers[{{ $histTeacher->id }}][name]" value="{{ $histTeacher->user?->name }}"
                                               class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                    </div>
                                    <div>
                                        <label for="teacher-nip-{{ $histTeacher->id }}" class="block text-xs font-bold text-slate-700 mb-1">NIP Wali Sebelumnya</label>
                                        <input id="teacher-nip-{{ $histTeacher->id }}" type="text" name="teachers[{{ $histTeacher->id }}][nip]" value="{{ $histTeacher->nip }}" placeholder="Isi NIP jika ada"
                                               class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-mono text-slate-900 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                    </div>
                                </div>

                                @if($histTeacher->signature_path)
                                    <div class="p-2.5 rounded-lg bg-white border border-slate-300 flex items-center justify-between gap-3">
                                        <img src="{{ \App\Services\SchoolStorageService::secureUrl($histTeacher->signature_path, inline: true) }}"
                                             alt="Preview Tanda Tangan {{ $histTeacher->user?->name }}"
                                             width="180"
                                             height="56"
                                             class="w-auto h-14 max-w-[180px] object-contain">
                                        <label class="min-h-[44px] px-2 inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer shrink-0">
                                            <input type="checkbox" name="remove_teacher_signatures[{{ $histTeacher->id }}]" value="1" class="w-4 h-4 rounded border-rose-600 text-rose-700">
                                            <span>Hapus</span>
                                        </label>
                                    </div>
                                @endif

                                <x-file-picker
                                    :id="'teacher_signature_' . $histTeacher->id"
                                    :name="'teacher_signatures[' . $histTeacher->id . ']'"
                                    label="Unggah / Ganti TTD Wali Sebelumnya"
                                    accept=".png,.jpg,.jpeg,.webp"
                                    buttonText="Pilih Gambar"
                                    emptyText="Belum ada berkas dipilih"
                                />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-600">Semua perubahan nama, NIP, dan tanda tangan otomatis tercatat di Audit Log dan diterapkan ke cetakan PDF rapor.</p>
                <x-button type="submit" variant="primary" size="sm" class="min-h-[44px] px-4">Simpan Data &amp; Tanda Tangan</x-button>
            </div>
        </form>
    </x-card>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="space-y-6">
            <x-card title="Impor Lembar Nilai Guru Mapel & Ekskul (.xlsx)" subtitle="Unggah satu atau beberapa berkas Daftar Nilai Capaian Hasil Belajar maupun Nilai Ekstrakurikuler sekaligus.">
                <div class="flex flex-wrap items-center gap-2 mb-3 pb-3 border-b border-slate-200 text-xs">
                    <span class="text-slate-600 font-semibold mr-1">Unduh template:</span>
                    <a href="{{ route('homeroom.rapor.import-template', ['type' => 'mapel', 'class_id' => $schoolClass?->id, 'academic_year_id' => $activeYear?->id]) }}"
                       class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#EBF2FA] hover:bg-[#D7E6F5] border border-[#647894] text-[#0B2D5C] font-bold transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        Template Nilai Mapel (.xlsx)
                    </a>
                    <a href="{{ route('homeroom.rapor.import-template', ['type' => 'ekskul', 'class_id' => $schoolClass?->id, 'academic_year_id' => $activeYear?->id]) }}"
                       class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-[#F3F6FB] border border-[#647894] text-[#0B2D5C] font-bold transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        Template Nilai Ekskul (.xlsx)
                    </a>
                </div>
                <form action="{{ route('homeroom.rapor.import-grades') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <x-file-picker
                        id="homeroom-import-grade-files"
                        name="grade_files[]"
                        accept=".xlsx,.xls"
                        :multiple="true"
                        button-text="Pilih Berkas Excel"
                        empty-text="Pilih satu atau beberapa berkas .xlsx"
                        button-variant="lime"
                    />
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-slate-600">Sistem otomatis membersihkan anomali header, mengenali guru mapel, mengunci nilai akhir, dan menyinkronkan rapor.</p>
                        <x-button type="submit" variant="primary" size="sm" class="min-h-[44px] px-4">Impor Berkas Nilai</x-button>
                    </div>
                </form>
            </x-card>

            <x-card title="Daftar Siswa & Riwayat Lintas Kelas" subtitle="Buka rekam jejak lengkap nilai, grafik, dan arsip rapor dari Kelas X sampai sekarang.">
                <x-slot:headerActions>
                    <a href="{{ route('homeroom.revisions.index') }}" class="min-h-[44px] inline-flex items-center px-2 rounded-lg text-xs font-bold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                        Antrean Revisi ({{ $pendingRevisionCount ?? 0 }})
                    </a>
                </x-slot:headerActions>
                <div class="divide-y divide-slate-200 max-h-72 overflow-y-auto text-xs">
                    @forelse($students as $st)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0B2D5C] truncate">{{ $st->user->name }}</p>
                                <p class="text-[11px] font-mono text-slate-600">NISN {{ $st->nisn }}</p>
                            </div>
                            <a href="{{ route('homeroom.students.history', $st) }}"
                               class="min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#EBF2FA] hover:bg-[#D7E6F5] border border-[#647894] text-[#0B2D5C] font-bold shrink-0 focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                Riwayat &amp; Grafik
                            </a>
                        </div>
                    @empty
                        <x-empty-state title="Belum ada siswa aktif pada kelas ini" />
                    @endforelse
                </div>
            </x-card>

            <div x-data="{
                    migrateOpen: false,
                    migrateUrl: '',
                    migrateSubject: '',
                    migrateSourceYear: '{{ $activeYear ? e($activeYear->name . ' (' . ucfirst($activeYear->semester) . ')') : '' }}',
                    openMigrate(url, subject) {
                        this.migrateUrl = url;
                        this.migrateSubject = subject;
                        this.migrateOpen = true;
                    },
                    closeMigrate() {
                        this.migrateOpen = false;
                    }
                 }"
                 @keydown.escape.window="if (migrateOpen) closeMigrate()">
                <x-card title="Status Setoran Nilai Guru Mapel" :noPadding="true">
                    @if($schoolClass && $activeYear && $courseClasses->isNotEmpty())
                        <x-slot:headerActions>
                            <a href="{{ route('homeroom.rapor.export-submissions', ['class_id' => $schoolClass->id, 'academic_year_id' => $activeYear->id]) }}"
                               class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#EBF2FA] hover:bg-[#D7E6F5] border border-[#647894] text-xs font-bold text-[#0B2D5C] transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                Export Excel
                            </a>
                        </x-slot:headerActions>
                    @endif
                    <div class="divide-y divide-slate-200 text-xs">
                        @forelse($courseClasses as $cc)
                            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-5 hover:bg-[#F3F6FB]/60 transition-colors">
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-slate-900">{{ $cc->subject->name }}</p>
                                    <p class="text-xs text-slate-600">Guru: {{ $cc->teacher->user->name }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <x-badge :variant="$cc->locked_count > 0 ? 'locked' : 'warning'" size="xs" class="shrink-0">
                                        {{ $cc->locked_count > 0 ? "Terkunci ({$cc->locked_count} siswa)" : 'Belum Setor' }}
                                    </x-badge>
                                    <a href="{{ route('homeroom.rapor.export-submission-sheet', $cc) }}"
                                       title="Export nilai {{ $cc->subject->name }} ke Excel (.xlsx)"
                                       aria-label="Export nilai {{ $cc->subject->name }} ke Excel"
                                       class="min-h-[34px] inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white hover:bg-[#EBF2FA] border border-[#647894] text-[11px] font-bold text-[#0B2D5C] transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                        Excel
                                    </a>
                                    @if($academicYears->count() > 1)
                                        <button type="button"
                                                @click="openMigrate(@js(route('homeroom.rapor.migrate-course-class', $cc)), @js($cc->subject->name))"
                                                title="Pindahkan nilai {{ $cc->subject->name }} ke tahun ajaran / semester lain"
                                                aria-label="Pindahkan {{ $cc->subject->name }} ke tahun ajaran lain"
                                                class="min-h-[34px] inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-500 text-[11px] font-bold text-amber-900 transition-colors focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                                            Pindah
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 sm:p-5">
                                <x-empty-state title="Tidak ada mapel aktif pada tahun ajaran ini" description="Pilih tahun ajaran lain pada dropdown di atas untuk melihat rapor historis siswa." />
                            </div>
                        @endforelse
                    </div>
                </x-card>

                @if($academicYears->count() > 1)
                    <div data-alpine-dialog="true"
                         x-show="migrateOpen"
                         x-cloak
                         role="dialog"
                         aria-modal="true"
                         aria-labelledby="migrate-period-title"
                         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
                        <div @click.outside="closeMigrate()"
                             class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
                            <div class="px-5 py-4 bg-[#0B2D5C] text-white flex items-center justify-between gap-3">
                                <h3 id="migrate-period-title" class="text-sm font-extrabold">Migrasi Tahun Ajaran / Semester</h3>
                                <button type="button" @click="closeMigrate()" aria-label="Tutup dialog" class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/10">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <form :action="migrateUrl" method="POST" class="p-5 space-y-4 text-xs">
                                @csrf
                                <div class="space-y-1">
                                    <p class="text-slate-600">Mata Pelajaran</p>
                                    <p class="text-sm font-extrabold text-[#0B2D5C]" x-text="migrateSubject"></p>
                                    <p class="text-slate-600">Dari periode: <span class="font-bold text-slate-900" x-text="migrateSourceYear"></span></p>
                                </div>
                                <div class="space-y-1.5">
                                    <label for="target_academic_year_id" class="block font-bold text-slate-800">Pindahkan ke Tahun Ajaran / Semester Tujuan</label>
                                    <select id="target_academic_year_id"
                                            name="target_academic_year_id"
                                            required
                                            class="w-full min-h-[42px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0B2D5C]">
                                        @foreach($academicYears as $ay)
                                            @if(!$activeYear || (int) $ay->id !== (int) $activeYear->id)
                                                <option value="{{ $ay->id }}">{{ $ay->name }} ({{ ucfirst($ay->semester) }})</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <p class="text-[11px] leading-relaxed text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                                    Semua nilai mapel ini akan dipindahkan ke periode tujuan. Jika mapel yang sama sudah ada di periode tujuan, nilainya akan digabungkan dan rapor otomatis disinkronkan.
                                </p>
                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <button type="button"
                                            @click="closeMigrate()"
                                            class="min-h-[40px] px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold hover:bg-slate-50">
                                        Batal
                                    </button>
                                    <x-button type="submit" variant="primary" size="sm" class="min-h-[40px] px-4">
                                        Migrasi Sekarang
                                    </x-button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <x-card title="Rapor Digital Siswa (Kurikulum Merdeka SMK)" :noPadding="true">
            <div class="divide-y divide-slate-200 text-xs">
                @forelse($reportCards as $rc)
                    @php
                        $isHistoricalClass = $schoolClass && (int) $rc->class_id !== (int) $schoolClass->id;
                    @endphp
                    <div class="p-4 sm:px-5 space-y-2.5 hover:bg-[#F3F6FB]/50 transition-colors">
                        <div class="flex flex-wrap items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('homeroom.students.history', $rc->student) }}" class="font-bold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C] rounded">{{ $rc->student->user->name }}</a>
                                    @if($isHistoricalClass)
                                        <x-badge variant="info" size="xs" :dot="false">Arsip {{ $rc->schoolClass?->name }}</x-badge>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-600 mt-0.5">
                                    Fase {{ $rc->phase }} &bull; S/I/A: {{ $rc->sick_days }}/{{ $rc->permission_days }}/{{ $rc->absent_days }} &bull; Wali saat itu: {{ $rc->homeroomTeacher?->user?->name ?? '-' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                <a href="{{ route('homeroom.students.history', $rc->student) }}" class="min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-white border border-[#647894] text-[#0B2D5C] font-bold hover:bg-[#EBF2FA] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">Riwayat &amp; Nilai</a>
                                <a href="{{ route('homeroom.rapor.pdf', $rc) }}" class="min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-bold hover:bg-[#15488A] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">PDF</a>
                                @if(!$rc->published_at)
                                    <form action="{{ route('homeroom.rapor.publish', $rc) }}" method="POST">
                                        @csrf
                                        <x-button type="submit" size="sm" variant="success" class="min-h-[44px] px-3.5">Rilis</x-button>
                                    </form>
                                @else
                                    <x-badge variant="aktif" size="xs" :dot="false">Dirilis</x-badge>
                                @endif
                            </div>
                        </div>

                        @php
                            $extrasList = !empty($rc->extracurriculars) ? $rc->extracurriculars : [['name' => '', 'predicate' => 'Baik', 'notes' => '']];
                            $achsList = !empty($rc->achievements) ? $rc->achievements : [['title' => '', 'level' => '']];
                        @endphp
                        <details class="text-xs" x-data="{ extras: @js($extrasList), achs: @js($achsList) }">
                            <summary class="cursor-pointer min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#F3F6FB] border border-[#647894] font-bold text-[#0B2D5C] hover:bg-[#EBF2FA] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">Edit Ekskul, Prestasi, Catatan &amp; Keputusan</summary>
                            <form action="{{ route('homeroom.rapor.update', $rc) }}" method="POST" class="mt-2.5 space-y-3 p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-300">
                                @csrf @method('PUT')
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-800">Ekstrakurikuler</span>
                                        <button type="button" @click="extras.push({name:'', predicate:'Baik', notes:''})" class="cursor-pointer min-h-[44px] px-2.5 inline-flex items-center rounded-lg text-xs font-bold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">+ Tambah Ekskul</button>
                                    </div>
                                    <template x-for="(ex, i) in extras" :key="'ex-'+i">
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <input type="text" :name="'extracurriculars['+i+'][name]'" x-model="ex.name" :aria-label="'Nama ekskul baris ' + (i+1)" placeholder="Nama Ekskul" class="min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                            <input type="text" :name="'extracurriculars['+i+'][predicate]'" x-model="ex.predicate" :aria-label="'Predikat ekskul baris ' + (i+1)" placeholder="Predikat" class="min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                            <div class="flex gap-1.5">
                                                <input type="text" :name="'extracurriculars['+i+'][notes]'" x-model="ex.notes" :aria-label="'Keterangan ekskul baris ' + (i+1)" placeholder="Keterangan" class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                                <button type="button" x-show="extras.length > 1" @click="extras.splice(i, 1)" aria-label="Hapus baris ekskul" class="cursor-pointer min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl bg-white border border-rose-600 text-rose-700 hover:bg-rose-50 font-bold shrink-0">&times;</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-800">Prestasi</span>
                                        <button type="button" @click="achs.push({title:'', level:''})" class="cursor-pointer min-h-[44px] px-2.5 inline-flex items-center rounded-lg text-xs font-bold text-[#0B2D5C] hover:underline focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">+ Tambah Prestasi</button>
                                    </div>
                                    <template x-for="(ac, i) in achs" :key="'ac-'+i">
                                        <div class="grid sm:grid-cols-2 gap-2 items-center">
                                            <input type="text" :name="'achievements['+i+'][title]'" x-model="ac.title" :aria-label="'Judul prestasi baris ' + (i+1)" placeholder="Judul Prestasi (Opsional)" class="min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                            <div class="flex gap-1.5">
                                                <input type="text" :name="'achievements['+i+'][level]'" x-model="ac.level" :aria-label="'Tingkat prestasi baris ' + (i+1)" placeholder="Tingkat (Kota/Provinsi)" class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                                <button type="button" x-show="achs.length > 1" @click="achs.splice(i, 1)" aria-label="Hapus baris prestasi" class="cursor-pointer min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl bg-white border border-rose-600 text-rose-700 hover:bg-rose-50 font-bold shrink-0">&times;</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <div>
                                    <label for="homeroom-notes-{{ $rc->id }}" class="block text-xs font-bold text-slate-700 mb-1">Catatan Wali Kelas</label>
                                    <textarea id="homeroom-notes-{{ $rc->id }}" name="homeroom_notes" rows="2" placeholder="Catatan Wali Kelas..." class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">{{ $rc->homeroom_notes }}</textarea>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-2.5 items-end">
                                    <div>
                                        <label for="promotion-decision-{{ $rc->id }}" class="block text-xs font-bold text-slate-700 mb-1">Keputusan Kenaikan / Kelulusan</label>
                                        <select id="promotion-decision-{{ $rc->id }}" name="promotion_decision" class="cursor-pointer w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                            <option value="lanjut_semester" @selected($rc->promotion_decision === 'lanjut_semester')>Lanjut Semester</option>
                                            <option value="naik_kelas" @selected($rc->promotion_decision === 'naik_kelas')>Naik Kelas</option>
                                            <option value="tinggal_kelas" @selected($rc->promotion_decision === 'tinggal_kelas')>Tinggal Kelas</option>
                                            <option value="lulus" @selected($rc->promotion_decision === 'lulus')>Lulus</option>
                                        </select>
                                    </div>
                                    <x-button type="submit" size="sm" variant="primary" class="min-h-[44px] w-full">Simpan Data Rapor</x-button>
                                </div>
                            </form>
                        </details>
                    </div>
                @empty
                    <div class="p-4 sm:p-5">
                        <x-empty-state title="Belum ada leger rapor pada tahun ajaran ini" description="Pilih tahun ajaran lain yang memiliki label (N rapor) atau klik Tarik Nilai & Bentuk Leger." />
                    </div>
                @endforelse
            </div>
        </x-card>
    </div>
    @endif

    <!-- Modul P5 -->
    <x-card title="Rapor P5 (Projek Penguatan Profil Pelajar Pancasila)">
        <form action="{{ route('homeroom.p5.store') }}" method="POST" class="grid sm:grid-cols-2 xl:grid-cols-6 gap-2.5 pb-5 mb-5 border-b border-slate-200 text-xs">
            @csrf
            @if($schoolClass)
                <input type="hidden" name="grade_level" value="{{ $schoolClass->grade_level }}">
            @else
                <div>
                    <label for="p5-new-grade" class="sr-only">Tingkat Kelas</label>
                    <select id="p5-new-grade" name="grade_level" class="cursor-pointer w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                        @foreach([10 => 'Kelas X', 11 => 'Kelas XI', 12 => 'Kelas XII', 13 => 'Kelas XIII'] as $gl => $glLabel)
                            <option value="{{ $gl }}">{{ $glLabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="p5-new-theme" class="sr-only">Tema P5</label>
                <input id="p5-new-theme" type="text" name="theme" placeholder="Tema P5 (cth: Kebekerjaan)" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
            </div>
            <div>
                <label for="p5-new-title" class="sr-only">Judul Projek P5</label>
                <input id="p5-new-title" type="text" name="title" placeholder="Judul Projek P5" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
            </div>
            <div>
                <label for="p5-new-dimensions" class="sr-only">Dimensi P5</label>
                <input id="p5-new-dimensions" type="text" name="dimensions" value="Bernalar Kritis, Kreatif, Gotong Royong" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900" placeholder="Dimensi (pisah koma)">
            </div>
            <div>
                <label for="p5-new-elements" class="sr-only">Elemen P5 (opsional)</label>
                <input id="p5-new-elements" type="text" name="elements" placeholder="Elemen P5 (opsional, pisah koma)" class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
            </div>
            <x-button type="submit" size="sm" class="min-h-[44px]">+ Tambah Projek P5</x-button>
        </form>

        <div class="divide-y divide-slate-200">
            @forelse($p5Projects as $proj)
                <div class="py-5 first:pt-0 last:pb-0 text-xs space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2.5">
                        <div>
                            <span class="font-bold text-sm text-[#0B2D5C]">{{ $proj->title }}</span>
                            <span class="text-slate-600 font-medium">({{ $proj->theme }})</span>
                            @if(!empty($proj->elements))
                                <p class="text-xs text-slate-600 mt-0.5">Elemen: {{ implode(', ', $proj->elements) }}</p>
                            @endif
                        </div>
                        <form action="{{ route('homeroom.p5.destroy', $proj) }}" method="POST" onsubmit="return confirm('Hapus projek P5 ini?')">
                            @csrf @method('DELETE')
                            <x-button type="submit" size="sm" variant="danger-outline" class="min-h-[44px]">Hapus Projek</x-button>
                        </form>
                    </div>
                    <details>
                        <summary class="cursor-pointer min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-[#F3F6FB] border border-[#647894] text-xs font-bold text-[#0B2D5C] hover:bg-[#EBF2FA] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">Edit Tema, Dimensi &amp; Elemen P5</summary>
                        <form action="{{ route('homeroom.p5.update', $proj) }}" method="POST" class="mt-2.5 p-3 rounded-xl bg-[#F3F6FB] border border-slate-300 grid sm:grid-cols-2 lg:grid-cols-5 gap-2">
                            @csrf @method('PUT')
                            <div>
                                <label for="p5-edit-theme-{{ $proj->id }}" class="sr-only">Tema P5</label>
                                <input id="p5-edit-theme-{{ $proj->id }}" type="text" name="theme" value="{{ $proj->theme }}" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="p5-edit-title-{{ $proj->id }}" class="sr-only">Judul Projek P5</label>
                                <input id="p5-edit-title-{{ $proj->id }}" type="text" name="title" value="{{ $proj->title }}" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="p5-edit-dims-{{ $proj->id }}" class="sr-only">Dimensi P5</label>
                                <input id="p5-edit-dims-{{ $proj->id }}" type="text" name="dimensions" value="{{ implode(', ', $proj->dimensions ?? []) }}" required class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="p5-edit-elems-{{ $proj->id }}" class="sr-only">Elemen P5</label>
                                <input id="p5-edit-elems-{{ $proj->id }}" type="text" name="elements" value="{{ implode(', ', $proj->elements ?? []) }}" placeholder="Elemen (pisah koma)" class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <x-button type="submit" size="sm" class="min-h-[44px]">Simpan Perubahan</x-button>
                        </form>
                    </details>
                    <form action="{{ route('homeroom.p5.assess', $proj) }}" method="POST" class="p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-300 space-y-2.5">
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-2.5">
                            <div>
                                <label for="p5-student-{{ $proj->id }}" class="block text-xs font-bold text-slate-700 mb-1">Pilih Siswa</label>
                                <select id="p5-student-{{ $proj->id }}" name="student_id" class="cursor-pointer w-full min-h-[44px] rounded-xl border border-[#647894] px-3 py-2 bg-white text-xs text-slate-900">
                                    @foreach($students as $st)
                                        <option value="{{ $st->id }}">{{ $st->user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="p5-notes-{{ $proj->id }}" class="block text-xs font-bold text-slate-700 mb-1">Catatan Proses P5</label>
                                <input id="p5-notes-{{ $proj->id }}" type="text" name="notes" placeholder="Catatan proses P5..." class="w-full min-h-[44px] rounded-xl border border-[#647894] px-3 py-2 bg-white text-xs text-slate-900">
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-2.5">
                            @foreach($proj->dimensions as $dim)
                                <div>
                                    <label for="p5-dim-{{ $proj->id }}-{{ $loop->index }}" class="text-xs font-bold text-slate-700 block mb-1">{{ $dim }}</label>
                                    <select id="p5-dim-{{ $proj->id }}-{{ $loop->index }}" name="dimension_scores[{{ $dim }}]" class="cursor-pointer w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-slate-900">
                                        @foreach(config('vokalearn.p5_predicates') as $code => $label)
                                            <option value="{{ $code }}" @selected($code === 'BSH')>{{ $code }}: {{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <x-button type="submit" size="sm" class="min-h-[44px]">Simpan Capaian Per Dimensi</x-button>
                    </form>
                    <div class="flex flex-wrap gap-2">
                        @foreach($students as $st)
                            <a href="{{ route('homeroom.p5.pdf', $st) }}" class="min-h-[44px] inline-flex items-center px-3 py-2 rounded-xl bg-white border border-[#647894] text-[#0B2D5C] font-semibold hover:bg-[#EBF2FA] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                Cetak P5 {{ $st->user->name }} (PDF)
                            </a>
                        @endforeach
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada projek P5" description="Tambahkan tema dan judul projek P5 di formulir atas." />
            @endforelse
        </div>
    </x-card>
</x-app-layout>
