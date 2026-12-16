<x-app-layout title="Kepala Jurusan — VokaLearn">
    <x-page-header
        title="Dashboard Kepala Jurusan (Kajur)"
        subtitle="Monitoring ketercapaian kompetensi kejuruan, tindak lanjut remedial TP, validasi bank soal, dan penerbitan E-Sertifikat."
    >
        <a href="{{ route('kajur.certificates.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs">
            <span>E-Sertifikat &amp; Review Soal</span>
            <span>&rarr;</span>
        </a>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card title="Jurusan Diampu" :value="$majors->count()" subtitle="Kompetensi keahlian" color="forest" iconName="layers" />
        <x-stat-card title="Rata-rata Nilai" :value="round($avgGrade ?? 0, 1)" subtitle="Capaian akhir jurusan" color="lime" iconName="chart" :progress="min(100, round($avgGrade ?? 0, 1))" />
        <x-stat-card title="Perlu Remedial" :value="$remedialCount" subtitle="Di bawah KKTP" color="rose" iconName="alert" />
        <x-stat-card title="Review Soal & Sertifikat" :value="$pendingReviewCount ?? 0" :subtitle="($issuedCertificatesCount ?? 0) . ' sertifikat diterbitkan'" color="amber" iconName="award" :href="route('kajur.certificates.index')" />
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <x-card title="Program Keahlian Diampu" subtitle="Ringkasan rombel dan peserta didik binaan">
                <div class="grid sm:grid-cols-2 gap-3.5">
                    @forelse($majors as $m)
                        <div class="p-4 rounded-2xl bg-[#F8FAF6] border border-slate-200/80 hover:border-[#0B2D5C]/35 transition-colors space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <x-badge variant="forest" size="xs" :dot="false">{{ $m->code }}</x-badge>
                                <span class="text-[11px] font-mono font-bold text-slate-500">{{ $m->program_duration_years }} Tahun</span>
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold font-space text-slate-900 leading-snug">{{ $m->name }}</h4>
                                <p class="text-[11px] text-slate-500 mt-1">{{ $m->classes_count }} Rombel &bull; <strong class="text-[#0B2D5C]">{{ $m->students_count }} Siswa</strong></p>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full">
                            <x-empty-state title="Belum ada jurusan diampu" description="Hubungi Admin Sekolah untuk penugasan Kepala Jurusan." />
                        </div>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Ketercapaian CP/TP &amp; Nilai Praktik UKK" subtitle="Monitoring kompetensi kejuruan dan hasil praktik bengkel/lab">
                <div class="grid grid-cols-2 gap-3 mb-4 text-xs">
                    <div class="p-3 rounded-xl bg-[#EBF2FA] border border-[#B9D3EE]">
                        <p class="text-[10px] font-bold uppercase text-[#0B2D5C]/70">Rata-rata Nilai Praktik</p>
                        <p class="text-xl font-extrabold font-space text-[#0B2D5C] mt-0.5">{{ $practiceAvg !== null ? round($practiceAvg, 1) : '-' }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Rata-rata Ujian UKK</p>
                        <p class="text-xl font-extrabold font-space text-slate-900 mt-0.5">{{ $ukkAvg !== null ? round($ukkAvg, 1) : '-' }}</p>
                    </div>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($cpTpStats ?? [] as $cp)
                        <div class="p-2.5 rounded-xl bg-[#F8FAF6] border border-slate-200/70 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate">{{ $cp['code'] }} — {{ $cp['title'] }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $cp['subject'] }} (KKTP {{ $cp['kktp'] }})</p>
                            </div>
                            @if($cp['avg_score'] !== null)
                                <x-badge :variant="$cp['achieved'] ? 'success' : 'warning'" size="xs" :dot="false">
                                    {{ $cp['avg_score'] }} ({{ $cp['achieved'] ? 'Tercapai' : 'Perlu Penguatan' }})
                                </x-badge>
                            @else
                                <span class="text-[11px] text-slate-400">Belum dinilai</span>
                            @endif
                        </div>
                    @empty
                        <x-empty-state title="Belum ada pemetaan CP/TP kejuruan" />
                    @endforelse
                </div>
                @if(($recentPracticeSubmissions ?? collect())->isNotEmpty())
                    <div class="mt-4 pt-4 border-t border-slate-200 space-y-2 text-xs">
                        <p class="font-extrabold text-[#0B2D5C]">Penilaian Praktik Bengkel / Lab Terbaru</p>
                        @foreach($recentPracticeSubmissions as $ps)
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 truncate">{{ $ps->student?->user?->name ?? '-' }} &bull; {{ $ps->assignment?->title }}</p>
                                    <p class="text-[11px] text-slate-600 truncate">{{ $ps->assignment?->module?->courseClass?->subject?->name }}</p>
                                </div>
                                <x-badge :variant="$ps->final_score >= 75 ? 'success' : 'warning'" size="xs" :dot="false">{{ $ps->final_score }}</x-badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Antrean Remedial Kejuruan" subtitle="Siswa dengan capaian di bawah batas KKTP">
                <div class="space-y-2.5">
                    @forelse($recentRemedials ?? [] as $rem)
                        <div class="p-3 rounded-xl bg-rose-50/60 border border-rose-200/70 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate">{{ $rem->student?->user?->name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-600 truncate">{{ $rem->courseClass?->subject?->name ?? '-' }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-mono font-bold text-[11px]">
                                    {{ $rem->initial_score }} / KKTP {{ $rem->kktp }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <x-empty-state title="Tidak ada remedial tertunda" description="Seluruh siswa pada jurusan Anda telah memenuhi KKTP." />
                    @endforelse
                </div>
            </x-card>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <x-card title="Aksi Cepat Kajur" subtitle="Validasi mutu & sertifikasi kompetensi">
                <div class="space-y-2.5">
                    <x-quick-action :href="route('kajur.certificates.index')" title="Terbitkan E-Sertifikat Kompetensi" subtitle="Sertifikat berbasis QR terverifikasi publik" variant="forest">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="8" r="6"/><path stroke-linecap="round" stroke-linejoin="round" d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                        </x-slot:icon>
                    </x-quick-action>
                    <x-quick-action :href="route('kajur.certificates.index')" title="Review Bank Soal Kejuruan" :subtitle="($pendingReviewCount ?? 0) . ' soal menunggu persetujuan'" variant="lime">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </x-slot:icon>
                    </x-quick-action>
                </div>
            </x-card>

            <x-card title="E-Sertifikat Terbaru" subtitle="Sertifikat kompetensi yang baru diterbitkan">
                <div class="space-y-2.5">
                    @forelse($recentCertificates ?? [] as $cert)
                        <div class="p-3 rounded-xl bg-[#F8FAF6] border border-slate-200/70 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-bold text-slate-900 truncate">{{ $cert->student?->user?->name ?? '-' }}</p>
                                <x-badge :variant="$cert->predicate === 'Sangat Kompeten' ? 'success' : 'lime'" size="xs" :dot="false">{{ $cert->predicate }}</x-badge>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5 truncate">{{ $cert->title }}</p>
                            <p class="text-[10px] font-mono text-slate-400 mt-1">QR: {{ $cert->verification_token }}</p>
                        </div>
                    @empty
                        <x-empty-state title="Belum ada E-Sertifikat" description="Terbitkan E-Sertifikat untuk siswa kompeten dari halaman E-Sertifikat." />
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
