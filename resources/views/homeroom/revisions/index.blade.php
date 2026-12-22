<x-app-layout title="Persetujuan Revisi Biodata & Nilai Historis | Wali Kelas">
    <x-page-header
        title="Persetujuan Revisi Biodata & Nilai"
        subtitle="Tinjau pengajuan koreksi biodata maupun nilai semester sebelumnya dari siswa kelas perwalian Anda. Setiap persetujuan tercatat di Audit Log."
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
               class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-extrabold border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] {{ $statusFilter === $key ? 'bg-[#0B2D5C] text-[#FBBF24] border-[#0B2D5C]' : 'bg-white text-slate-700 border-slate-300 hover:bg-[#EBF2FA]' }}">
                <span>{{ $label }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[11px] tabular-nums {{ $statusFilter === $key ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $counts[$key] }}
                </span>
            </a>
        @endforeach
    </div>

    <x-card title="Daftar Pengajuan Siswa" :noPadding="true">
        <div class="divide-y divide-slate-200">
            @forelse($revisions as $rev)
                <div class="p-4 sm:p-5 space-y-3 text-xs">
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
                               class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl bg-[#F3F6FB] border border-slate-300 text-[#0B2D5C] font-bold hover:bg-[#EBF2FA] shrink-0">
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
                            <span class="block text-[11px] font-bold text-slate-600">Usulan Siswa</span>
                            <p class="mt-0.5 font-extrabold text-[#0B2D5C] break-words">{{ $rev->proposed_value }}</p>
                        </div>
                        <div>
                            <span class="block text-[11px] font-bold text-slate-600">Alasan Pengajuan</span>
                            <p class="mt-0.5 text-slate-700 break-words">{{ $rev->reason }}</p>
                        </div>
                    </div>

                    @if($rev->status === 'pending')
                        <div class="grid lg:grid-cols-2 gap-3 pt-1">
                            <form action="{{ route('homeroom.revisions.approve', $rev) }}" method="POST" class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                                @csrf
                                <p class="font-extrabold text-emerald-900">Setujui &amp; Terapkan Perubahan</p>
                                <div class="grid sm:grid-cols-2 gap-2">
                                    <div>
                                        <label for="approved-{{ $rev->id }}" class="block text-[11px] font-semibold text-emerald-900 mb-1">Nilai Final (opsional ubah)</label>
                                        <input id="approved-{{ $rev->id }}" type="text" name="approved_value" value="{{ $rev->proposed_value }}" class="w-full min-h-[40px] rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                                    </div>
                                    <div>
                                        <label for="appnote-{{ $rev->id }}" class="block text-[11px] font-semibold text-emerald-900 mb-1">Catatan Wali Kelas</label>
                                        <input id="appnote-{{ $rev->id }}" type="text" name="reviewer_notes" placeholder="Contoh: Sesuai KK / leger asli" class="w-full min-h-[40px] rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                                    </div>
                                </div>
                                <x-button type="submit" variant="success" size="sm" class="min-h-[40px]">Setujui &amp; Simpan ke Data Resmi</x-button>
                            </form>

                            <form action="{{ route('homeroom.revisions.reject', $rev) }}" method="POST" class="p-3 rounded-xl bg-rose-50/60 border border-rose-200 space-y-2">
                                @csrf
                                <p class="font-extrabold text-rose-900">Tolak Pengajuan</p>
                                <div>
                                    <label for="rejnote-{{ $rev->id }}" class="block text-[11px] font-semibold text-rose-900 mb-1">Alasan Penolakan (wajib)</label>
                                    <input id="rejnote-{{ $rev->id }}" type="text" name="reviewer_notes" required placeholder="Jelaskan kekurangan bukti atau alasan penolakan" class="w-full min-h-[40px] rounded-lg border border-rose-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                                </div>
                                <x-button type="submit" variant="danger-outline" size="sm" class="min-h-[40px]">Tolak Pengajuan</x-button>
                            </form>
                        </div>
                    @elseif($rev->reviewer_notes || $rev->approved_value)
                        <p class="text-slate-700 bg-slate-50 rounded-xl px-3 py-2 border border-slate-200">
                            @if($rev->status === 'approved' && $rev->approved_value)
                                <strong>Diterapkan:</strong> {{ $rev->approved_value }}
                            @endif
                            @if($rev->reviewer_notes)
                                <span class="ml-1"><strong>Catatan Wali Kelas:</strong> {{ $rev->reviewer_notes }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            @empty
                <div class="p-6">
                    <x-empty-state title="Tidak ada pengajuan revisi" description="Belum ada pengajuan perbaikan biodata atau nilai pada filter status ini." />
                </div>
            @endforelse
        </div>
        @if($revisions->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $revisions->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
