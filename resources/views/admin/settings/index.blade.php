<x-app-layout title="Identitas, Libur & Pengumuman — Admin Sekolah">
    <x-page-header title="Pengaturan Sekolah, Kalender Libur & Broadcast" subtitle="Konfigurasi identitas rapor (logo/stempel/TTD), jam presensi, geofencing GPS, hari libur, pengumuman, serta log WhatsApp.">
        <form action="{{ route('admin.settings.vokatrack-sync') }}" method="POST">
            @csrf
            <x-button type="submit" variant="lime" size="sm">Sinkronkan ke VokaTrack</x-button>
        </form>
    </x-page-header>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <x-card title="Identitas Sekolah, Branding Rapor & Presensi">
            <form action="{{ route('admin.settings.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Nama Sekolah</label>
                    <input type="text" name="name" value="{{ $school->name }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Alamat</label>
                    <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $school->address }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Nama Kepala Sekolah</label>
                        <input type="text" name="headmaster_name" value="{{ $school->headmaster_name }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">NIP Kepala Sekolah</label>
                        <input type="text" name="headmaster_nip" value="{{ $school->headmaster_nip }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="grid sm:grid-cols-3 gap-2.5">
                    <x-file-picker
                        id="school-logo-file"
                        name="logo"
                        label="Logo Sekolah"
                        accept="image/*"
                        button-text="Pilih Logo"
                        empty-text="Belum dipilih"
                        button-variant="secondary"
                    />
                    <x-file-picker
                        id="school-stamp-file"
                        name="stamp"
                        label="Stempel Sekolah"
                        accept="image/*"
                        button-text="Pilih Stempel"
                        empty-text="Belum dipilih"
                        button-variant="secondary"
                    />
                    <x-file-picker
                        id="school-signature-file"
                        name="headmaster_signature"
                        label="TTD Kepsek"
                        accept="image/*"
                        button-text="Pilih TTD"
                        empty-text="Belum dipilih"
                        button-variant="secondary"
                    />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Zona Waktu</label>
                        <select name="timezone" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="Asia/Jakarta" @selected($school->timezone === 'Asia/Jakarta')>WIB</option>
                            <option value="Asia/Makassar" @selected($school->timezone === 'Asia/Makassar')>WITA</option>
                            <option value="Asia/Jayapura" @selected($school->timezone === 'Asia/Jayapura')>WIT</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Radius GPS (m)</label>
                        <input type="number" name="geofence_radius_meters" value="{{ $school->geofence_radius_meters }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 block mb-1">Telepon</label>
                        <input type="text" name="phone" value="{{ $school->phone }}" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    <div>
                        <label class="text-[10px] font-bold text-slate-600 block">Buka Masuk</label>
                        <input type="time" name="checkin_start" value="{{ $school->setting('checkin_start', '06:00') }}" class="w-full rounded-lg border border-slate-300 px-1.5 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-600 block">Batas Telat</label>
                        <input type="time" name="checkin_late" value="{{ $school->setting('checkin_late', '07:15') }}" class="w-full rounded-lg border border-slate-300 px-1.5 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-600 block">Auto-Alfa</label>
                        <input type="time" name="alfa_cutoff" value="{{ $school->setting('alfa_cutoff', '09:00') }}" class="w-full rounded-lg border border-slate-300 px-1.5 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-600 block">Buka Pulang</label>
                        <input type="time" name="checkout_start" value="{{ $school->setting('checkout_start', '15:00') }}" class="w-full rounded-lg border border-slate-300 px-1.5 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-600 block">Tutup Pulang</label>
                        <input type="time" name="checkout_end" value="{{ $school->setting('checkout_end', '18:00') }}" class="w-full rounded-lg border border-slate-300 px-1.5 py-1.5">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="latitude" value="{{ $school->latitude }}" placeholder="Latitude" class="rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="longitude" value="{{ $school->longitude }}" placeholder="Longitude" class="rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="geofence_enabled" value="1" @checked($school->setting('geofence_enabled', '1') === '1')>
                        Aktifkan Geofencing GPS
                    </label>
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="face_recognition_enabled" value="1" @checked($school->setting('face_recognition_enabled', '0') === '1')>
                        Wajibkan AI Face Check Selfie
                    </label>
                    <div class="flex items-center gap-1.5">
                        <label class="font-semibold">Hari Sekolah:</label>
                        <select name="school_days" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                            <option value="5" @selected($school->setting('school_days', '6') === '5')>5 Hari (Senin–Jumat)</option>
                            <option value="6" @selected($school->setting('school_days', '6') === '6')>6 Hari (Senin–Sabtu)</option>
                        </select>
                    </div>
                </div>
                <x-button type="submit" variant="primary" class="w-full">Simpan Pengaturan Sekolah</x-button>
            </form>
        </x-card>

        <div class="space-y-6">
            <x-card title="Kalender Libur Akademik (Bebas Auto-Alfa)">
                <form action="{{ route('admin.settings.holidays.store') }}" method="POST" class="grid grid-cols-3 gap-2 mb-4 text-xs">
                    @csrf
                    <input type="date" name="holiday_date" required class="rounded-xl border border-slate-300 px-2.5 py-2">
                    <input type="text" name="name" placeholder="Nama Hari Libur" required class="rounded-xl border border-slate-300 px-2.5 py-2">
                    <input type="hidden" name="type" value="libur_nasional">
                    <x-button type="submit" size="sm">+ Tambah</x-button>
                </form>
                <div class="space-y-2 max-h-40 overflow-y-auto custom-scrollbar text-xs">
                    @forelse($holidays as $h)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50">
                            <span class="font-bold">{{ $h->name }}</span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-slate-500">{{ $h->holiday_date->format('d/m/Y') }}</span>
                                <form action="{{ route('admin.settings.holidays.destroy', $h) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-[10px] text-rose-600 font-bold hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada tanggal libur ditambahkan.</p>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Broadcast Pengumuman Sekolah">
                <form action="{{ route('admin.settings.announcements.store') }}" method="POST" class="space-y-2.5 mb-4 text-xs">
                    @csrf
                    <input type="text" name="title" placeholder="Judul Pengumuman" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <textarea name="body" rows="3" placeholder="Isi pengumuman..." required class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                    <x-button type="submit" variant="lime" class="w-full">Publikasikan Pengumuman</x-button>
                </form>
                <div class="space-y-2 max-h-40 overflow-y-auto custom-scrollbar text-xs">
                    @foreach($announcements as $ann)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50">
                            <span class="font-semibold truncate">{{ $ann->title }}</span>
                            <form action="{{ route('admin.settings.announcements.destroy', $ann) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[10px] text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>
    </div>

    <x-card title="Log Notifikasi WhatsApp Gateway" :noPadding="true">
        <x-table-container>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Penerima</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Pesan</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($whatsappLogs as $wl)
                        <tr>
                            <td class="px-4 py-2.5 font-mono">{{ $wl->created_at->format('d/m H:i') }}</td>
                            <td class="px-4 py-2.5 font-bold">{{ $wl->recipient_name }} <span class="font-normal text-slate-500">({{ $wl->recipient_phone }})</span></td>
                            <td class="px-4 py-2.5 font-mono">{{ $wl->category }}</td>
                            <td class="px-4 py-2.5">{{ Str::limit($wl->message, 80) }}</td>
                            <td class="px-4 py-2.5"><x-badge :variant="$wl->status === 'sent' ? 'aktif' : 'warning'" size="xs">{{ strtoupper($wl->status) }}</x-badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-4 text-center text-slate-400">Belum ada log notifikasi WhatsApp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-table-container>
    </x-card>
</x-app-layout>
