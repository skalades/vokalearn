<x-app-layout title="Master Akademik & Kurikulum — Admin Sekolah">
    <x-page-header title="Master Akademik & Kurikulum SMK" subtitle="Tahun ajaran, jurusan 3/4 tahun, kelas X-XIII, mapel umum/kejuruan, serta pemetaan CP/TP/KKTP." />

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <!-- Tahun Ajaran -->
        <x-card title="Tahun Ajaran & Semester">
            <form action="{{ route('admin.academic.years.store') }}" method="POST" class="grid grid-cols-2 sm:grid-cols-3 gap-2 mb-4 text-xs">
                @csrf
                <input type="text" name="name" placeholder="2026/2027" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="semester" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="ganjil">Ganjil</option>
                    <option value="genap">Genap</option>
                </select>
                <label class="inline-flex items-center gap-1.5 px-2">
                    <input type="checkbox" name="is_active" value="1"> Aktifkan
                </label>
                <div>
                    <label class="text-[10px] text-slate-500 block">Mulai Semester</label>
                    <input type="date" name="start_date" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="text-[10px] text-slate-500 block">Akhir Semester</label>
                    <input type="date" name="end_date" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5">
                </div>
                <div>
                    <label class="text-[10px] text-slate-500 block">Rilis Rapor (Opsional)</label>
                    <input type="datetime-local" name="report_release_at" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5">
                </div>
                <div class="col-span-2 sm:col-span-3 flex justify-end">
                    <x-button type="submit" size="sm">+ Tambah Tahun Ajaran</x-button>
                </div>
            </form>
            <div class="space-y-2">
                @foreach($academicYears as $ay)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold">{{ $ay->label }}</span>
                                @if($ay->report_release_at)
                                    <span class="text-[11px] text-slate-500 ml-1.5">&bull; Rilis rapor: {{ $ay->report_release_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if($ay->is_active)
                                    <x-badge variant="aktif">Aktif</x-badge>
                                @else
                                    <form action="{{ route('admin.academic.years.activate', $ay) }}" method="POST">
                                        @csrf
                                        <x-button type="submit" size="xs" variant="secondary">Aktifkan</x-button>
                                    </form>
                                    <form action="{{ route('admin.academic.years.destroy', $ay) }}" method="POST" onsubmit="return confirm('Hapus tahun ajaran ini?')">
                                        @csrf @method('DELETE')
                                        <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <details>
                            <summary class="cursor-pointer text-[11px] font-bold text-[#0B2D5C] hover:underline">Edit Tanggal &amp; Jadwal Rilis Rapor</summary>
                            <form action="{{ route('admin.academic.years.update', $ay) }}" method="POST" class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $ay->name }}" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <select name="semester" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                    <option value="ganjil" @selected($ay->semester === 'ganjil')>Ganjil</option>
                                    <option value="genap" @selected($ay->semester === 'genap')>Genap</option>
                                </select>
                                <input type="date" name="start_date" value="{{ $ay->start_date?->format('Y-m-d') }}" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <input type="date" name="end_date" value="{{ $ay->end_date?->format('Y-m-d') }}" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <input type="datetime-local" name="report_release_at" value="{{ $ay->report_release_at?->format('Y-m-d\TH:i') }}" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <x-button type="submit" size="xs">Simpan</x-button>
                            </form>
                        </details>
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- Jurusan 3 & 4 Tahun -->
        <x-card title="Kompetensi Keahlian / Jurusan (3 & 4 Tahun)">
            <form action="{{ route('admin.academic.majors.store') }}" method="POST" class="grid grid-cols-2 gap-2 mb-4 text-xs">
                @csrf
                <input type="text" name="code" placeholder="Kode (GP/GEOTAM)" required class="rounded-xl border border-slate-300 px-3 py-2">
                <input type="text" name="name" placeholder="Nama Jurusan" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="program_duration_years" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="3">Program 3 Tahun (X–XII)</option>
                    <option value="4">Program 4 Tahun (X–XIII)</option>
                </select>
                <select name="head_teacher_id" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Kajur --</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->user->name }}</option>
                    @endforeach
                </select>
                <x-button type="submit" size="sm" class="col-span-2">+ Tambah Jurusan</x-button>
            </form>
            <div class="space-y-2">
                @foreach($majors as $m)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold">{{ $m->code }} — {{ $m->name }}</span>
                                <p class="text-[11px] text-slate-500">Kajur: {{ $m->headTeacher?->user?->name ?? '-' }}</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <x-badge variant="lime" :dot="false">{{ $m->program_duration_years }} Tahun</x-badge>
                                <form action="{{ route('admin.academic.majors.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus jurusan ini?')">
                                    @csrf @method('DELETE')
                                    <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                </form>
                            </div>
                        </div>
                        <details>
                            <summary class="cursor-pointer text-[11px] text-slate-500 hover:text-[#0B2D5C]">Edit Jurusan</summary>
                            <form action="{{ route('admin.academic.majors.update', $m) }}" method="POST" class="mt-1.5 grid grid-cols-2 gap-1.5">
                                @csrf @method('PUT')
                                <input type="text" name="code" value="{{ $m->code }}" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <input type="text" name="name" value="{{ $m->name }}" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <select name="program_duration_years" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                    <option value="3" @selected($m->program_duration_years == 3)>3 Tahun</option>
                                    <option value="4" @selected($m->program_duration_years == 4)>4 Tahun</option>
                                </select>
                                <select name="head_teacher_id" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                    <option value="">-- Kajur --</option>
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}" @selected($m->head_teacher_id == $t->id)>{{ $t->user->name }}</option>
                                    @endforeach
                                </select>
                                <x-button type="submit" size="xs" class="col-span-2">Simpan</x-button>
                            </form>
                        </details>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <!-- Rombongan Belajar -->
        <x-card title="Kelas / Rombongan Belajar (X–XIII)">
            <form action="{{ route('admin.academic.classes.store') }}" method="POST" class="grid grid-cols-2 gap-2 mb-4 text-xs">
                @csrf
                <select name="major_id" required class="rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($majors as $m)
                        <option value="{{ $m->id }}">{{ $m->code }} ({{ $m->program_duration_years }} Thn)</option>
                    @endforeach
                </select>
                <select name="grade_level" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="10">Tingkat X (Fase E)</option>
                    <option value="11">Tingkat XI (Fase F)</option>
                    <option value="12">Tingkat XII (Fase F)</option>
                    <option value="13">Tingkat XIII (4 Tahun)</option>
                </select>
                <input type="text" name="name" placeholder="Nama Kelas (cth: X GP 2)" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="homeroom_teacher_id" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Wali Kelas --</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->user->name }}</option>
                    @endforeach
                </select>
                <x-button type="submit" size="sm" class="col-span-2">+ Tambah Kelas</x-button>
            </form>
            <div class="space-y-2 max-h-64 overflow-y-auto custom-scrollbar">
                @foreach($classes as $c)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold">{{ $c->name }}</span>
                                <span class="text-slate-500">({{ $c->major->code }} &bull; Fase {{ $c->phase }})</span>
                                <p class="text-[11px] text-slate-500">Wali: {{ $c->homeroomTeacher?->user?->name ?? '-' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-[#0B2D5C]">{{ $c->students_count }} Siswa</span>
                                <form action="{{ route('admin.academic.classes.destroy', $c) }}" method="POST" onsubmit="return confirm('Hapus kelas ini?')">
                                    @csrf @method('DELETE')
                                    <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                </form>
                            </div>
                        </div>
                        <details>
                            <summary class="cursor-pointer text-[11px] text-slate-500 hover:text-[#0B2D5C]">Edit Kelas / Wali Kelas</summary>
                            <form action="{{ route('admin.academic.classes.update', $c) }}" method="POST" class="mt-1.5 flex gap-1.5">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $c->name }}" required class="flex-1 rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <select name="homeroom_teacher_id" class="flex-1 rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                    <option value="">-- Wali Kelas --</option>
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}" @selected($c->homeroom_teacher_id == $t->id)>{{ $t->user->name }}</option>
                                    @endforeach
                                </select>
                                <x-button type="submit" size="xs">Simpan</x-button>
                            </form>
                        </details>
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- Mata Pelajaran -->
        <x-card title="Mata Pelajaran & KKTP">
            <form action="{{ route('admin.academic.subjects.store') }}" method="POST" class="grid grid-cols-2 gap-2 mb-4 text-xs">
                @csrf
                <input type="text" name="code" placeholder="Kode Mapel" required class="rounded-xl border border-slate-300 px-3 py-2">
                <input type="text" name="name" placeholder="Nama Mapel" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="category" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="umum">Kelompok Umum</option>
                    <option value="kejuruan">Kelompok Kejuruan</option>
                </select>
                <select name="major_id" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">Lintas Jurusan (Umum)</option>
                    @foreach($majors as $m)
                        <option value="{{ $m->id }}">{{ $m->code }}</option>
                    @endforeach
                </select>
                <input type="number" name="grade_level" value="10" min="10" max="13" placeholder="Tingkat" class="rounded-xl border border-slate-300 px-3 py-2">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="default_weekly_jp" value="4" placeholder="JP" class="rounded-xl border border-slate-300 px-2 py-2" title="JP/Minggu">
                    <input type="number" name="kktp" value="75" placeholder="KKTP" class="rounded-xl border border-slate-300 px-2 py-2" title="KKTP">
                </div>
                <x-button type="submit" size="sm" class="col-span-2">+ Tambah Mapel</x-button>
            </form>
            <div class="space-y-2 max-h-64 overflow-y-auto custom-scrollbar">
                @foreach($subjects as $s)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold">{{ $s->name }}</span>
                                <p class="text-[11px] text-slate-500">{{ $s->code }} &bull; Kelas {{ $s->grade_level }} &bull; KKTP {{ $s->kktp }}</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <x-badge :variant="$s->category === 'kejuruan' ? 'forest' : 'info'" :dot="false">{{ ucfirst($s->category) }}</x-badge>
                                <form action="{{ route('admin.academic.subjects.destroy', $s) }}" method="POST" onsubmit="return confirm('Hapus mapel ini?')">
                                    @csrf @method('DELETE')
                                    <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                </form>
                            </div>
                        </div>
                        <details>
                            <summary class="cursor-pointer text-[11px] text-slate-500 hover:text-[#0B2D5C]">Edit Mapel / KKTP</summary>
                            <form action="{{ route('admin.academic.subjects.update', $s) }}" method="POST" class="mt-1.5 flex gap-1.5">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $s->name }}" required class="flex-1 rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <input type="number" name="default_weekly_jp" value="{{ $s->default_weekly_jp }}" min="1" max="24" class="w-14 rounded-lg border border-slate-300 px-2 py-1 bg-white" title="JP">
                                <input type="number" name="kktp" value="{{ $s->kktp }}" min="50" max="100" class="w-16 rounded-lg border border-slate-300 px-2 py-1 bg-white" title="KKTP">
                                <x-button type="submit" size="xs">Simpan</x-button>
                            </form>
                        </details>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    <!-- Pemetaan CP & TP -->
    <x-card title="Pemetaan Capaian Pembelajaran (CP) & Tujuan Pembelajaran (TP)">
        <form action="{{ route('admin.academic.objectives.store') }}" method="POST" class="grid md:grid-cols-6 gap-2 mb-4 text-xs">
            @csrf
            <select name="subject_id" required class="md:col-span-2 rounded-xl border border-slate-300 px-3 py-2">
                @foreach($subjects as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
            <select name="grade_level" required class="rounded-xl border border-slate-300 px-3 py-2">
                <option value="10">Tingkat X</option>
                <option value="11">Tingkat XI</option>
                <option value="12">Tingkat XII</option>
                <option value="13">Tingkat XIII</option>
            </select>
            <select name="type" class="rounded-xl border border-slate-300 px-3 py-2">
                <option value="CP">CP</option>
                <option value="TP">TP</option>
            </select>
            <select name="parent_id" class="rounded-xl border border-slate-300 px-3 py-2">
                <option value="">-- Induk CP (untuk TP) --</option>
                @foreach($objectives->where('type', 'CP') as $cpOpt)
                    <option value="{{ $cpOpt->id }}">{{ $cpOpt->code }} — {{ Str::limit($cpOpt->title, 28) }}</option>
                @endforeach
            </select>
            <input type="text" name="code" placeholder="Kode (TP-01)" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="title" placeholder="Rumusan CP / TP" required class="md:col-span-5 rounded-xl border border-slate-300 px-3 py-2">
            <x-button type="submit" size="sm">+ Tambah CP/TP</x-button>
        </form>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach($objectives as $obj)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1.5">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-mono font-bold text-[#0B2D5C]">{{ $obj->code }}</span>
                        <div class="flex items-center gap-1.5">
                            <x-badge variant="lime" size="xs" :dot="false">{{ $obj->type }}</x-badge>
                            <form action="{{ route('admin.academic.objectives.destroy', $obj) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[10px] text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                    <p class="font-semibold text-slate-800">{{ $obj->title }}</p>
                    <p class="text-[11px] text-slate-500">
                        {{ $obj->subject->name }}
                        @if($obj->parent)
                            &bull; Induk: {{ $obj->parent->code }}
                        @endif
                    </p>
                    <details>
                        <summary class="cursor-pointer text-[11px] text-slate-500 hover:text-[#0B2D5C]">Edit CP/TP</summary>
                        <form action="{{ route('admin.academic.objectives.update', $obj) }}" method="POST" class="mt-1.5 space-y-1.5">
                            @csrf @method('PUT')
                            <div class="grid grid-cols-3 gap-1">
                                <input type="text" name="code" value="{{ $obj->code }}" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <select name="type" class="rounded-lg border border-slate-300 px-1.5 py-1 bg-white">
                                    <option value="CP" @selected($obj->type === 'CP')>CP</option>
                                    <option value="TP" @selected($obj->type === 'TP')>TP</option>
                                </select>
                                <select name="grade_level" class="rounded-lg border border-slate-300 px-1.5 py-1 bg-white">
                                    @foreach([10, 11, 12, 13] as $gl)
                                        <option value="{{ $gl }}" @selected((int) $obj->grade_level === $gl)>Kls {{ $gl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <select name="parent_id" class="w-full rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <option value="">-- Tanpa Induk CP --</option>
                                @foreach($objectives->where('type', 'CP')->where('id', '!=', $obj->id) as $cpOpt)
                                    <option value="{{ $cpOpt->id }}" @selected($obj->parent_id == $cpOpt->id)>{{ $cpOpt->code }} — {{ Str::limit($cpOpt->title, 28) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="title" value="{{ $obj->title }}" required class="w-full rounded-lg border border-slate-300 px-2 py-1 bg-white">
                            <x-button type="submit" size="xs" class="w-full">Simpan</x-button>
                        </form>
                    </details>
                </div>
            @endforeach
        </div>
    </x-card>
</x-app-layout>
