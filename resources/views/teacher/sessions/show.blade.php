<x-app-layout title="Verifikasi Presensi Lapis 2 | Guru Mapel">
    <x-page-header :title="'Verifikasi Kehadiran Sesi: ' . $session->courseClass->subject->name"
                   :subtitle="$session->courseClass->schoolClass->name . ' | ' . $session->session_date->format('d M Y') . ' | Token QR Dinamis: ' . $session->qr_token" />

    @if($qrDataUri)
        <x-card title="QR Code Dinamis Sesi Mapel" subtitle="Tampilkan di layar kelas agar siswa dapat scan langsung melalui menu Presensi" class="mb-6">
            <div class="flex flex-wrap items-center gap-6">
                <div class="p-3 rounded-2xl bg-white border-2 border-[#0B2D5C] inline-block">
                    <img src="{{ $qrDataUri }}" alt="QR Token {{ $session->qr_token }}" class="w-36 h-36">
                </div>
                <div class="space-y-2 text-xs">
                    <p class="font-bold text-slate-600">Token Sesi:</p>
                    <p class="text-2xl font-black font-mono text-[#0B2D5C] tracking-wider bg-[#FBBF24] px-3 py-1 rounded-xl inline-block">{{ $session->qr_token }}</p>
                    <p class="text-slate-500">Berlaku hingga: {{ $session->qr_expires_at?->format('d M Y H:i') ?? '-' }}</p>
                </div>
            </div>
        </x-card>
    @endif

    <x-card title="Verifikasi Ulang Siswa (Perbandingan dengan Lapis 1 Gerbang)" subtitle="Siswa yang Hadir di gerbang namun ditandai Bolos Mapel otomatis memicu anomali & notifikasi WA orang tua.">
        <x-slot:headerActions>
            <x-button type="button" size="xs" variant="lime" onclick="document.querySelectorAll('.lapis2-status').forEach(s => { if (s.dataset.gateLeave !== '1') s.value = 'hadir'; })">
                1-Klik Hadir Semua (Non-Izin)
            </x-button>
        </x-slot:headerActions>

        <form action="{{ route('teacher.sessions.verify', $session) }}" method="POST" class="space-y-4">
            @csrf
            <x-table-container>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Siswa</th>
                            <th class="px-4 py-3">Status Lapis 1 (Gerbang)</th>
                            <th class="px-4 py-3">Status Lapis 2 (Sesi Mapel)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $st)
                            @php
                                $gate = $gateMap->get($st->id);
                                $isGateLeave = $gate && in_array($gate->gate_status, ['izin', 'sakit'], true);
                                $current = $classAttMap->get($st->id)?->status ?? ($isGateLeave ? $gate->gate_status : 'hadir');
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-bold">{{ $st->user->name }} <span class="text-slate-400 font-normal">({{ $st->nisn }})</span></td>
                                <td class="px-4 py-3">
                                    @if($gate)
                                        <x-badge :variant="$gate->gate_status" size="xs">{{ strtoupper($gate->gate_status) }}</x-badge>
                                        @if($gate->checkin_at)
                                            <span class="text-[11px] font-mono text-slate-500 ml-1">{{ $gate->checkin_at->format('H:i') }}</span>
                                        @endif
                                    @else
                                        <x-badge variant="alfa" size="xs">Belum Check-in</x-badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <select name="statuses[{{ $st->id }}]" data-gate-leave="{{ $isGateLeave ? '1' : '0' }}" class="lapis2-status rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                                        <option value="hadir" @selected($current === 'hadir')>Hadir di Kelas</option>
                                        <option value="dispen" @selected($current === 'dispen')>Dispen / UKS / Piket</option>
                                        <option value="izin" @selected($current === 'izin')>Izin</option>
                                        <option value="sakit" @selected($current === 'sakit')>Sakit</option>
                                        <option value="bolos_mapel" @selected($current === 'bolos_mapel')>Bolos Mapel</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-table-container>

            <x-button type="submit" variant="primary" size="lg">Simpan &amp; Rekonsiliasi Presensi Lapis 2</x-button>
        </form>
    </x-card>
</x-app-layout>
