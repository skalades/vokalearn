<x-app-layout title="Pengguna, Import Excel/CSV & Dapodik | Admin Sekolah">
    <x-page-header title="Manajemen Pengguna, Import & e-Rapor" subtitle="Kelola akun Guru, Siswa, Orang Tua, Import Excel/CSV kompatibel Dapodik, dan Ekspor format e-Rapor SMK.">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.users.erapor.export', ['format' => 'xlsx']) }}" class="px-4 py-2 rounded-xl bg-[#FBBF24] text-[#0B2D5C] text-xs font-extrabold">
                Ekspor Excel e-Rapor SMK
            </a>
            <a href="{{ route('admin.users.erapor.export') }}" class="px-3 py-2 rounded-xl bg-white/10 border border-white/20 text-white text-xs font-bold">
                Ekspor CSV
            </a>
        </div>
    </x-page-header>

    <div class="grid lg:grid-cols-3 gap-6 mb-6">
        <x-card title="Tambah Guru / Tendik">
            <form action="{{ route('admin.users.teachers.store') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama Lengkap & Gelar" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="email" name="email" placeholder="Email" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="password" name="password" placeholder="Password Awal" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <select name="role" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="guru-mapel">Guru Mapel</option>
                    <option value="wali-kelas">Wali Kelas</option>
                    <option value="kepala-jurusan">Kepala Jurusan</option>
                    <option value="guru-piket">Guru Piket / BK</option>
                    <option value="kepala-sekolah">Kepala Sekolah</option>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="nip" placeholder="NIP (Opsional)" class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="nuptk" placeholder="NUPTK (Opsional)" class="rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="phone_wa" placeholder="No. WA (628...)" class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="specialization" placeholder="Bidang / Mapel" class="rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <x-button type="submit" size="sm" class="w-full">Simpan Akun Guru</x-button>
            </form>
        </x-card>

        <x-card title="Tambah Siswa + Akun Orang Tua">
            <form action="{{ route('admin.users.students.store') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama Siswa" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="nis" placeholder="NIS" required class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="nisn" placeholder="NISN" required class="rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="class_id" required class="rounded-xl border border-slate-300 px-2.5 py-2">
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="entry_year" value="{{ now()->year }}" class="rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <input type="email" name="email" placeholder="Email Siswa" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="password" name="password" placeholder="Password Awal" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="text" name="parent_name" placeholder="Nama Orang Tua / Wali (Opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="text" name="parent_phone_wa" placeholder="No. WA Orang Tua (628...)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="email" name="parent_email" placeholder="Email Portal Orang Tua (bisa sama utk kakak/adik)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <x-button type="submit" size="sm" class="w-full">Daftarkan Siswa</x-button>
            </form>
        </x-card>

        <x-card title="Import Massal Excel / CSV (Dapodik)">
            <div class="space-y-4 text-xs">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-[#0B2D5C]">1. Import Siswa (.xlsx / .csv)</span>
                        <div class="flex items-center gap-2 text-[11px] font-bold text-[#0B2D5C]">
                            <a href="{{ route('admin.users.template', ['type' => 'students', 'format' => 'xlsx']) }}" class="underline">XLSX</a>
                            <a href="{{ route('admin.users.template', 'students') }}" class="underline">CSV</a>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Kolom: <code>nama, email, nis, nisn, kelas, no_hp_ortu</code> (mendukung <code>nipd</code> &amp; <code>rombel</code> Dapodik).
                    </p>
                    <form action="{{ route('admin.users.students.import') }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <x-file-picker
                            id="admin-import-students-file"
                            name="csv_file"
                            accept=".csv,.txt,.xlsx,.xls"
                            button-text="Pilih Berkas Siswa"
                            empty-text="Belum ada berkas dipilih"
                            button-variant="lime"
                        />
                        <x-button type="submit" variant="primary" size="sm" class="w-full">Import Siswa</x-button>
                    </form>
                </div>

                <hr class="border-slate-200">

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-[#0B2D5C]">2. Import Guru (.xlsx / .csv)</span>
                        <div class="flex items-center gap-2 text-[11px] font-bold text-[#0B2D5C]">
                            <a href="{{ route('admin.users.template', ['type' => 'teachers', 'format' => 'xlsx']) }}" class="underline">XLSX</a>
                            <a href="{{ route('admin.users.template', 'teachers') }}" class="underline">CSV</a>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Kolom: <code>nama, email, nip, nuptk, role, no_hp, bidang</code>.
                    </p>
                    <form action="{{ route('admin.users.teachers.import') }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <x-file-picker
                            id="admin-import-teachers-file"
                            name="teacher_file"
                            accept=".csv,.txt,.xlsx,.xls"
                            button-text="Pilih Berkas Guru"
                            empty-text="Belum ada berkas dipilih"
                            button-variant="secondary"
                        />
                        <x-button type="submit" variant="secondary" size="sm" class="w-full">Import Guru</x-button>
                    </form>
                </div>

                <hr class="border-slate-200">

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-[#0B2D5C]">3. Import Nilai Mapel &amp; Ekskul (.xlsx)</span>
                        <a href="{{ route('admin.users.raport-leger.backup') }}" class="text-[11px] font-bold text-[#0B2D5C] underline">Backup Leger</a>
                    </div>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Mendukung banyak berkas <code>Daftar Nilai Capaian Hasil Belajar</code> &amp; <code>Nilai Ekstrakurikuler</code> sekaligus.
                    </p>
                    <form action="{{ route('admin.users.subject-grades.import') }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <x-file-picker
                            id="admin-import-subject-grades-files"
                            name="grade_files[]"
                            accept=".xlsx,.xls"
                            :multiple="true"
                            button-text="Pilih Berkas Nilai"
                            empty-text="Belum ada berkas dipilih"
                        />
                        <x-button type="submit" variant="primary" size="sm" class="w-full">Impor Nilai &amp; Sinkron Rapor</x-button>
                    </form>
                </div>
            </div>
        </x-card>
    </div>

    <x-card title="Daftar Guru & Tendik" :noPadding="true" class="mb-6">
        <x-table-container>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; Email</th>
                        <th class="px-4 py-3">NIP</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach(($staffUsers ?? $teachers->pluck('user')) as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-bold">{{ $u->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $u->email }}</p>
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-[11px] text-[#0B2D5C] hover:underline">Edit / Reset Sandi</summary>
                                    <div class="mt-1.5 space-y-2 p-2 rounded-lg bg-slate-50 border border-slate-200">
                                        <form action="{{ route('admin.users.staff.update', $u) }}" method="POST" class="grid grid-cols-2 gap-1.5">
                                            @csrf @method('PUT')
                                            <input type="text" name="name" value="{{ $u->name }}" required class="col-span-2 rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                            <select name="role" class="rounded border border-slate-300 px-1.5 py-1 text-[11px] bg-white">
                                                @foreach(['guru-mapel' => 'Guru Mapel', 'wali-kelas' => 'Wali Kelas', 'kepala-jurusan' => 'Kepala Jurusan', 'guru-piket' => 'Guru Piket / BK', 'kepala-sekolah' => 'Kepala Sekolah'] as $rk => $rl)
                                                    <option value="{{ $rk }}" @selected($u->role === $rk)>{{ $rl }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="phone_wa" value="{{ $u->phone_wa }}" placeholder="No. WA" class="rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                            <input type="text" name="nip" value="{{ $u->teacher?->nip }}" placeholder="NIP" class="rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                            <input type="text" name="specialization" value="{{ $u->teacher?->specialization }}" placeholder="Bidang" class="rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                            <x-button type="submit" size="xs" variant="primary" class="col-span-2">Simpan Perubahan</x-button>
                                        </form>
                                        <form action="{{ route('admin.users.reset-password', $u) }}" method="POST" class="flex gap-1.5 pt-1 border-t border-slate-200">
                                            @csrf
                                            <input type="password" name="new_password" minlength="8" required placeholder="Sandi baru (min 8)" class="flex-1 rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                            <x-button type="submit" size="xs" variant="secondary">Reset Sandi</x-button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                            <td class="px-4 py-3 font-mono">{{ $u->teacher?->nip ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $u->roleLabel() }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$u->is_active ? 'aktif' : 'nonaktif'" size="xs">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right space-y-1">
                                <form action="{{ route('admin.users.toggle', $u) }}" method="POST">
                                    @csrf
                                    <x-button type="submit" size="xs" variant="secondary">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                </form>
                                <form action="{{ route('admin.users.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $u->name }} secara permanen?')">
                                    @csrf @method('DELETE')
                                    <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-table-container>
    </x-card>

    <x-card title="Daftar Siswa Terdaftar" :noPadding="true">
        <div class="p-4 border-b border-slate-100">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid sm:grid-cols-5 gap-2 text-xs">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, NIS, NISN..." class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-1.5">
                <select name="class_id" class="rounded-xl border border-slate-300 px-2.5 py-1.5">
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-xl border border-slate-300 px-2.5 py-1.5">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Akun Nonaktif</option>
                    <option value="lulus" @selected(request('status') === 'lulus')>Lulus (Alumni)</option>
                    <option value="pindah" @selected(request('status') === 'pindah')>Pindah</option>
                    <option value="keluar" @selected(request('status') === 'keluar')>Keluar</option>
                </select>
                <x-button type="submit" size="xs" variant="secondary">Cari / Filter</x-button>
            </form>
        </div>
        <x-table-container>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">NISN / NIS</th>
                        <th class="px-4 py-3">Nama Siswa</th>
                        <th class="px-4 py-3">Kelas &amp; Jurusan</th>
                        <th class="px-4 py-3">WA Ortu</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Akun &amp; Kelola</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($students as $st)
                        <tr>
                            <td class="px-4 py-3 font-mono">{{ $st->nisn }} / {{ $st->nis }}</td>
                            <td class="px-4 py-3">
                                <p class="font-bold">{{ $st->user->name }}</p>
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-[10px] text-[#0B2D5C] hover:underline">Edit Data</summary>
                                    <form action="{{ route('admin.users.students.update', $st) }}" method="POST" class="mt-1.5 grid grid-cols-2 gap-1.5 p-2 rounded-lg bg-slate-50 border border-slate-200">
                                        @csrf @method('PUT')
                                        <input type="text" name="name" value="{{ $st->user->name }}" required class="col-span-2 rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                        <select name="class_id" class="rounded border border-slate-300 px-1.5 py-1 text-[11px] bg-white">
                                            @foreach($classes as $c)
                                                <option value="{{ $c->id }}" @selected($st->current_class_id == $c->id)>{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="status" class="rounded border border-slate-300 px-1.5 py-1 text-[11px] bg-white">
                                            @foreach(['aktif','lulus','pindah','keluar'] as $opt)
                                                <option value="{{ $opt }}" @selected($st->status === $opt)>{{ ucfirst($opt) }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="parent_phone_wa" value="{{ $st->parent_phone_wa }}" placeholder="WA Ortu" class="rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                        <input type="email" name="parent_email" value="{{ $st->parentUser?->email }}" placeholder="Email Ortu (tautkan/buat)" class="rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                        <x-button type="submit" size="xs" variant="primary" class="col-span-2">Simpan</x-button>
                                    </form>
                                    <form action="{{ route('admin.users.reset-password', $st->user) }}" method="POST" class="mt-1.5 flex gap-1.5 p-2 rounded-lg bg-slate-50 border border-slate-200">
                                        @csrf
                                        <input type="password" name="new_password" minlength="8" required placeholder="Sandi baru (min 8)" class="flex-1 rounded border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                        <x-button type="submit" size="xs" variant="secondary">Reset Sandi</x-button>
                                    </form>
                                </details>
                            </td>
                            <td class="px-4 py-3">{{ $st->currentClass?->name ?? '-' }} ({{ $st->major->code }})</td>
                            <td class="px-4 py-3 font-mono">{{ $st->parent_phone_wa ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if(! $st->user->is_active)
                                    <x-badge variant="nonaktif">Nonaktif</x-badge>
                                @else
                                    <x-badge :variant="$st->is_on_pkl ? 'sedang_pkl' : $st->status">
                                        {{ $st->is_on_pkl ? 'Sedang PKL' : ucfirst($st->status) }}
                                    </x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-y-1">
                                <form action="{{ route('admin.users.toggle', $st->user) }}" method="POST">
                                    @csrf
                                    <x-button type="submit" size="xs" variant="secondary">{{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>
                                </form>
                                @if(!empty($st->face_descriptor))
                                    <form action="{{ route('admin.users.students.reset-face', $st) }}" method="POST">
                                        @csrf
                                        <x-button type="submit" size="xs" variant="danger-outline">Reset Wajah</x-button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.users.destroy', $st->user) }}" method="POST" onsubmit="return confirm('Hapus akun siswa {{ $st->user->name }}?')">
                                    @csrf @method('DELETE')
                                    <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-table-container>
        <div class="p-4">{{ $students->links() }}</div>
    </x-card>
</x-app-layout>
