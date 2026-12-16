@php $isHomeroomRole = auth()->user()->hasRole('wali-kelas') && ! request()->routeIs('homeroom.p5.*'); @endphp
<x-app-layout :title="$isHomeroomRole ? 'Leger, Rapor Digital SMK & P5 — Wali Kelas' : 'Projek & Rapor P5 — Koordinator'">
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
            <select name="academic_year_id" aria-label="Pilih Tahun Ajaran" onchange="this.form.submit()" class="rounded-xl border border-white/20 bg-white/10 text-white px-3 py-2 text-xs font-bold">
                @foreach($academicYears ?? [] as $ay)
                    <option value="{{ $ay->id }}" class="text-slate-900" @selected($activeYear?->id === $ay->id)>{{ $ay->label }}</option>
                @endforeach
            </select>
        </form>
        @if($isHomeroomRole && $schoolClass)
            <div class="flex flex-wrap gap-2">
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
            </div>
        @endif
    </x-page-header>

    @if($isHomeroomRole)
    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <x-card title="Status Setoran Nilai Guru Mapel">
            <div class="space-y-2 text-xs">
                @foreach($courseClasses as $cc)
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div>
                            <p class="font-bold">{{ $cc->subject->name }}</p>
                            <p class="text-[11px] text-slate-500">Guru: {{ $cc->teacher->user->name }}</p>
                        </div>
                        <x-badge :variant="$cc->locked_count > 0 ? 'locked' : 'warning'" size="xs">
                            {{ $cc->locked_count > 0 ? "Terkunci ({$cc->locked_count} siswa)" : 'Belum Setor' }}
                        </x-badge>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Rapor Digital Siswa (Kurikulum Merdeka SMK)">
            <div class="space-y-3 text-xs">
                @forelse($reportCards as $rc)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="font-bold">{{ $rc->student->user->name }}</p>
                                <p class="text-[11px] text-slate-500">Fase {{ $rc->phase }} &bull; S/I/A: {{ $rc->sick_days }}/{{ $rc->permission_days }}/{{ $rc->absent_days }} &bull; Keputusan: {{ strtoupper(str_replace('_', ' ', $rc->promotion_decision ?? '-')) }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('homeroom.rapor.pdf', $rc) }}" class="px-2.5 py-1 rounded-lg bg-[#0B2D5C] text-[#FBBF24] font-bold">PDF</a>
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
                    <x-empty-state title="Belum ada leger rapor" description="Klik tombol Tarik Nilai & Bentuk Leger di atas." />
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
                                        <option value="{{ $code }}" @selected($code === 'BSH')>{{ $code }} — {{ $label }}</option>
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
