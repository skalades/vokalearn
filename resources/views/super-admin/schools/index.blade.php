<x-app-layout title="Manajemen Tenant Sekolah | Super Admin">
    <x-page-header title="Tenant Sekolah SMK" subtitle="Registrasi sekolah baru, atur kuota siswa/storage, dan kontrol status aktif.">
        <x-button variant="lime" onclick="document.getElementById('modal-add-school').classList.remove('hidden')">+ Tambah Sekolah</x-button>
    </x-page-header>

    <x-card :noPadding="true">
        <x-table-container>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">NPSN & Nama SMK</th>
                        <th class="px-4 py-3">Zona Waktu</th>
                        <th class="px-4 py-3">Kuota Siswa & Storage</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($schools as $school)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-900">{{ $school->name }}</p>
                                <p class="text-[11px] text-slate-500">NPSN: {{ $school->npsn }} &bull; {{ $school->email }}</p>
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-[10px] font-bold text-[#0B2D5C] hover:underline">Edit Profil</summary>
                                    <form action="{{ route('super-admin.schools.update', $school) }}" method="POST" class="mt-1.5 grid grid-cols-2 gap-1.5 max-w-xs">
                                        @csrf @method('PUT')
                                        <input type="text" name="name" value="{{ $school->name }}" required class="col-span-2 rounded border border-slate-300 px-2 py-1 text-[11px]">
                                        <input type="email" name="email" value="{{ $school->email }}" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                                        <select name="timezone" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                                            <option value="Asia/Jakarta" @selected($school->timezone === 'Asia/Jakarta')>WIB</option>
                                            <option value="Asia/Makassar" @selected($school->timezone === 'Asia/Makassar')>WITA</option>
                                            <option value="Asia/Jayapura" @selected($school->timezone === 'Asia/Jayapura')>WIT</option>
                                        </select>
                                        <x-button type="submit" size="xs" class="col-span-2">Simpan Profil</x-button>
                                    </form>
                                </details>
                            </td>
                            <td class="px-4 py-3 font-mono">{{ $school->timezone }}</td>
                            <td class="px-4 py-3">
                                <form action="{{ route('super-admin.schools.quota', $school) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <input type="number" name="max_students" value="{{ $school->max_students }}" class="w-20 rounded-lg border border-slate-200 px-2 py-1 text-xs" title="Maks Siswa">
                                    <input type="number" name="storage_quota_mb" value="{{ $school->storage_quota_mb }}" class="w-24 rounded-lg border border-slate-200 px-2 py-1 text-xs" title="Kuota MB">
                                    <x-button type="submit" size="xs" variant="secondary">Simpan</x-button>
                                </form>
                                <p class="text-[10px] text-slate-400 mt-1">Terpakai: {{ $school->students_count }} siswa, {{ $school->used_storage_mb }} MB</p>
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$school->is_active ? 'aktif' : 'nonaktif'">{{ $school->is_active ? 'Aktif' : 'Non-Aktif' }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1">
                                <form action="{{ route('super-admin.schools.toggle', $school) }}" method="POST" class="inline">
                                    @csrf
                                    <x-button type="submit" size="xs" :variant="$school->is_active ? 'danger-outline' : 'success'">
                                        {{ $school->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </x-button>
                                </form>
                                <form action="{{ route('super-admin.schools.impersonate', $school) }}" method="POST" class="inline">
                                    @csrf
                                    <x-button type="submit" size="xs" variant="forest">Impersonasi</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-table-container>
        <div class="p-4">{{ $schools->links() }}</div>
    </x-card>

    <x-modal id="modal-add-school" title="Daftarkan Sekolah Baru" subtitle="Otomatis membuat akun Admin Sekolah awal & pengaturan default">
        <form action="{{ route('super-admin.schools.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">NPSN (Unik)</label>
                    <input type="text" name="npsn" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Zona Waktu</label>
                    <select name="timezone" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                        <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                        <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Nama Sekolah</label>
                <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Maks Siswa</label>
                    <input type="number" name="max_students" value="1000" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Kuota Storage (MB)</label>
                    <input type="number" name="storage_quota_mb" value="5120" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <hr class="border-slate-200 my-2">
            <p class="font-bold text-[#0B2D5C]">Akun Admin Sekolah Awal</p>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Nama Operator</label>
                <input type="text" name="admin_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Email Admin</label>
                    <input type="email" name="admin_email" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Password Awal</label>
                    <input type="password" name="admin_password" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <x-button type="submit" variant="primary" class="w-full">Simpan Tenant Sekolah</x-button>
        </form>
    </x-modal>
</x-app-layout>
