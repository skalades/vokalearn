<div class="grid lg:grid-cols-5 gap-5">
    <!-- Kolom Kiri: Sesi Pertemuan (Lapis 2) -->
    <div class="lg:col-span-2">
        <x-card title="Sesi Pertemuan (Lapis 2)" :subtitle="$courseClass->sessions->count() . ' sesi tercatat'">
            <div class="space-y-2 text-xs max-h-[540px] overflow-y-auto custom-scrollbar pr-1">
                @forelse($courseClass->sessions->sortByDesc('id') as $ses)
                    <a href="{{ route('teacher.sessions.show', $ses) }}" class="block p-3 rounded-xl bg-slate-50 hover:bg-[#EBF2FA] border border-slate-200/70 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">{{ $ses->session_date->format('d/m/Y') }}</span>
                            <span class="font-mono text-[10px] font-bold bg-[#0B2D5C] text-[#FBBF24] px-2 py-0.5 rounded">{{ $ses->qr_token }}</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-1">{{ $ses->topic }}</p>
                    </a>
                @empty
                    <x-empty-state title="Belum ada sesi pertemuan" description="Klik tombol '+ Buka Sesi Presensi Lapis 2 (QR)' di atas untuk memulai sesi." />
                @endforelse
            </div>
        </x-card>
    </div>

    <!-- Kolom Kanan: Forum Diskusi Kelas -->
    <div class="lg:col-span-3">
        <x-card title="Forum Diskusi Kelas" :subtitle="$courseClass->discussions->whereNull('parent_id')->count() . ' topik diskusi'">
            <form action="{{ route('teacher.courses.discussions.store', $courseClass) }}" method="POST" class="space-y-2.5 mb-5 text-xs p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                @csrf
                <select name="module_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                    <option value="">Diskusi Umum Kelas</option>
                    @foreach($courseClass->modules as $mod)
                        <option value="{{ $mod->id }}">Bab: {{ $mod->title }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <input type="text" name="body" placeholder="Tulis diskusi atau arahan praktik..." required class="flex-1 rounded-xl border border-slate-300 px-3 py-2 bg-white">
                    <x-button type="submit" size="sm">Kirim</x-button>
                </div>
            </form>

            <div class="space-y-3 text-xs">
                @forelse($courseClass->discussions->whereNull('parent_id') as $disc)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold text-[#0B2D5C]">
                                {{ $disc->user->name }}
                                <span class="text-[10px] text-slate-400 font-normal">&bull; {{ $disc->created_at->diffForHumans() }}</span>
                            </p>
                            @if($disc->module)
                                <span class="px-2 py-0.5 rounded bg-[#EBF2FA] text-[#0B2D5C] text-[10px] font-bold">{{ $disc->module->title }}</span>
                            @endif
                        </div>
                        <p class="text-slate-700 leading-relaxed">{{ $disc->body }}</p>

                        @if($disc->replies->isNotEmpty())
                            <div class="pl-3 border-l-2 border-[#B9D3EE] space-y-1.5">
                                @foreach($disc->replies as $rep)
                                    <div class="p-2.5 rounded-lg bg-white border border-slate-100 text-[11px]">
                                        <span class="font-bold text-[#0B2D5C]">{{ $rep->user->name }}:</span> {{ $rep->body }}
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('teacher.courses.discussions.store', $courseClass) }}" method="POST" class="flex gap-2 pt-1">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $disc->id }}">
                            <input type="text" name="body" placeholder="Balas diskusi..." required class="flex-1 rounded-lg border border-slate-200 px-3 py-1.5 bg-white">
                            <x-button type="submit" size="xs" variant="secondary">Balas</x-button>
                        </form>
                    </div>
                @empty
                    <x-empty-state title="Belum ada diskusi" description="Mulai diskusi atau beri arahan praktik kepada siswa." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>
