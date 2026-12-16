@php
    $weights = $courseClass->resolvedWeights();
@endphp

<div class="grid lg:grid-cols-5 gap-5">
    <!-- Kolom Kiri: Bobot Penilaian & Remedial -->
    <div class="lg:col-span-2 space-y-5">
        <x-card title="Bobot Penilaian Mapel" subtitle="Total komposisi bobot harus tepat 100%">
            <form action="{{ route('teacher.courses.weights.update', $courseClass) }}" method="POST"
                  x-data="{
                      formative: {{ (int) ($weights['formative'] ?? 25) }},
                      summative: {{ (int) ($weights['summative'] ?? 30) }},
                      pts: {{ (int) ($weights['pts'] ?? 15) }},
                      pas: {{ (int) ($weights['pas'] ?? 20) }},
                      attendance: {{ (int) ($weights['attendance'] ?? 10) }},
                      get total() { return Number(this.formative||0) + Number(this.summative||0) + Number(this.pts||0) + Number(this.pas||0) + Number(this.attendance||0); }
                  }"
                  class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 block mb-1">Form.</label>
                        <input type="number" name="formative" x-model.number="formative" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 block mb-1">Prak.</label>
                        <input type="number" name="summative" x-model.number="summative" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 block mb-1">ASTS/PTS</label>
                        <input type="number" name="pts" x-model.number="pts" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 block mb-1">ASAS/PAS</label>
                        <input type="number" name="pas" x-model.number="pas" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 block mb-1">Absen</label>
                        <input type="number" name="attendance" x-model.number="attendance" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5">
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="formative=40; summative=30; pts=0; pas=30; attendance=0"
                            class="px-2 py-1 rounded-lg bg-[#EBF2FA] text-[#0B2D5C] font-bold text-[10px] hover:bg-[#B9D3EE]/60 transition-colors">
                        Preset Kurikulum Merdeka
                    </button>
                    <button type="button" @click="formative=25; summative=30; pts=15; pas=20; attendance=10"
                            class="px-2 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-[10px] hover:bg-slate-200 transition-colors">
                        Preset Standar
                    </button>
                </div>
                <div class="flex items-center justify-between gap-2 pt-1">
                    <span class="text-[11px] font-bold" :class="total === 100 ? 'text-emerald-700' : 'text-rose-600'">
                        Total: <span x-text="total"></span>%
                    </span>
                    <x-button type="submit" size="xs" variant="secondary">Simpan Bobot</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Deteksi Remedial Otomatis" :subtitle="'KKTP Mapel: ' . $courseClass->subject->kktp">
            @if($remedials->isNotEmpty())
                <div class="space-y-2.5 text-xs">
                    @foreach($remedials as $rem)
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-bold text-rose-900">{{ $rem->student->user->name }}</p>
                                    <p class="text-[11px] text-rose-700">Skor: {{ $rem->initial_score }} (KKTP {{ $rem->kktp }})</p>
                                </div>
                                <x-badge :variant="$rem->status" size="xs">{{ str_replace('_', ' ', $rem->status) }}</x-badge>
                            </div>
                            <form action="{{ route('teacher.remedials.assign', $rem) }}" method="POST" class="grid grid-cols-2 gap-1.5">
                                @csrf
                                <select name="remedial_assignment_id" class="rounded-lg border border-rose-200 bg-white px-2 py-1 text-[11px]">
                                    <option value="">-- Tugas Remedial --</option>
                                    @foreach($remedialAssignments as $ra)
                                        <option value="{{ $ra->id }}" @selected($rem->remedial_assignment_id == $ra->id)>{{ $ra->title }}</option>
                                    @endforeach
                                </select>
                                <select name="remedial_exam_id" class="rounded-lg border border-rose-200 bg-white px-2 py-1 text-[11px]">
                                    <option value="">-- Ujian Remedial --</option>
                                    @foreach($remedialExams as $re)
                                        <option value="{{ $re->id }}" @selected($rem->remedial_exam_id == $re->id)>{{ $re->title }}</option>
                                    @endforeach
                                </select>
                                <x-button type="submit" size="xs" variant="danger" class="col-span-2">Tautkan Remedial</x-button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state title="Tidak ada remedial aktif" description="Seluruh siswa saat ini memenuhi ambang batas KKTP." />
            @endif
        </x-card>
    </div>

    <!-- Kolom Kanan: Rekap Nilai Akhir & Kunci ke Wali Kelas -->
    <div class="lg:col-span-3">
        <x-card title="Rekap Nilai Bobot & Kunci ke Wali Kelas" :subtitle="$finalGrades->count() . ' siswa tercatat'">
            <x-slot:headerActions>
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('teacher.courses.grades.recalculate', $courseClass) }}" method="POST">
                        @csrf
                        <x-button type="submit" variant="secondary" size="xs">Hitung Ulang</x-button>
                    </form>
                    <form action="{{ route('teacher.courses.grades.lock', $courseClass) }}" method="POST">
                        @csrf
                        <x-button type="submit" variant="primary" size="xs">Kunci &amp; Setor</x-button>
                    </form>
                </div>
            </x-slot:headerActions>

            @if($finalGrades->isEmpty())
                <x-empty-state title="Rekap nilai belum dihitung" description="Klik 'Hitung Ulang' untuk mengkalkulasi nilai akhir siswa berdasarkan bobot aktif." />
            @else
                <x-table-container>
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500">
                            <tr>
                                <th class="px-3.5 py-2.5 text-left">Nama Siswa</th>
                                <th class="px-3.5 py-2.5 text-right">Nilai Akhir</th>
                                <th class="px-3.5 py-2.5 text-center">Status</th>
                                <th class="px-3.5 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($finalGrades as $fg)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-3.5 py-2.5 font-semibold text-slate-900">{{ $fg->student->user->name }}</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-bold text-slate-900">{{ $fg->numeric_score }}</td>
                                    <td class="px-3.5 py-2.5 text-center">
                                        <x-badge :variant="$fg->status === 'locked' ? 'locked' : 'warning'" size="xs" :dot="false">{{ ucfirst($fg->status) }}</x-badge>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right">
                                        @if($fg->status === 'locked')
                                            <x-button type="button" size="xs" variant="secondary"
                                                      onclick="document.getElementById('modal-override-grade-{{ $fg->id }}').classList.remove('hidden')">
                                                Override
                                            </x-button>
                                        @else
                                            <span class="text-[11px] text-slate-400">Draft</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-table-container>
            @endif
        </x-card>
    </div>
</div>

@foreach($finalGrades->where('status', 'locked') as $fg)
    <x-modal id="modal-override-grade-{{ $fg->id }}" title="Override Nilai Terkunci" :subtitle="$fg->student->user->name . ' (Tercatat Audit Log)'" maxWidth="max-w-md">
        <form action="{{ route('teacher.grades.override', $fg) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="font-bold text-slate-700 block mb-1">Nilai Akhir Baru (0–100)</label>
                <input type="number" name="numeric_score" value="{{ $fg->numeric_score }}" min="0" max="100" step="0.01" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Alasan Perubahan Nilai</label>
                <input type="text" name="reason" placeholder="Contoh: Penyesuaian nilai praktik lapangan" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-override-grade-{{ $fg->id }}').classList.add('hidden')">Batal</x-button>
                <x-button type="submit" size="sm" variant="danger">Simpan Override</x-button>
            </div>
        </form>
    </x-modal>
@endforeach
