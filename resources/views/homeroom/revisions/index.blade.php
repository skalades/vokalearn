<x-app-layout title="Persetujuan Revisi Biodata & Nilai Historis | Wali Kelas">
    <x-page-header
        title="Persetujuan Revisi Biodata & Nilai"
        subtitle="Periksa seluruh perubahan biodata maupun nilai lintas semester yang diajukan siswa per rombel, lalu setujui sekaligus atau tinjau per item."
    >
        <a href="{{ route('homeroom.rapor.index') }}"
           class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
            Kembali ke Leger &amp; Rapor
        </a>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card title="Menunggu Review" :value="$counts['pending']" subtitle="Perlu keputusan wali kelas" color="amber" iconName="clock" />
        <x-stat-card title="Disetujui" :value="$counts['approved']" subtitle="Otomatis diterapkan" color="emerald" iconName="check-circle" />
        <x-stat-card title="Ditolak" :value="$counts['rejected']" subtitle="Disertai catatan alasan" color="rose" iconName="alert" />
        <x-stat-card title="Total Pengajuan" :value="$counts['all']" subtitle="Biodata dan nilai historis" color="forest" iconName="layers" />
    </div>

    <div class="flex flex-wrap items-center gap-2 mb-5">
        @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('homeroom.revisions.index', ['status' => $key]) }}"
               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-extrabold border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] {{ $statusFilter === $key ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-white text-slate-700 border-[#647894] hover:bg-[#EBF2FA]' }}">
                <span>{{ $label }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[11px] tabular-nums {{ $statusFilter === $key ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $counts[$key] }}
                </span>
            </a>
        @endforeach
    </div>

    @if($revisions->isEmpty())
        <x-card title="Daftar Pengajuan Siswa">
            <x-empty-state title="Tidak ada pengajuan revisi" description="Belum ada pengajuan perbaikan biodata atau nilai pada filter status ini." />
        </x-card>
    @elseif($statusFilter === 'pending')
        @php
            $groupedByStudent = $revisions->getCollection()->groupBy('student_id');
        @endphp

        <div class="space-y-5">
            @foreach($groupedByStudent as $stuId => $studentRevisions)
                @php
                    /** @var \App\Models\StudentRevisionRequest $firstRev */
                    $firstRev = $studentRevisions->first();
                    $stu = $firstRev->student;
                    $allIdsJs = $studentRevisions->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                    $uniqueAttachments = $studentRevisions->pluck('attachment_path')->filter()->unique()->values();
                @endphp

                <section
                    x-data="{
                        selectedIds: @js($allIdsJs),
                        rejectOpenId: null,
                        toggleAll(checked) {
                            this.selectedIds = checked ? [...@js($allIdsJs)] : [];
                        }
                    }"
                    class="bg-white rounded-2xl border border-slate-300 shadow-xs overflow-hidden text-xs"
                >
                    {{-- Student Group Header --}}
                    <div class="px-4 py-3.5 sm:px-5 bg-[#F3F6FB] border-b border-slate-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('homeroom.students.history', $stu) }}" class="font-extrabold text-sm sm:text-base font-space text-[#0B2D5C] hover:underline">
                                    {{ $stu->user->name }}
                                </a>
                                <x-badge variant="forest" size="xs" :dot="false">{{ $stu->currentClass?->name ?? '-' }}</x-badge>
                                <span class="text-slate-600 font-mono">NISN: {{ $stu->nisn ?? '-' }}</span>
                                <x-badge variant="warning" size="xs" :dot="false">{{ $studentRevisions->count() }} item menunggu</x-badge>
                            </div>
                        </div>

                        @if($uniqueAttachments->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @foreach($uniqueAttachments as $idx => $attPath)
                                    <a href="{{ \App\Services\SchoolStorageService::secureUrl($attPath) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-white border border-[#647894] text-[#0B2D5C] font-extrabold hover:bg-[#EBF2FA]">
                                        Lihat Lampiran Bukti {{ $uniqueAttachments->count() > 1 ? ($idx + 1) : '' }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Batch Approve Form for This Student --}}
                    <form id="batch-approve-student-{{ $stuId }}" action="{{ route('homeroom.revisions.approve-batch') }}" method="POST">
                        @csrf
                        <div class="divide-y divide-slate-200">
                            @foreach($studentRevisions as $rev)
                                <div class="p-4 sm:px-5 space-y-2.5 hover:bg-[#F3F6FB]/40 transition-colors">
                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start lg:items-center">
                                        {{-- Checkbox + Field/Subject Name --}}
                                        <div class="lg:col-span-4 flex items-start gap-3">
                                            <label class="min-w-[44px] min-h-[44px] -m-2 inline-flex items-center justify-center cursor-pointer shrink-0">
                                                <input type="checkbox"
                                                       name="revision_ids[]"
                                                       value="{{ $rev->id }}"
                                                       x-model.number="selectedIds"
                                                       aria-label="Pilih {{ $rev->fieldLabel() }} milik {{ $stu->user->name }}"
                                                       class="w-4 h-4 rounded border-[#647894] text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                            </label>
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <x-badge :variant="$rev->request_type === 'grade' ? 'info' : 'purple'" size="xs" :dot="false">
                                                        {{ $rev->request_type === 'grade' ? 'Koreksi Nilai' : 'Koreksi Biodata' }}
                                                    </x-badge>
                                                    <span class="text-[11px] text-slate-600">{{ $rev->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                                                </div>
                                                <p class="font-extrabold text-[#0B2D5C] text-xs sm:text-sm">
                                                    {{ $rev->fieldLabel() }}
                                                    @if($rev->request_type === 'grade' && $rev->subjectFinalGrade?->courseClass?->subject)
                                                        : {{ $rev->subjectFinalGrade->courseClass->subject->name }}
                                                        <span class="font-normal text-slate-600">({{ $rev->schoolClass?->name ?? '-' }}, {{ $rev->academicYear?->label ?? '-' }})</span>
                                                    @endif
                                                </p>
                                                <p class="text-slate-600">Alasan: <span class="text-slate-800">{{ $rev->reason }}</span></p>
                                            </div>
                                        </div>

                                        {{-- Recorded Old Value --}}
                                        <div class="lg:col-span-3 p-2.5 rounded-xl bg-[#F3F6FB] border border-slate-200">
                                            <span class="block text-[11px] font-bold text-slate-600">Data Tercatat</span>
                                            <p class="mt-0.5 font-semibold text-slate-800 break-words">
                                                {{ $rev->old_value !== null && $rev->old_value !== '' ? $rev->old_value : '(kosong)' }}
                                            </p>
                                        </div>

                                        {{-- Editable Approved Value (defaults to student's proposed value) --}}
                                        <div class="lg:col-span-3">
                                            <label for="batch-val-{{ $rev->id }}" class="block text-[11px] font-bold text-[#0B2D5C] mb-1">
                                                Usulan / Nilai Disetujui
                                            </label>
                                            <input id="batch-val-{{ $rev->id }}"
                                                   type="text"
                                                   name="approved_values[{{ $rev->id }}]"
                                                   value="{{ $rev->proposed_value }}"
                                                   class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-extrabold text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                                        </div>

                                        {{-- Quick Per-Item Reject Toggle --}}
                                        <div class="lg:col-span-2 flex lg:justify-end">
                                            <button type="button"
                                                    @click="rejectOpenId = (rejectOpenId === {{ $rev->id }} ? null : {{ $rev->id }})"
                                                    class="min-h-[44px] px-3 py-2 rounded-xl border border-rose-600 text-rose-800 hover:bg-rose-50 font-bold cursor-pointer">
                                                <span x-text="rejectOpenId === {{ $rev->id }} ? 'Batal Tolak' : 'Tolak Item'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Batch Action Bar for Student --}}
                        <div class="px-4 py-3.5 sm:px-5 bg-emerald-50/70 border-t border-emerald-700/30 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="min-h-[44px] inline-flex items-center gap-2 cursor-pointer font-bold text-emerald-950">
                                    <input type="checkbox"
                                           :checked="selectedIds.length === {{ count($allIdsJs) }}"
                                           @change="toggleAll($event.target.checked)"
                                           class="w-4 h-4 rounded border-emerald-700 text-[#0B2D5C]">
                                    <span>Pilih Semua (<span x-text="selectedIds.length"></span>/{{ count($allIdsJs) }})</span>
                                </label>

                                <div class="w-full sm:w-72">
                                    <label for="batch-note-{{ $stuId }}" class="sr-only">Catatan Wali Kelas</label>
                                    <input id="batch-note-{{ $stuId }}"
                                           type="text"
                                           name="reviewer_notes"
                                           placeholder="Catatan verifikasi opsional (mis. Sesuai KK & rapor cetak)"
                                           class="w-full min-h-[44px] rounded-xl border border-emerald-700/50 bg-white px-3 py-2 text-xs text-slate-900">
                                </div>
                            </div>

                            <button type="submit"
                                    :disabled="selectedIds.length === 0"
                                    class="min-h-[44px] px-5 py-2.5 rounded-xl text-xs font-extrabold transition-colors shrink-0"
                                    :class="selectedIds.length > 0
                                        ? 'bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] cursor-pointer shadow-xs'
                                        : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                <span x-text="selectedIds.length > 0 ? 'Setujui & Simpan ' + selectedIds.length + ' Item Sekaligus' : 'Pilih Minimal 1 Item'"></span>
                            </button>
                        </div>
                    </form>

                    {{-- Individual Reject Forms (rendered outside the batch approve form to avoid nested <form> tags) --}}
                    @foreach($studentRevisions as $rev)
                        <form x-show="rejectOpenId === {{ $rev->id }}"
                              x-cloak
                              action="{{ route('homeroom.revisions.reject', $rev) }}"
                              method="POST"
                              class="px-4 py-3.5 sm:px-5 bg-rose-50 border-t border-rose-600/40 flex flex-col sm:flex-row sm:items-center gap-3">
                            @csrf
                            <div class="flex-1">
                                <label for="rejnote-{{ $rev->id }}" class="block font-extrabold text-rose-900 mb-1">
                                    Alasan penolakan untuk "{{ $rev->fieldLabel() }}" (wajib)
                                </label>
                                <input id="rejnote-{{ $rev->id }}"
                                       type="text"
                                       name="reviewer_notes"
                                       required
                                       placeholder="Jelaskan kekurangan bukti atau alasan penolakan"
                                       class="w-full min-h-[44px] rounded-xl border border-rose-600 bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div class="flex items-center gap-2 sm:self-end">
                                <button type="button"
                                        @click="rejectOpenId = null"
                                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white border border-[#647894] text-slate-700 font-bold cursor-pointer">
                                    Batal
                                </button>
                                <x-button type="submit" variant="danger-outline" size="sm" class="min-h-[44px]">
                                    Konfirmasi Tolak Item Ini
                                </x-button>
                            </div>
                        </form>
                    @endforeach
                </section>
            @endforeach
        </div>

        @if($revisions->hasPages())
            <div class="mt-5">
                {{ $revisions->links() }}
            </div>
        @endif
    @else
        <x-card title="Riwayat Pengajuan Siswa" :noPadding="true">
            <div class="divide-y divide-slate-200">
                @foreach($revisions as $rev)
                    <div class="p-4 sm:p-5 space-y-2.5 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('homeroom.students.history', $rev->student) }}" class="font-extrabold text-sm text-[#0B2D5C] hover:underline">
                                        {{ $rev->student->user->name }}
                                    </a>
                                    <x-badge variant="forest" size="xs" :dot="false">{{ $rev->student->currentClass?->name ?? '-' }}</x-badge>
                                    <x-badge :variant="$rev->request_type === 'grade' ? 'info' : 'purple'" size="xs" :dot="false">
                                        {{ $rev->request_type === 'grade' ? 'Koreksi Nilai' : 'Koreksi Biodata' }}
                                    </x-badge>
                                    <x-badge :variant="$rev->status === 'approved' ? 'aktif' : ($rev->status === 'rejected' ? 'alfa' : 'warning')" size="xs">
                                        {{ $rev->statusLabel() }}
                                    </x-badge>
                                </div>
                                <p class="text-slate-700 font-semibold">
                                    {{ $rev->fieldLabel() }}
                                    @if($rev->request_type === 'grade' && $rev->subjectFinalGrade?->courseClass?->subject)
                                        : <span class="text-[#0B2D5C]">{{ $rev->subjectFinalGrade->courseClass->subject->name }}</span>
                                        ({{ $rev->schoolClass?->name ?? '-' }}, {{ $rev->academicYear?->label ?? '-' }})
                                    @endif
                                </p>
                                <p class="text-[11px] text-slate-600">
                                    Diajukan {{ $rev->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                                    @if($rev->reviewer)
                                        | Diproses oleh {{ $rev->reviewer->name }} ({{ $rev->reviewed_at?->locale('id')->translatedFormat('d M Y, H:i') }})
                                    @endif
                                </p>
                            </div>

                            @if($rev->attachment_path)
                                <a href="{{ \App\Services\SchoolStorageService::secureUrl($rev->attachment_path) }}" target="_blank" rel="noopener noreferrer"
                                   class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-[#F3F6FB] border border-[#647894] text-[#0B2D5C] font-bold hover:bg-[#EBF2FA] shrink-0">
                                    Lihat Lampiran Bukti
                                </a>
                            @endif
                        </div>

                        <div class="grid sm:grid-cols-3 gap-3 p-3 rounded-xl bg-[#F3F6FB] border border-slate-200/80">
                            <div>
                                <span class="block text-[11px] font-bold text-slate-600">Data Tercatat</span>
                                <p class="mt-0.5 font-semibold text-slate-800 break-words">{{ $rev->old_value !== null && $rev->old_value !== '' ? $rev->old_value : '(kosong)' }}</p>
                            </div>
                            <div>
                                <span class="block text-[11px] font-bold text-slate-600">Usulan / Final</span>
                                <p class="mt-0.5 font-extrabold text-[#0B2D5C] break-words">{{ $rev->approved_value ?? $rev->proposed_value }}</p>
                            </div>
                            <div>
                                <span class="block text-[11px] font-bold text-slate-600">Alasan &amp; Catatan</span>
                                <p class="mt-0.5 text-slate-700 break-words">
                                    {{ $rev->reason }}
                                    @if($rev->reviewer_notes)
                                        <span class="block text-slate-600 mt-0.5"><strong>Wali Kelas:</strong> {{ $rev->reviewer_notes }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if($revisions->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $revisions->links() }}
                </div>
            @endif
        </x-card>
    @endif
</x-app-layout>
