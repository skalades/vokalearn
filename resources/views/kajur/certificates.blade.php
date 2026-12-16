<x-app-layout title="E-Sertifikat Kompetensi & Review Soal — Kajur">
    <x-page-header title="E-Sertifikat Kompetensi & Review Bank Soal" subtitle="Terbitkan sertifikat kejuruan bertoken QR publik dan review validitas soal kejuruan." />

    <div class="grid lg:grid-cols-2 gap-6">
        <x-card title="Terbitkan E-Sertifikat Kompetensi (QR Publik)">
            <form action="{{ route('kajur.certificates.issue') }}" method="POST" class="space-y-3 text-xs mb-5">
                @csrf
                <select name="student_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($students as $st)
                        <option value="{{ $st->id }}">{{ $st->user->name }} — {{ $st->major->code }}</option>
                    @endforeach
                </select>
                <input type="text" name="title" placeholder="Judul Sertifikat (cth: Sertifikat UKK Web Development)" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <input type="text" name="competency_unit" placeholder="Unit Kompetensi SKKNI" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <select name="predicate" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="Sangat Kompeten">Sangat Kompeten</option>
                    <option value="Kompeten">Kompeten</option>
                </select>
                <x-button type="submit" variant="primary" class="w-full">Terbitkan & Setujui E-Sertifikat</x-button>
            </form>

            <div class="space-y-2 text-xs">
                @foreach($certificates as $cert)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <p class="font-bold">{{ $cert->title }}</p>
                            <p class="text-[11px] text-slate-500">{{ $cert->student->user->name }} &bull; Token: <code>{{ $cert->verification_token }}</code></p>
                        </div>
                        <a href="{{ route('public.verify.search', ['token' => $cert->verification_token]) }}" target="_blank" class="text-xs font-bold text-[#0B2D5C] underline">Verifikasi</a>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Review Bank Soal Kejuruan">
            <div class="space-y-2 text-xs">
                @forelse($questions as $q)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold">{{ $q->subject->name }}</span>
                            <x-badge :variant="$q->review_status" size="xs">{{ ucfirst($q->review_status) }}</x-badge>
                        </div>
                        <p class="text-slate-700">{{ Str::limit($q->question_text, 100) }}</p>
                        @if($q->review_notes)
                            <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-300/60 rounded-lg px-2.5 py-1.5">Catatan Revisi: {{ $q->review_notes }}</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-2">
                            <form action="{{ route('kajur.questions.review', $q) }}" method="POST">
                                @csrf <input type="hidden" name="review_status" value="approved">
                                <x-button type="submit" size="xs" variant="success">Setujui</x-button>
                            </form>
                            <form action="{{ route('kajur.questions.review', $q) }}" method="POST" class="flex items-center gap-1.5 flex-1">
                                @csrf <input type="hidden" name="review_status" value="revision">
                                <input type="text" name="review_notes" value="{{ $q->review_notes }}" placeholder="Catatan revisi (opsional)" class="flex-1 rounded-lg border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                <x-button type="submit" size="xs" variant="danger-outline">Minta Revisi</x-button>
                            </form>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada soal kejuruan" />
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
