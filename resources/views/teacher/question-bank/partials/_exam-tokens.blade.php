@if(($exams ?? collect())->isNotEmpty())
    <x-card title="Daftar Ujian CBT & Pengaturan Token" subtitle="Ubah token kustom (4–6 huruf/angka), acak ulang token, atau buka/tutup ujian" class="mb-6">
        <div class="grid md:grid-cols-2 gap-3 text-xs">
            @foreach($exams as $ex)
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-extrabold text-[#0B2D5C] text-sm truncate">{{ $ex->title }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ $ex->typeLabel() }}@if($ex->is_makeup) (Susulan)@endif &bull; {{ $ex->courseClass?->subject?->name }} &bull; {{ $ex->courseClass?->schoolClass?->name }} &bull; {{ $ex->attempts_count }} Peserta
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="font-mono font-black text-[#0B2D5C] bg-[#FBBF24] px-2.5 py-1 rounded-lg tracking-wider">{{ $ex->token }}</span>
                            <x-badge :variant="$ex->is_published ? 'aktif' : 'nonaktif'" size="xs" :dot="false">
                                {{ $ex->is_published ? 'Dibuka' : 'Tutup' }}
                            </x-badge>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-slate-200/70">
                        <form action="{{ route('teacher.exams.token.update', $ex) }}" method="POST" class="flex items-center gap-1.5 flex-1 min-w-[180px]">
                            @csrf
                            <input type="text" name="token" value="{{ $ex->token }}" minlength="4" maxlength="6" pattern="[A-Za-z0-9]{4,6}" required
                                   placeholder="Token 4-6 char"
                                   class="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-mono uppercase tracking-wider text-xs">
                            <x-button type="submit" size="xs" variant="secondary">Simpan Token</x-button>
                        </form>
                        <form action="{{ route('teacher.exams.token.update', $ex) }}" method="POST">
                            @csrf
                            <input type="hidden" name="regenerate" value="1">
                            <x-button type="submit" size="xs" variant="lime">Acak Ulang</x-button>
                        </form>
                        <form action="{{ route('teacher.exams.toggle', $ex) }}" method="POST">
                            @csrf
                            <x-button type="submit" size="xs" variant="danger-outline">{{ $ex->is_published ? 'Tutup' : 'Buka' }}</x-button>
                        </form>
                        <div class="flex items-center gap-3 ml-auto">
                            <a href="{{ route('teacher.exams.monitor', $ex) }}" class="text-[11px] font-extrabold text-[#0B2D5C] bg-[#EBF2FA] border border-[#B9D3EE] px-2.5 py-1 rounded-lg hover:bg-[#D7E6F5]">
                                Monitoring
                            </a>
                            <a href="{{ route('teacher.courses.show', $ex->course_class_id) }}" class="text-[11px] font-bold text-[#0B2D5C] hover:underline">
                                Kelola Kelas &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>
@endif
