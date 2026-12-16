<x-guest-layout title="Verifikasi QR E-Sertifikat & Rapor — VokaLearn">
    <div class="min-h-screen py-12 px-4 flex flex-col items-center justify-center bg-[#F3F6FB]">
        <div class="w-full max-w-xl bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="bg-[#0B2D5C] text-white p-6">
                <p class="text-[11px] font-bold text-[#FBBF24] uppercase tracking-wider">Verifikasi Publik VokaLearn</p>
                <h1 class="text-xl font-extrabold font-space mt-1">Validasi Keaslian E-Sertifikat & Rapor</h1>
            </div>
            <div class="p-6 space-y-5 text-xs">
                <form method="GET" action="{{ route('public.verify.search') }}" class="flex gap-2">
                    <input type="text" name="token" value="{{ $token }}" placeholder="Masukkan Token QR (cth: CERT-SMKN2GRT-GP-2026)" required class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono">
                    <x-button type="submit" variant="primary">Verifikasi</x-button>
                </form>

                @if($certificate)
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-1.5">
                        <x-badge variant="aktif">DOKUMEN SERTIFIKAT VALID</x-badge>
                        <h2 class="text-base font-extrabold text-slate-900 pt-1">{{ $certificate->title }}</h2>
                        <p><strong>Pemilik:</strong> {{ $certificate->student->user->name }} (NISN: {{ $certificate->student->nisn }})</p>
                        <p><strong>Sekolah:</strong> {{ $certificate->school->name }}</p>
                        <p><strong>Jurusan:</strong> {{ $certificate->major->name }}</p>
                        <p><strong>Predikat:</strong> {{ $certificate->predicate }}</p>
                        <p><strong>Tanggal Terbit:</strong> {{ $certificate->issued_at?->format('d F Y') }}</p>
                    </div>
                @elseif($reportCard)
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-1.5">
                        <x-badge variant="aktif">RAPOR DIGITAL VALID</x-badge>
                        <p class="pt-1"><strong>Siswa:</strong> {{ $reportCard->student->user->name }} ({{ $reportCard->student->nisn }})</p>
                        <p><strong>Sekolah:</strong> {{ $reportCard->school->name }}</p>
                        <p><strong>Kelas / Fase:</strong> {{ $reportCard->schoolClass->name }} (Fase {{ $reportCard->phase }})</p>
                        <p><strong>Tahun Ajaran:</strong> {{ $reportCard->academicYear->label }}</p>
                    </div>
                @elseif($token !== '')
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 font-semibold">
                        Token <code>{{ $token }}</code> tidak ditemukan dalam basis data platform VokaLearn.
                    </div>
                @endif

                <a href="{{ route('login') }}" class="inline-block text-[#0B2D5C] font-bold underline">&larr; Kembali ke Halaman Masuk</a>
            </div>
        </div>
    </div>
</x-guest-layout>
