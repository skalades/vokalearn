<x-app-layout title="Penjadwalan JP & Anti-Bentrok — Admin Sekolah">
    <x-page-header title="Slot Jam Pelajaran & Jadwal Anti-Bentrok" subtitle="Pengaturan master slot JP, team teaching, dan validasi otomatis anti-bentrok guru/ruangan/kelas." />

    <div class="grid lg:grid-cols-3 gap-6 mb-6">
        <!-- Master Slot JP -->
        <x-card title="Master Slot JP" subtitle="Atur jam mulai-selesai per kelompok hari">
            <form action="{{ route('admin.schedules.slots.store') }}" method="POST" class="space-y-2 mb-4 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <select name="day_group" class="rounded-xl border border-slate-300 px-2.5 py-2">
                        <option value="senin_kamis">Senin–Kamis</option>
                        <option value="jumat">Jumat</option>
                        <option value="sabtu">Sabtu</option>
                    </select>
                    <input type="number" name="slot_number" min="1" max="16" placeholder="Urutan Slot" required class="rounded-xl border border-slate-300 px-2.5 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="time" name="start_time" required class="rounded-xl border border-slate-300 px-2.5 py-2">
                    <input type="time" name="end_time" required class="rounded-xl border border-slate-300 px-2.5 py-2">
                </div>
                <div class="flex items-center justify-between gap-2">
                    <input type="text" name="label" placeholder="Label (JP 1 / Istirahat)" class="flex-1 rounded-xl border border-slate-300 px-2.5 py-2">
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_break" value="1"> Istirahat</label>
                </div>
                <x-button type="submit" size="sm" class="w-full">+ Tambah Slot</x-button>
            </form>
            <div class="space-y-1.5 max-h-60 overflow-y-auto custom-scrollbar text-xs">
                @foreach($slots as $slot)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg {{ $slot->is_break ? 'bg-amber-50' : 'bg-slate-50' }}">
                        <span class="font-semibold">{{ $slot->label }} ({{ $slot->day_group }})</span>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-[11px]">{{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}</span>
                            <form action="{{ route('admin.schedules.slots.destroy', $slot) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[10px] text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- Pembagian Tugas Mengajar (Course Classes) -->
        <x-card title="Pembagian Tugas Mengajar" subtitle="Mendukung Team Teaching (Co-Teacher)">
            <form action="{{ route('admin.schedules.courses.store') }}" method="POST" class="space-y-2 mb-4 text-xs">
                @csrf
                <select name="class_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <select name="subject_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
                <select name="teacher_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Guru Utama --</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->user->name }}</option>
                    @endforeach
                </select>
                <select name="co_teacher_id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Co-Teacher / Team Teaching (Opsional) --</option>
                    @foreach($teachers as $t)
                        <option value="{{ $t->id }}">{{ $t->user->name }}</option>
                    @endforeach
                </select>
                <input type="number" name="weekly_jp" value="4" min="1" max="24" required class="w-full rounded-xl border border-slate-300 px-3 py-2" placeholder="Kuota JP / Minggu">
                <x-button type="submit" size="sm" class="w-full">Simpan Tugas Mengajar</x-button>
            </form>
            <div class="space-y-1.5 max-h-36 overflow-y-auto custom-scrollbar text-xs">
                @foreach($courseClasses as $cc)
                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-slate-50">
                        <span class="truncate">{{ $cc->schoolClass->name }} &bull; {{ $cc->subject->code }} ({{ $cc->weekly_jp }} JP)</span>
                        <form action="{{ route('admin.schedules.courses.destroy', $cc) }}" method="POST" onsubmit="return confirm('Hapus pembagian mengajar ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-[10px] text-rose-600 font-bold hover:underline">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- Penempatan Jadwal Anti-Bentrok -->
        <x-card title="Tempatkan Jadwal (Anti-Bentrok)" subtitle="Validasi otomatis guru, ruangan & kuota JP">
            <form action="{{ route('admin.schedules.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <select name="course_class_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($courseClasses as $cc)
                        <option value="{{ $cc->id }}">{{ $cc->schoolClass->name }} — {{ $cc->subject->name }} ({{ $cc->weekly_jp }} JP)</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <select name="day_of_week" class="rounded-xl border border-slate-300 px-2.5 py-2">
                        <option value="1">Senin</option>
                        <option value="2">Selasa</option>
                        <option value="3">Rabu</option>
                        <option value="4">Kamis</option>
                        <option value="5">Jumat</option>
                        <option value="6">Sabtu</option>
                    </select>
                    <select name="session_mode" class="rounded-xl border border-slate-300 px-2.5 py-2">
                        <option value="teori">Teori</option>
                        <option value="praktik">Praktik Bengkel/Lab</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="start_slot_id" class="rounded-xl border border-slate-300 px-2.5 py-2">
                        @foreach($slots->where('is_break', false) as $slot)
                            <option value="{{ $slot->id }}">Mulai: {{ $slot->label }}</option>
                        @endforeach
                    </select>
                    <select name="end_slot_id" class="rounded-xl border border-slate-300 px-2.5 py-2">
                        @foreach($slots->where('is_break', false) as $slot)
                            <option value="{{ $slot->id }}">Selesai: {{ $slot->label }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="text" name="room_name" placeholder="Nama Ruang / Lab / Bengkel" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <x-button type="submit" variant="primary" size="sm" class="w-full">Validasi & Simpan Jadwal</x-button>
            </form>
        </x-card>
    </div>

    <x-card title="Matriks Jadwal Pelajaran Terpasang" :noPadding="true">
        <x-table-container>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Hari & Slot</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Mata Pelajaran</th>
                        <th class="px-4 py-3">Guru</th>
                        <th class="px-4 py-3">Ruang & Mode</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($schedules as $sch)
                        <tr>
                            <td class="px-4 py-3 font-bold">{{ $sch->dayName() }} &bull; {{ $sch->startSlot->label }}–{{ $sch->endSlot->label }} ({{ $sch->jp_count }} JP)</td>
                            <td class="px-4 py-3">{{ $sch->courseClass->schoolClass->name }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $sch->courseClass->subject->name }}</td>
                            <td class="px-4 py-3">{{ $sch->courseClass->teacher->user->name }}</td>
                            <td class="px-4 py-3">
                                {{ $sch->room_name }}
                                <x-badge :variant="$sch->session_mode" size="xs" :dot="false">{{ ucfirst($sch->session_mode) }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right space-y-1">
                                <div class="flex justify-end gap-1.5">
                                    <form action="{{ route('admin.schedules.destroy', $sch) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <x-button type="submit" size="xs" variant="danger-outline">Hapus</x-button>
                                    </form>
                                </div>
                                <details class="text-left">
                                    <summary class="cursor-pointer text-[11px] font-semibold text-[#0B2D5C] hover:underline text-right">Edit Jadwal</summary>
                                    <form action="{{ route('admin.schedules.update', $sch) }}" method="POST" class="mt-1.5 grid sm:grid-cols-5 gap-1.5 p-2 rounded-xl bg-slate-50 border border-slate-200">
                                        @csrf @method('PUT')
                                        <select name="day_of_week" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                            @foreach([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'] as $dNum => $dName)
                                                <option value="{{ $dNum }}" @selected((int) $sch->day_of_week === $dNum)>{{ $dName }}</option>
                                            @endforeach
                                        </select>
                                        <select name="start_slot_id" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                            @foreach($slots->where('is_break', false) as $slot)
                                                <option value="{{ $slot->id }}" @selected((int) $sch->start_slot_id === (int) $slot->id)>{{ $slot->label }}</option>
                                            @endforeach
                                        </select>
                                        <select name="end_slot_id" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                            @foreach($slots->where('is_break', false) as $slot)
                                                <option value="{{ $slot->id }}" @selected((int) $sch->end_slot_id === (int) $slot->id)>{{ $slot->label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="room_name" value="{{ $sch->room_name }}" required class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                        <div class="flex gap-1">
                                            <select name="session_mode" class="rounded-lg border border-slate-300 bg-white px-1.5 py-1 text-[11px]">
                                                <option value="teori" @selected($sch->session_mode === 'teori')>Teori</option>
                                                <option value="praktik" @selected($sch->session_mode === 'praktik')>Praktik</option>
                                            </select>
                                            <x-button type="submit" size="xs">Simpan</x-button>
                                        </div>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-table-container>
    </x-card>
</x-app-layout>
