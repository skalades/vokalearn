<x-app-layout title="Kenaikan Kelas & Alumni (3 & 4 Tahun) — Admin Sekolah">
    <x-page-header title="Promotion Wizard (Kenaikan Kelas & Kelulusan)" subtitle="Mendukung otomatis skema jurusan 3 tahun (XII → Alumni) dan 4 tahun (XII → XIII → Alumni) dengan histori enrollment utuh." />

    <div class="grid lg:grid-cols-3 gap-6">
        <x-card title="1. Pilih Kelas Asal">
            <form method="GET" action="{{ route('admin.promotions.index') }}" class="space-y-3 text-xs">
                <select name="source_class_id" class="w-full rounded-xl border border-slate-300 px-3 py-2" onchange="this.form.submit()">
                    <option value="">-- Pilih Kelas Asal --</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('source_class_id') == $c->id)>
                            {{ $c->name }} — Tingkat {{ $c->roman_grade }} ({{ $c->major->program_duration_years }} Thn &bull; {{ $c->students_count }} siswa)
                        </option>
                    @endforeach
                </select>
            </form>
            <div class="mt-4 p-3 rounded-xl bg-[#F3F6FB] text-xs">
                <p class="font-bold text-[#0B2D5C]">Total Alumni Tercatat: {{ $alumniCount }} siswa</p>
                <p class="text-[11px] text-slate-600 mt-1">Alumni tetap memiliki akses login read-only untuk mengunduh transkrip, portofolio, dan E-Sertifikat.</p>
            </div>

            <hr class="my-4 border-slate-200">

            <form action="{{ route('admin.promotions.clone-schedules') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <p class="font-bold text-[#0B2D5C]">Clone Struktur Mapel &amp; Jadwal</p>
                <div>
                    <label class="text-[11px] text-slate-500 block">Dari Tahun Ajaran</label>
                    <select name="source_academic_year_id" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5">
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[11px] text-slate-500 block">Ke Tahun Ajaran</label>
                    <select name="target_academic_year_id" required class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5">
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-button type="submit" variant="secondary" size="sm" class="w-full">Clone Mapel &amp; Jadwal</x-button>
            </form>
        </x-card>

        <x-card title="2. Pemetaan Tujuan & Eksekusi" class="lg:col-span-2">
            @if($selectedClass)
                @php
                    $isTerminal = (int) $selectedClass->grade_level >= $selectedClass->major->maxGradeLevel();
                @endphp
                <form action="{{ route('admin.promotions.process') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="source_class_id" value="{{ $selectedClass->id }}">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Tahun Ajaran Tujuan</label>
                            <select name="target_academic_year_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                @foreach($academicYears as $ay)
                                    <option value="{{ $ay->id }}">{{ $ay->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 block mb-1">Kelas Tujuan {{ $isTerminal ? '(Tingkat Akhir → Otomatis Lulus)' : '' }}</label>
                            <select name="target_class_id" class="w-full rounded-xl border border-slate-300 px-3 py-2" {{ $isTerminal ? 'disabled' : '' }}>
                                <option value="">-- {{ $isTerminal ? 'Lulus (Alumni)' : 'Pilih Kelas Tujuan' }} --</option>
                                @foreach($classes->where('major_id', $selectedClass->major_id)->where('grade_level', $selectedClass->grade_level + 1) as $tc)
                                    <option value="{{ $tc->id }}">{{ $tc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2">
                        @foreach($selectedClass->students as $st)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <div>
                                    <p class="font-bold">{{ $st->user->name }}</p>
                                    <p class="text-[11px] text-slate-500">NISN: {{ $st->nisn }}</p>
                                </div>
                                <select name="decisions[{{ $st->id }}]" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    @if($isTerminal)
                                        <option value="lulus">Lulus (Alumni)</option>
                                        <option value="tinggal_kelas">Tinggal Kelas</option>
                                        <option value="mutasi">Mutasi / Pindah</option>
                                    @else
                                        <option value="naik_kelas">Naik Kelas</option>
                                        <option value="tinggal_kelas">Tinggal Kelas</option>
                                        <option value="mutasi">Mutasi / Pindah</option>
                                    @endif
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <x-button type="submit" variant="primary" size="lg" class="w-full">Eksekusi Kenaikan / Kelulusan Kelas</x-button>
                </form>
            @else
                <x-empty-state title="Pilih Kelas Asal" description="Pilih salah satu kelas pada panel kiri untuk mengatur kenaikan kelas atau kelulusan." />
            @endif
        </x-card>
    </div>
</x-app-layout>
