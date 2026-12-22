<x-guest-layout title="Verifikasi QR E-Sertifikat & Rapor | VokaLearn">
    <main id="main-content" class="min-h-dvh py-10 px-4 flex flex-col items-center justify-center bg-[#F3F6FB]">
        <div class="w-full max-w-xl bg-white rounded-2xl shadow-md shadow-[#0B2D5C]/8 border border-[#0B2D5C]/15 overflow-hidden">
            <div class="bg-[#0B2D5C] text-white p-5 sm:p-6 flex items-center gap-3.5">
                <x-brand-mark size="md" surface="dark" />
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[#FBBF24]">Portal Verifikasi Publik</p>
                    <h1 class="text-lg sm:text-xl font-extrabold font-space mt-0.5">Validasi Keaslian E-Sertifikat & Rapor</h1>
                </div>
            </div>
            <div class="p-5 sm:p-6 space-y-5 text-sm">
                <form method="GET" action="{{ route('public.verify.search') }}" class="space-y-2">
                    <label for="verify-token-input" class="block text-xs font-bold text-[#0B2D5C]">Kode Token Dokumen QR</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input id="verify-token-input"
                               type="text"
                               name="token"
                               value="{{ $token }}"
                               placeholder="Contoh: CERT-SMKN2GRT-GP-2026"
                               required
                               class="flex-1 min-h-[44px] rounded-xl border border-[#647894] px-3.5 py-2.5 font-mono text-sm text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                        <x-button type="submit" size="lg" variant="primary">Verifikasi</x-button>
                    </div>
                </form>

                @if($certificate)
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-700 text-xs sm:text-sm space-y-1.5">
                        <x-badge variant="aktif">DOKUMEN SERTIFIKAT VALID</x-badge>
                        <h2 class="text-base font-extrabold text-slate-900 pt-1">{{ $certificate->title }}</h2>
                        <p><strong>Pemilik:</strong> {{ $certificate->student->user->name }} (NISN: {{ $certificate->student->nisn }})</p>
                        <p><strong>Sekolah:</strong> {{ $certificate->school->name }}</p>
                        <p><strong>Jurusan:</strong> {{ $certificate->major->name }}</p>
                        <p><strong>Predikat:</strong> {{ $certificate->predicate }}</p>
                        <p><strong>Tanggal Terbit:</strong> {{ $certificate->issued_at?->format('d F Y') }}</p>
                    </div>
                @elseif($reportCard)
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-700 text-xs sm:text-sm space-y-1.5">
                        <x-badge variant="aktif">RAPOR DIGITAL VALID</x-badge>
                        <p class="pt-1"><strong>Siswa:</strong> {{ $reportCard->student->user->name }} ({{ $reportCard->student->nisn }})</p>
                        <p><strong>Sekolah:</strong> {{ $reportCard->school->name }}</p>
                        <p><strong>Kelas / Fase:</strong> {{ $reportCard->schoolClass->name }} (Fase {{ $reportCard->phase }})</p>
                        <p><strong>Tahun Ajaran:</strong> {{ $reportCard->academicYear->label }}</p>
                    </div>
                @elseif($token !== '')
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-600 text-rose-800 text-xs sm:text-sm font-semibold" role="alert">
                        Token <code>{{ $token }}</code> tidak ditemukan dalam basis data platform VokaLearn.
                    </div>
                @endif

                <a href="{{ route('login') }}" class="inline-flex items-center min-h-[44px] text-xs sm:text-sm text-[#0B2D5C] font-bold underline hover:text-[#123E7A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </div>
    </main>
</x-guest-layout>
