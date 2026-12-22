<x-app-layout title="E-Library Jurusan | VokaLearn">
    <x-page-header title="E-Library & Bank Bahan Ajar Jurusan" subtitle="Repositori terpusat Modul Ajar, LKPD, Buku Paket Digital, dan Job Sheet praktik." />

    <div class="grid lg:grid-cols-3 gap-6">
        <x-card title="Unggah Bahan Ajar">
            <form action="{{ route('teacher.library.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2.5 text-xs">
                @csrf
                <input type="text" name="title" placeholder="Judul Bahan Ajar" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <div class="grid grid-cols-3 gap-2">
                    <select name="category" class="rounded-xl border border-slate-300 px-2 py-2">
                        <option value="modul_ajar">Modul Ajar</option>
                        <option value="lkpd">LKPD</option>
                        <option value="buku_paket">Buku Paket</option>
                        <option value="job_sheet">Job Sheet</option>
                    </select>
                    <select name="major_id" class="rounded-xl border border-slate-300 px-2 py-2">
                        <option value="">Umum</option>
                        @foreach($majors as $m)
                            <option value="{{ $m->id }}">{{ $m->code }}</option>
                        @endforeach
                    </select>
                    <select name="grade_level" class="rounded-xl border border-slate-300 px-2 py-2">
                        <option value="">Semua Kls</option>
                        <option value="10">X</option>
                        <option value="11">XI</option>
                        <option value="12">XII</option>
                        <option value="13">XIII</option>
                    </select>
                </div>
                <textarea name="description" rows="2" placeholder="Deskripsi singkat..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                <input type="url" name="external_url" placeholder="Link eksternal (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <x-file-picker
                    id="teacher-library-file"
                    name="file"
                    label="Berkas Bahan Ajar (Opsional jika pakai link)"
                    button-text="Pilih File Bahan Ajar"
                    empty-text="Belum ada berkas dipilih"
                    button-variant="lime"
                />
                <x-button type="submit" variant="primary" class="w-full">Publikasikan ke E-Library</x-button>
            </form>
        </x-card>

        <div class="lg:col-span-2 space-y-4">
            <x-card>
                <form method="GET" action="{{ route('teacher.library.index') }}" class="grid sm:grid-cols-5 gap-2 text-xs">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul..." class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-1.5">
                    <select name="category" class="rounded-xl border border-slate-300 px-2 py-1.5">
                        <option value="">Semua Kategori</option>
                        <option value="modul_ajar" @selected(request('category') === 'modul_ajar')>Modul Ajar</option>
                        <option value="lkpd" @selected(request('category') === 'lkpd')>LKPD</option>
                        <option value="buku_paket" @selected(request('category') === 'buku_paket')>Buku Paket</option>
                        <option value="job_sheet" @selected(request('category') === 'job_sheet')>Job Sheet</option>
                    </select>
                    <select name="major_id" class="rounded-xl border border-slate-300 px-2 py-1.5">
                        <option value="">Semua Jurusan</option>
                        @foreach($majors as $m)
                            <option value="{{ $m->id }}" @selected(request('major_id') == $m->id)>{{ $m->code }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit" size="xs" variant="secondary">Filter</x-button>
                </form>
            </x-card>

            <div class="grid sm:grid-cols-2 gap-4">
                @foreach($resources as $res)
                    <x-card>
                        <div class="flex items-center justify-between gap-2">
                            <x-badge variant="lime" size="xs" :dot="false">{{ strtoupper(str_replace('_', ' ', $res->category)) }}</x-badge>
                            <form action="{{ route('teacher.library.destroy', $res) }}" method="POST" onsubmit="return confirm('Hapus bahan ajar ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[11px] text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </div>
                        <h4 class="font-bold text-slate-900 mt-2 text-sm">{{ $res->title }}</h4>
                        <p class="text-xs text-slate-500 mt-1">{{ $res->description }}</p>
                        <p class="text-[11px] text-slate-400 mt-2">Jurusan: {{ $res->major?->code ?? 'Umum' }} {{ $res->grade_level ? '• Kelas '.$res->grade_level : '' }} &bull; Oleh {{ $res->uploader->name }}</p>
                        <div class="flex gap-3 mt-3 text-xs">
                            @if($res->external_url)
                                <a href="{{ $res->external_url }}" target="_blank" class="font-bold text-[#0B2D5C] underline">Buka Tautan &rarr;</a>
                            @endif
                            @if($res->file_path)
                                <a href="{{ \App\Services\SchoolStorageService::secureUrl($res->file_path) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#0B2D5C] underline">Unduh Berkas &rarr;</a>
                            @endif
                        </div>
                    </x-card>
                @endforeach
            </div>
            <div>{{ $resources->links() }}</div>
        </div>
    </div>
</x-app-layout>
