<x-guest-layout :title="'Portofolio Karya | ' . $student->user->name">
    <div class="min-h-dvh py-10 px-4 bg-[#F3F6FB]">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="bg-[#0B2D5C] text-white rounded-2xl p-6 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-brand-mark size="sm" :showSubtitle="false" />
                        <span class="text-white/35" aria-hidden="true">&bull;</span>
                        <p class="text-xs font-semibold text-[#FBBF24]">Portofolio Digital Siswa SMK</p>
                    </div>
                    <h1 class="text-2xl font-extrabold font-space">{{ $student->user->name }}</h1>
                    <p class="text-xs text-[#DAE7F7]">{{ $student->school->name }} &bull; {{ $student->major->name }} &bull; NISN: {{ $student->nisn }}</p>
                </div>
                @if(!empty($portfolioQrDataUri))
                    <div class="bg-white p-2 rounded-xl shrink-0 self-start sm:self-center">
                        <img src="{{ $portfolioQrDataUri }}" alt="QR Portofolio {{ $student->user->name }}" width="80" height="80" class="w-20 h-20">
                    </div>
                @endif
            </div>

            <x-card title="Sertifikat Kompetensi Terverifikasi">
                <div class="space-y-2 text-xs">
                    @forelse($certificates as $c)
                        <div class="p-3 rounded-xl bg-[#F3F6FB] flex items-center justify-between">
                            <div>
                                <p class="font-bold text-[#0B2D5C]">{{ $c->title }}</p>
                                <p class="text-[11px] text-slate-600">{{ $c->predicate }} &bull; Token: <code>{{ $c->verification_token }}</code></p>
                            </div>
                            <a href="{{ route('public.verify.search', ['token' => $c->verification_token]) }}" class="min-h-[44px] inline-flex items-center px-3 rounded-xl font-bold text-[#0B2D5C] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">Cek QR</a>
                        </div>
                    @empty
                        <p class="text-xs text-slate-600">Belum ada sertifikat diterbitkan.</p>
                    @endforelse
                </div>
            </x-card>

            @if(($pklReport && $pklReport->pkl_summary) || $student->pkl_result_summary || $student->pkl_company_name)
                @php $pkl = $pklReport?->pkl_summary ?? $student->pkl_result_summary ?? []; @endphp
                <x-card title="Pengalaman Praktik Kerja Lapangan (VokaTrack)">
                    <div class="p-3 rounded-xl bg-teal-50 border border-teal-200 text-xs space-y-1">
                        <p class="font-extrabold text-teal-900">{{ $pkl['company'] ?? $student->pkl_company_name }}</p>
                        <p class="text-teal-800">Lokasi: {{ $pkl['location'] ?? '-' }} &bull; Durasi: {{ $pkl['duration_months'] ?? '-' }} bulan &bull; Nilai: <strong>{{ $pkl['score'] ?? '-' }}</strong> ({{ $pkl['predicate'] ?? '-' }})</p>
                        @if(!empty($pkl['certificate_url']))
                            <a href="{{ $pkl['certificate_url'] }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] inline-flex items-center mt-1 font-bold text-[#0B2D5C] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">Lihat E-Sertifikat PKL</a>
                        @endif
                    </div>
                </x-card>
            @endif

            <x-card title="Karya Praktik Kejuruan Terbaik">
                <div class="space-y-3 text-xs">
                    @forelse($portfolios as $p)
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="flex items-center justify-between">
                                <h3 class="font-extrabold text-slate-900">{{ $p->portfolio_title ?? $p->assignment->title }}</h3>
                                <x-badge variant="aktif" size="xs">Nilai: {{ $p->final_score }}</x-badge>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">{{ $p->assignment->module->courseClass->subject->name }}</p>
                            @if($p->submission_text)
                                <p class="mt-2 text-slate-700">{{ $p->submission_text }}</p>
                            @endif
                            @if($p->file_path)
                                <p class="mt-2 text-[11px] font-semibold text-[#0B2D5C]">Lampiran karya terverifikasi: {{ basename($p->file_path) }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-600">Belum ada karya portofolio.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-guest-layout>
