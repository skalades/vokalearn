{{-- Forum Diskusi Kelas Sidebar / Mobile Tab --}}
<div id="diskusi" class="lg:col-span-4 lg:sticky lg:top-20" :class="activeTab === 'diskusi' ? 'block' : 'hidden lg:block'">
    <div class="bg-white rounded-2xl border border-slate-300/80 shadow-xs overflow-hidden">
        <div class="px-4 py-3.5 sm:px-5 border-b border-slate-200">
            <h2 class="text-base font-extrabold font-space text-[#0B2D5C]">Forum Diskusi Kelas</h2>
            <p class="text-xs text-slate-600 mt-0.5">Tanya materi atau diskusikan tugas bersama guru &amp; teman</p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            @if(!$student->isAlumni())
                <form action="{{ route('student.courses.discussions.store', $courseClass) }}" method="POST"
                      x-data="{ selectedModule: @js((string) old('module_id', '')), touched: false, sending: false }"
                      x-effect="if (!touched && activeModuleId) selectedModule = String(activeModuleId)"
                      @submit="sending = true"
                      class="space-y-2.5 text-xs">
                    @csrf
                    <div>
                        <label for="discussion-module-select" class="sr-only">Pilih bab diskusi</label>
                        <select id="discussion-module-select" name="module_id" x-model="selectedModule" @change="touched = true"
                                class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs font-semibold text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                            <option value="">Diskusi Umum Kelas</option>
                            @foreach($courseClass->modules as $mod)
                                <option value="{{ $mod->id }}">
                                    {{ \Illuminate\Support\Str::startsWith(strtolower($mod->title), 'bab') ? $mod->title : 'Bab: ' . $mod->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <label for="discussion-body-input" class="sr-only">Tulis pertanyaan materi</label>
                        <input id="discussion-body-input" type="text" name="body" placeholder="Tanyakan materi..." required
                               class="flex-1 min-w-0 min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-sm text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                        <x-button type="submit" size="sm" class="shrink-0 min-h-[44px] px-4" x-bind:disabled="sending">
                            <span x-text="sending ? '...' : 'Kirim'"></span>
                        </x-button>
                    </div>
                </form>
            @endif

            <div class="divide-y divide-slate-200/80 lg:max-h-[540px] lg:overflow-y-auto lg:custom-scrollbar lg:pr-1 text-xs">
                @forelse($discussionThreads as $d)
                    <div class="py-3.5 first:pt-0 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-[#0B2D5C] text-[13px] truncate min-w-0">{{ $d->user->name }}</p>
                            @if($d->module)
                                <span class="px-2 py-0.5 rounded-md bg-[#EBF2FA] text-[#0B2D5C] border border-[#0B2D5C]/25 text-[11px] font-bold shrink-0 max-w-[170px] truncate">{{ $d->module->title }}</span>
                            @endif
                        </div>
                        <p class="text-[13px] text-slate-700 leading-relaxed break-words">{{ $d->body }}</p>

                        @if($d->replies->isNotEmpty())
                            <div class="pl-3 border-l-2 border-[#0B2D5C]/35 space-y-2">
                                @foreach($d->replies as $rep)
                                    <div class="text-xs leading-relaxed break-words text-slate-700">
                                        <span class="font-bold text-[#0B2D5C]">{{ $rep->user->name }}:</span> {{ $rep->body }}
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if(!$student->isAlumni())
                            <form action="{{ route('student.courses.discussions.store', $courseClass) }}" method="POST" class="flex gap-1.5 pt-1">
                                @csrf
                                <input type="hidden" name="parent_id" value="{{ $d->id }}">
                                <label for="reply-input-{{ $d->id }}" class="sr-only">Balas diskusi {{ $d->user->name }}</label>
                                <input id="reply-input-{{ $d->id }}" type="text" name="body" placeholder="Balas diskusi..." required
                                       class="flex-1 min-w-0 min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-xs text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                                <x-button type="submit" size="xs" variant="secondary" class="shrink-0 min-h-[44px] px-3.5">Balas</x-button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-600 text-center py-5">Belum ada diskusi. Ajukan pertanyaan pertamamu di atas.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
