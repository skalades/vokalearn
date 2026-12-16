@php
    $todayPassCount = $gatePasses->filter(fn ($gp) => $gp->pass_date?->isToday())->count();
    $todayDisciplineCount = $disciplineRecords->filter(fn ($dr) => $dr->record_date?->isToday())->count();
    $totalPointsRecorded = $disciplineRecords->sum('points');
@endphp

<x-app-layout title="Guru Piket & BK — VokaLearn">
    <x-page-header
        title="Portal Guru Piket & Bimbingan Konseling (BK)"
        subtitle="Penerbitan surat izin keluar/pulang awal yang tersinkron ke presensi Lapis 2, pencatatan poin kedisiplinan, dan surat panggilan orang tua."
    />

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card title="Siswa Aktif" :value="$students->count()" subtitle="Terdaftar di sekolah" color="forest" iconName="users" />
        <x-stat-card title="Gate Pass Hari Ini" :value="$todayPassCount" :subtitle="'Total riwayat: ' . $gatePasses->count()" color="lime" iconName="clock" />
        <x-stat-card title="Catatan BK Hari Ini" :value="$todayDisciplineCount" :subtitle="'Total rekaman: ' . $disciplineRecords->count()" color="amber" iconName="shield" />
        <x-stat-card title="Akumulasi Poin" :value="$totalPointsRecorded" subtitle="Dari catatan terbaru" color="rose" iconName="alert" />
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <x-card title="Terbitkan Izin Keluar / Pulang Awal (Gate Pass)" subtitle="Otomatis mencegah status bolos pada verifikasi Lapis 2" accent="forest">
            <form action="{{ route('piket.gate-passes.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Siswa</label>
                    <select name="student_id" required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-3 py-2.5">
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->user->name }} ({{ $st->currentClass?->name ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Jenis Izin</label>
                        <select name="type" class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-2.5 py-2">
                            <option value="izin_keluar">Izin Keluar Sementara</option>
                            <option value="pulang_awal">Pulang Awal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Jam Keluar</label>
                        <input type="time" name="leave_time" value="{{ now()->format('H:i') }}" required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Estimasi Kembali</label>
                        <input type="time" name="return_time" class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-2.5 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Alasan Izin</label>
                    <textarea name="reason" rows="2" placeholder="Contoh: Tugas lomba LKS, keperluan keluarga mendesak..." required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-3 py-2"></textarea>
                </div>
                <x-button type="submit" variant="primary" class="w-full">Terbitkan Gate Pass</x-button>
            </form>
        </x-card>

        <x-card title="Catat Pelanggaran & Pembinaan BK" subtitle="Tambahkan poin kedisiplinan dan tindak lanjut konseling" accent="rose">
            <form action="{{ route('piket.discipline.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Siswa</label>
                    <select name="student_id" required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-3 py-2.5">
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->user->name }} ({{ $st->currentClass?->name ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kategori</label>
                        <select name="category" class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-2.5 py-2">
                            <option value="terlambat">Terlambat</option>
                            <option value="bolos_mapel">Bolos Mapel</option>
                            <option value="lainnya">Pelanggaran Tata Tertib</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Bobot Poin</label>
                        <input type="number" name="points" value="10" min="1" max="100" required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-3 py-2" placeholder="Poin">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Kronologi Pelanggaran</label>
                    <input type="text" name="notes" placeholder="Uraian singkat kejadian..." required class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Tindakan Pembinaan BK (Opsional)</label>
                    <input type="text" name="counseling_action" placeholder="Contoh: Konseling individu, surat pernyataan..." class="w-full rounded-xl border border-slate-200 bg-[#F8FAF6] focus:bg-white focus:border-[#0B2D5C] focus:ring-0 px-3 py-2">
                </div>
                <x-button type="submit" variant="danger" class="w-full">Simpan Catatan BK</x-button>
            </form>
        </x-card>
    </div>

    <div class="grid lg:grid-cols-2 gap-6" x-data="{ historyQuery: '' }">
        <x-card title="Riwayat Gate Pass Terbaru" subtitle="Izin keluar sementara & pulang awal">
            <x-slot:headerActions>
                <input type="search" x-model="historyQuery" placeholder="Filter nama / kode..." class="w-40 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1 text-[11px]">
            </x-slot:headerActions>
            <div class="space-y-2.5 text-xs">
                @forelse($gatePasses as $gp)
                    <div class="p-3.5 rounded-xl bg-[#F8FAF6] border border-slate-200/70 flex items-center justify-between gap-3"
                         data-search="{{ strtolower($gp->student->user->name . ' ' . $gp->pass_code) }}"
                         x-show="historyQuery === '' || $el.dataset.search.includes(historyQuery.toLowerCase())">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-extrabold text-slate-900 truncate">{{ $gp->student->user->name }}</p>
                                <span class="px-2 py-0.5 rounded bg-[#EBF2FA] text-[#0B2D5C] font-mono font-bold text-[10px]">{{ $gp->pass_code }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">{{ $gp->pass_date->format('d/m/Y') }} &bull; {{ $gp->leave_time }} &bull; {{ $gp->reason }}</p>
                        </div>
                        <x-badge variant="info" size="xs" class="shrink-0">{{ str_replace('_', ' ', $gp->type) }}</x-badge>
                    </div>
                @empty
                    <x-empty-state title="Belum ada Gate Pass" />
                @endforelse
            </div>
        </x-card>

        <x-card title="Akumulasi Poin Kedisiplinan & Surat Panggilan" subtitle="Cetak surat panggilan orang tua dalam 1 klik">
            <div class="space-y-2.5 text-xs">
                @forelse($disciplineRecords as $dr)
                    <div class="p-3.5 rounded-xl bg-[#F8FAF6] border border-slate-200/70 flex items-center justify-between gap-3"
                         data-search="{{ strtolower($dr->student->user->name . ' ' . $dr->notes) }}"
                         x-show="historyQuery === '' || $el.dataset.search.includes(historyQuery.toLowerCase())">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-extrabold text-slate-900 truncate">{{ $dr->student->user->name }}</p>
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-mono font-extrabold text-[10px]">+{{ $dr->points }} poin</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">{{ $dr->record_date->format('d/m/Y') }} &bull; {{ $dr->notes }}</p>
                        </div>
                        <form method="POST" action="{{ route('piket.summon.issue', $dr->student) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] text-[#FBBF24] text-[11px] font-extrabold transition-colors">
                                Surat PDF
                            </button>
                        </form>
                    </div>
                @empty
                    <x-empty-state title="Belum ada catatan pelanggaran" />
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
