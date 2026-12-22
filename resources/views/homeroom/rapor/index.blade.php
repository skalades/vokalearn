@php $isHomeroomRole = auth()->user()->hasRole('wali-kelas') && ! request()->routeIs('homeroom.p5.*'); @endphp
<x-app-layout :title="$isHomeroomRole ? 'Leger, Rapor Digital SMK & P5 | Wali Kelas' : 'Projek & Rapor P5 | Koordinator'">
    <x-page-header :title="$isHomeroomRole ? 'Penarikan Nilai, Leger, Rapor & P5' : 'Pengelolaan Projek & Rapor P5'" :subtitle="'Kelas: ' . ($schoolClass?->name ?? 'Semua Tingkat') . ' | Semester: ' . ($activeYear?->label ?? '-')">
        <form method="GET" action="{{ $isHomeroomRole ? route('homeroom.rapor.index') : route('homeroom.p5.index') }}" class="flex flex-wrap items-center gap-2">
            @if($isHomeroomRole && ($homeroomClasses ?? collect())->count() > 1)
                <select name="class_id" aria-label="Pilih Kelas" onchange="this.form.submit()" class="rounded-xl border border-white/20 bg-white/10 text-white px-3 py-2 text-xs font-bold">
                    @foreach($homeroomClasses as $hc)
                        <option value="{{ $hc->id }}" class="text-slate-900" @selected($schoolClass?->id === $hc->id)>{{ $hc->name }}</option>
                    @endforeach
                </select>
            @elseif($isHomeroomRole && $schoolClass)
                <input type="hidden" name="class_id" value="{{ $schoolClass->id }}">
            @endif
            <select name="academic_year_id" aria-label="Pilih Tahun Ajaran" onchange="this.form.submit()" class="cursor-pointer rounded-xl border border-white/20 bg-white/10 text-white px-3 py-2 text-xs font-bold">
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
                   class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-[#EBF2FA] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs focus-visible:outline-2 focus-visible:outline-[#FBBF24]">
                    <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 5h18M9 3v18"/></svg>
                    <span>Buku Leger (Spreadsheet)</span>
                </a>
                @if(! $isViewingOtherClassArchive)
                    <form action="{{ route('homeroom.rapor.generate') }}" method="POST">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $schoolClass->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                        <x-button type="submit" variant="lime">Tarik Nilai &amp; Bentuk Leger</x-button>
                    </form>
                    <form action="{{ route('homeroom.rapor.publish-all') }}" method="POST">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $schoolClass->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                        <x-button type="submit" variant="primary">Rilis Semua Rapor Kelas</x-button>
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
        <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-400/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div>
                <p class="font-extrabold text-amber-950">{{ $pendingRevisionCount }} pengajuan perbaikan biodata atau nilai siswa menunggu persetujuan</p>
                <p class="text-amber-900 mt-0.5">Termasuk pengajuan koreksi nilai dari semester sebelumnya. Setiap persetujuan tercatat di Audit Log.</p>
            </div>
            <a href="{{ route('homeroom.revisions.index') }}"
               class="min-h-[40px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-extrabold shrink-0 hover:bg-[#15488A]">
                Tinjau Pengajuan
            </a>
        </div>
    @endif

    <x-card title="Tanda Tangan & NIP Rapor (Wali Kelas & Kepala Sekolah)" subtitle="Perbarui nama, NIP, serta unggah PNG transparan atau JPG/WEBP (maks 2 MB) agar otomatis tampil pada PDF rapor." class="mb-6">
        <form action="{{ route('homeroom.rapor.signatures.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div class="grid md:grid-cols-2 gap-4">
                <!-- Tanda Tangan & NIP Wali Kelas Aktif -->
                <div class="p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-200/80 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-[#0B2D5C]">Wali Kelas Saat Ini</p>
                            <p class="text-[11px] text-slate-600 mt-0.5">{{ auth()->user()->name }}</p>
                        </div>
                        <x-badge :variant="$teacher?->signature_path ? 'aktif' : 'draft'" size="xs" :dot="false">
                            {{ $teacher?->signature_path ? 'TTD Tersimpan' : 'Belum ada TTD' }}
                        </x-badge>
                    </div>

                    @if($teacher)
                        <div class="grid sm:grid-cols-2 gap-2">
                            <div>
                                <label for="teacher-name-{{ $teacher->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">Nama Wali Kelas</label>
                                <input id="teacher-name-{{ $teacher->id }}" type="text" name="teachers[{{ $teacher->id }}][name]" value="{{ $teacher->user?->name }}"
                                       class="w-full min-h-[40px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="teacher-nip-{{ $teacher->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">NIP Wali Kelas</label>
                                <input id="teacher-nip-{{ $teacher->id }}" type="text" name="teachers[{{ $teacher->id }}][nip]" value="{{ $teacher->nip }}" placeholder="Isi NIP jika ada"
                                       class="w-full min-h-[40px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono text-slate-900">
                            </div>
                        </div>

                        @if($teacher->signature_path)
                            <div class="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-3">
                                <img src="{{ \App\Services\SchoolStorageService::secureUrl($teacher->signature_path, inline: true) }}"
                                     alt="Preview Tanda Tangan Wali Kelas"
                                     class="max-h-14 max-w-[180px] object-contain">
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-700 cursor-pointer shrink-0">
                                    <input type="checkbox" name="remove_teacher_signatures[{{ $teacher->id }}]" value="1" class="rounded border-rose-400 text-rose-700">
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
                <div class="p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-200/80 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-[#0B2D5C]">Kepala Sekolah (Default)</p>
                            <p class="text-[11px] text-slate-600 mt-0.5">{{ $school?->headmaster_name ?? 'Kepala Sekolah' }}</p>
                        </div>
                        <x-badge :variant="$school?->headmaster_signature_path ? 'aktif' : 'draft'" size="xs" :dot="false">
                            {{ $school?->headmaster_signature_path ? 'TTD Tersimpan' : 'Belum ada TTD' }}
                        </x-badge>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-2">
                        <div>
                            <label for="headmaster_name" class="block text-[11px] font-bold text-slate-700 mb-1">Nama Kepala Sekolah</label>
                            <input id="headmaster_name" type="text" name="headmaster_name" value="{{ $school?->headmaster_name }}"
                                   class="w-full min-h-[40px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                        </div>
                        <div>
                            <label for="headmaster_nip" class="block text-[11px] font-bold text-slate-700 mb-1">NIP Kepala Sekolah</label>
                            <input id="headmaster_nip" type="text" name="headmaster_nip" value="{{ $school?->headmaster_nip }}" placeholder="Isi NIP Kepala Sekolah"
                                   class="w-full min-h-[40px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono text-slate-900">
                        </div>
                    </div>

                    @if($school?->headmaster_signature_path)
                        <div class="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-3">
                            <img src="{{ \App\Services\SchoolStorageService::secureUrl($school->headmaster_signature_path, inline: true) }}"
                                 alt="Preview Tanda Tangan Kepala Sekolah"
                                 class="max-h-14 max-w-[180px] object-contain">
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-700 cursor-pointer shrink-0">
                                <input type="checkbox" name="remove_headmaster_signature" value="1" class="rounded border-rose-400 text-rose-700">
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
                        <p class="text-[11px] text-slate-600 mt-0.5">Wali kelas saat ini dapat melengkapi atau memperbaiki nama, NIP, dan tanda tangan wali kelas sebelumnya agar cetakan arsip rapor tetap akurat.</p>
                    </div>
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach($historicalHomeroomTeachers as $histTeacher)
                            <div class="p-3.5 rounded-xl bg-white border border-slate-300/80 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-extrabold text-[#0B2D5C]">{{ $histTeacher->user?->name ?? 'Wali Kelas Sebelumnya' }}</p>
                                        <p class="text-[11px] text-slate-600 mt-0.5">Arsip: {{ $histTeacher->signed_periods_label ?: 'Semester sebelumnya' }}</p>
                                    </div>
                                    <x-badge variant="info" size="xs" :dot="false">Wali Sebelumnya</x-badge>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-2">
                                    <div>
                                        <label for="teacher-name-{{ $histTeacher->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">Nama Wali Sebelumnya</label>
                                        <input id="teacher-name-{{ $histTeacher->id }}" type="text" name="teachers[{{ $histTeacher->id }}][name]" value="{{ $histTeacher->user?->name }}"
                                               class="w-full min-h-[40px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                                    </div>
                                    <div>
                                        <label for="teacher-nip-{{ $histTeacher->id }}" class="block text-[11px] font-bold text-slate-700 mb-1">NIP Wali Sebelumnya</label>
                                        <input id="teacher-nip-{{ $histTeacher->id }}" type="text" name="teachers[{{ $histTeacher->id }}][nip]" value="{{ $histTeacher->nip }}" placeholder="Isi NIP jika ada"
                                               class="w-full min-h-[40px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono text-slate-900">
                                    </div>
                                </div>

                                @if($histTeacher->signature_path)
                                    <div class="p-2.5 rounded-lg bg-[#F3F6FB] border border-slate-200 flex items-center justify-between gap-3">
                                        <img src="{{ \App\Services\SchoolStorageService::secureUrl($histTeacher->signature_path, inline: true) }}"
                                             alt="Preview Tanda Tangan {{ $histTeacher->user?->name }}"
                                             class="max-h-14 max-w-[180px] object-contain">
                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-700 cursor-pointer shrink-0">
                                            <input type="checkbox" name="remove_teacher_signatures[{{ $histTeacher->id }}]" value="1" class="rounded border-rose-400 text-rose-700">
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

            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-[11px] text-slate-600">Semua perubahan nama, NIP, dan tanda tangan otomatis tercatat di Audit Log dan diterapkan ke cetakan PDF rapor.</p>
                <x-button type="submit" variant="primary" size="sm" class="min-h-[42px]">Simpan Data &amp; Tanda Tangan</x-button>
            </div>
        </form>
    </x-card>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="space-y-6">
            <x-card title="Impor Lembar Nilai Guru Mapel & Ekskul (.xlsx)" subtitle="Unggah satu atau beberapa berkas Daftar Nilai Capaian Hasil Belajar maupun Nilai Ekstrakurikuler sekaligus.">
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
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[11px] text-slate-600">Sistem otomatis membersihkan anomali header, mengenali guru mapel, mengunci nilai akhir, dan menyinkronkan rapor.</p>
                        <x-button type="submit" variant="primary" size="sm">Impor Berkas Nilai</x-button>
                    </div>
                </form>
            </x-card>

            <x-card title="Daftar Siswa & Riwayat Lintas Kelas" subtitle="Buka rekam jejak lengkap nilai, grafik, dan arsip rapor dari Kelas X sampai sekarang.">
                <x-slot:headerActions>
                    <a href="{{ route('homeroom.revisions.index') }}" class="text-xs font-bold text-[#0B2D5C] hover:underline">
                        Antrean Revisi ({{ $pendingRevisionCount ?? 0 }})
                    </a>
                </x-slot:headerActions>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto text-xs">
                    @forelse($students as $st)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0B2D5C] truncate">{{ $st->user->name }}</p>
                                <p class="text-[11px] font-mono text-slate-600">NISN {{ $st->nisn }}</p>
                            </div>
                            <a href="{{ route('homeroom.students.history', $st) }}"
                               class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-lg bg-[#EBF2FA] hover:bg-[#D7E6F5] border border-[#0B2D5C]/20 text-[#0B2D5C] font-bold shrink-0">
                                Riwayat &amp; Grafik
                            </a>
                        </div>
                    @empty
                        <x-empty-state title="Belum ada siswa aktif pada kelas ini" />
                    @endforelse
                </div>
            </x-card>

            <x-card title="Status Setoran Nilai Guru Mapel">
                <div class="space-y-2 text-xs">
                    @forelse($courseClasses as $cc)
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div>
                                <p class="font-bold">{{ $cc->subject->name }}</p>
                                <p class="text-[11px] text-slate-600">Guru: {{ $cc->teacher->user->name }}</p>
                            </div>
                            <x-badge :variant="$cc->locked_count > 0 ? 'locked' : 'warning'" size="xs">
                                {{ $cc->locked_count > 0 ? "Terkunci ({$cc->locked_count} siswa)" : 'Belum Setor' }}
                            </x-badge>
                        </div>
                    @empty
                        <x-empty-state title="Tidak ada mapel aktif pada tahun ajaran ini" description="Pilih tahun ajaran lain pada dropdown di atas untuk melihat rapor historis siswa." />
                    @endforelse
                </div>
            </x-card>
        </div>

        <x-card title="Rapor Digital Siswa (Kurikulum Merdeka SMK)">
            <div class="space-y-3 text-xs">
                @forelse($reportCards as $rc)
                    @php
                        $isHistoricalClass = $schoolClass && (int) $rc->class_id !== (int) $schoolClass->id;
                    @endphp
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('homeroom.students.history', $rc->student) }}" class="font-bold text-[#0B2D5C] hover:underline">{{ $rc->student->user->name }}</a>
                                    @if($isHistoricalClass)
                                        <x-badge variant="info" size="xs" :dot="false">Arsip {{ $rc->schoolClass?->name }}</x-badge>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-600 mt-0.5">
                                    Fase {{ $rc->phase }} &bull; S/I/A: {{ $rc->sick_days }}/{{ $rc->permission_days }}/{{ $rc->absent_days }} &bull; Wali saat itu: {{ $rc->homeroomTeacher?->user?->name ?? '-' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('homeroom.students.history', $rc->student) }}" class="min-h-[36px] inline-flex items-center px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[#0B2D5C] font-bold hover:bg-[#EBF2FA]">Riwayat &amp; Nilai</a>
                                <a href="{{ route('homeroom.rapor.pdf', $rc) }}" class="min-h-[36px] inline-flex items-center px-2.5 py-1 rounded-lg bg-[#0B2D5C] text-[#FBBF24] font-bold hover:bg-[#15488A]">PDF</a>
                                @if(!$rc->published_at)
                                    <form action="{{ route('homeroom.rapor.publish', $rc) }}" method="POST">
                                        @csrf
                                        <x-button type="submit" size="xs" variant="success">Rilis</x-button>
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
                        <details class="text-[11px]" x-data="{ extras: @js($extrasList), achs: @js($achsList) }">
                            <summary class="cursor-pointer font-semibold text-[#0B2D5C] hover:underline">Edit Ekskul, Prestasi, Catatan &amp; Keputusan</summary>
                            <form action="{{ route('homeroom.rapor.update', $rc) }}" method="POST" class="mt-2 space-y-2.5 p-2.5 rounded-lg bg-white border border-slate-200">
                                @csrf @method('PUT')
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-700">Ekstrakurikuler</span>
                                        <button type="button" @click="extras.push({name:'', predicate:'Baik', notes:''})" class="text-[10px] font-bold text-[#0B2D5C] hover:underline">+ Tambah Ekskul</button>
                                    </div>
                                    <template x-for="(ex, i) in extras" :key="'ex-'+i">
                                        <div class="grid sm:grid-cols-3 gap-1.5 items-center">
                                            <input type="text" :name="'extracurriculars['+i+'][name]'" x-model="ex.name" placeholder="Nama Ekskul" class="rounded-lg border border-slate-300 px-2 py-1">
                                            <input type="text" :name="'extracurriculars['+i+'][predicate]'" x-model="ex.predicate" placeholder="Predikat" class="rounded-lg border border-slate-300 px-2 py-1">
                                            <div class="flex gap-1">
                                                <input type="text" :name="'extracurriculars['+i+'][notes]'" x-model="ex.notes" placeholder="Keterangan" class="w-full rounded-lg border border-slate-300 px-2 py-1">
                                                <button type="button" x-show="extras.length > 1" @click="extras.splice(i, 1)" class="px-2 rounded-lg bg-rose-50 text-rose-600 font-bold">&times;</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-700">Prestasi</span>
                                        <button type="button" @click="achs.push({title:'', level:''})" class="text-[10px] font-bold text-[#0B2D5C] hover:underline">+ Tambah Prestasi</button>
                                    </div>
                                    <template x-for="(ac, i) in achs" :key="'ac-'+i">
                                        <div class="grid sm:grid-cols-2 gap-1.5 items-center">
                                            <input type="text" :name="'achievements['+i+'][title]'" x-model="ac.title" placeholder="Judul Prestasi (Opsional)" class="rounded-lg border border-slate-300 px-2 py-1">
                                            <div class="flex gap-1">
                                                <input type="text" :name="'achievements['+i+'][level]'" x-model="ac.level" placeholder="Tingkat (Kota/Provinsi)" class="w-full rounded-lg border border-slate-300 px-2 py-1">
                                                <button type="button" x-show="achs.length > 1" @click="achs.splice(i, 1)" class="px-2 rounded-lg bg-rose-50 text-rose-600 font-bold">&times;</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <textarea name="homeroom_notes" rows="2" placeholder="Catatan Wali Kelas..." class="w-full rounded-lg border border-slate-300 px-2 py-1">{{ $rc->homeroom_notes }}</textarea>
                                <div class="grid sm:grid-cols-2 gap-2">
                                    <select name="promotion_decision" class="rounded-lg border border-slate-300 px-2 py-1">
                                        <option value="lanjut_semester" @selected($rc->promotion_decision === 'lanjut_semester')>Lanjut Semester</option>
                                        <option value="naik_kelas" @selected($rc->promotion_decision === 'naik_kelas')>Naik Kelas</option>
                                        <option value="tinggal_kelas" @selected($rc->promotion_decision === 'tinggal_kelas')>Tinggal Kelas</option>
                                        <option value="lulus" @selected($rc->promotion_decision === 'lulus')>Lulus</option>
                                    </select>
                                    <x-button type="submit" size="xs" variant="primary">Simpan Data Rapor</x-button>
                                </div>
                            </form>
                        </details>
                    </div>
                @empty
                    <x-empty-state title="Belum ada leger rapor pada tahun ajaran ini" description="Pilih tahun ajaran lain yang memiliki label (N rapor) atau klik Tarik Nilai & Bentuk Leger." />
                @endforelse
            </div>
        </x-card>
    </div>
    @endif

    <!-- Modul P5 -->
    <x-card title="Rapor P5 (Projek Penguatan Profil Pelajar Pancasila)">
        <form action="{{ route('homeroom.p5.store') }}" method="POST" class="grid md:grid-cols-6 gap-2 mb-4 text-xs">
            @csrf
            @if($schoolClass)
                <input type="hidden" name="grade_level" value="{{ $schoolClass->grade_level }}">
            @else
                <select name="grade_level" aria-label="Tingkat Kelas" class="rounded-xl border border-slate-300 px-3 py-2">
                    @foreach([10 => 'Kelas X', 11 => 'Kelas XI', 12 => 'Kelas XII', 13 => 'Kelas XIII'] as $gl => $glLabel)
                        <option value="{{ $gl }}">{{ $glLabel }}</option>
                    @endforeach
                </select>
            @endif
            <input type="text" name="theme" placeholder="Tema P5 (cth: Kebekerjaan)" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="title" placeholder="Judul Projek P5" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="dimensions" value="Bernalar Kritis, Kreatif, Gotong Royong" required class="rounded-xl border border-slate-300 px-3 py-2" placeholder="Dimensi (pisah koma)">
            <input type="text" name="elements" placeholder="Elemen P5 (opsional, pisah koma)" class="rounded-xl border border-slate-300 px-3 py-2">
            <x-button type="submit" size="sm">+ Tambah Projek P5</x-button>
        </form>

        @foreach($p5Projects as $proj)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 mb-3 text-xs space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <span class="font-bold text-[#0B2D5C]">{{ $proj->title }}</span>
                        <span class="text-slate-500">({{ $proj->theme }})</span>
                        @if(!empty($proj->elements))
                            <p class="text-[11px] text-slate-500 mt-0.5">Elemen: {{ implode(', ', $proj->elements) }}</p>
                        @endif
                    </div>
                    <form action="{{ route('homeroom.p5.destroy', $proj) }}" method="POST" onsubmit="return confirm('Hapus projek P5 ini?')">
                        @csrf @method('DELETE')
                        <x-button type="submit" size="xs" variant="danger-outline">Hapus Projek</x-button>
                    </form>
                </div>
                <details>
                    <summary class="cursor-pointer text-[11px] font-semibold text-[#0B2D5C] hover:underline">Edit Tema, Dimensi &amp; Elemen P5</summary>
                    <form action="{{ route('homeroom.p5.update', $proj) }}" method="POST" class="mt-2 grid md:grid-cols-5 gap-2">
                        @csrf @method('PUT')
                        <input type="text" name="theme" value="{{ $proj->theme }}" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                        <input type="text" name="title" value="{{ $proj->title }}" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                        <input type="text" name="dimensions" value="{{ implode(', ', $proj->dimensions ?? []) }}" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                        <input type="text" name="elements" value="{{ implode(', ', $proj->elements ?? []) }}" placeholder="Elemen (pisah koma)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                        <x-button type="submit" size="xs">Simpan Perubahan</x-button>
                    </form>
                </details>
                <form action="{{ route('homeroom.p5.assess', $proj) }}" method="POST" class="space-y-2">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-2">
                        <select name="student_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->user->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Catatan proses P5..." class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-2">
                        @foreach($proj->dimensions as $dim)
                            <div class="p-2 rounded-lg bg-white border border-slate-200">
                                <label class="text-[10px] font-bold text-slate-600 block mb-1">{{ $dim }}</label>
                                <select name="dimension_scores[{{ $dim }}]" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    @foreach(config('vokalearn.p5_predicates') as $code => $label)
                                        <option value="{{ $code }}" @selected($code === 'BSH')>{{ $code }}: {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                    <x-button type="submit" size="xs">Simpan Capaian Per Dimensi</x-button>
                </form>
                <div class="flex flex-wrap gap-2">
                    @foreach($students as $st)
                        <a href="{{ route('homeroom.p5.pdf', $st) }}" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold hover:bg-[#EBF2FA]">
                            Cetak P5 {{ $st->user->name }} (PDF)
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </x-card>
</x-app-layout>
