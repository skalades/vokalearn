@php
    $totalMaterials = $courseClass->modules->sum(fn ($m) => $m->materials->count());
    $totalAssignments = $courseClass->modules->sum(fn ($m) => $m->assignments->count());
    $ungradedSubmissions = $courseClass->modules->flatMap->assignments->flatMap->submissions->whereNull('final_score')->count();
    $ungradedEssays = $courseClass->exams->flatMap->attempts->where('needs_manual_grading', true)->where('status', 'submitted')->count();
    $pendingGradesCount = $ungradedSubmissions + $ungradedEssays;
    $publishedExamsCount = $courseClass->exams->where('is_published', true)->count();
@endphp

<x-app-layout :title="$courseClass->subject->name . ' | ' . $courseClass->schoolClass->name">
    <x-page-header :title="$courseClass->subject->name . ' (' . $courseClass->schoolClass->name . ')'"
                   :subtitle="'KKTP: ' . $courseClass->subject->kktp . ' | Guru: ' . $courseClass->teacher->user->name . ($courseClass->coTeacher ? ' & ' . $courseClass->coTeacher->user->name : '')">
        <form action="{{ route('teacher.courses.sessions.store', $courseClass) }}" method="POST" class="inline-flex gap-2">
            @csrf
            <input type="hidden" name="session_date" value="{{ now()->toDateString() }}">
            <input type="hidden" name="topic" value="Pertemuan {{ $courseClass->sessions->count() + 1 }}: {{ $courseClass->subject->name }}">
            <x-button type="submit" variant="lime" size="sm">+ Buka Sesi Presensi Lapis 2 (QR)</x-button>
        </form>
    </x-page-header>

    <!-- Ringkasan Cepat Kelas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        <x-stat-card title="Bab & Materi" :value="$courseClass->modules->count()" :subtitle="$totalMaterials . ' materi • ' . $totalAssignments . ' tugas'" color="forest" />
        <x-stat-card title="Perlu Dinilai" :value="$pendingGradesCount" :subtitle="$ungradedSubmissions . ' tugas • ' . $ungradedEssays . ' esai CBT'" :color="$pendingGradesCount > 0 ? 'amber' : 'emerald'" />
        <x-stat-card title="Ujian CBT" :value="$courseClass->exams->count()" :subtitle="$publishedExamsCount . ' aktif dibuka'" color="indigo" />
        <x-stat-card title="Siswa Remedial" :value="$remedials->count()" :subtitle="'Ambang KKTP ' . $courseClass->subject->kktp" :color="$remedials->isNotEmpty() ? 'rose' : 'emerald'" />
    </div>

    <!-- Workspace Bertab -->
    <div x-data="{
            tab: 'modules',
            storageKey: 'vokalearn_course_tab_{{ $courseClass->id }}',
            validTabs: ['modules', 'exams', 'sessions', 'grades'],
            init() {
                const urlTab = new URLSearchParams(window.location.search).get('tab');
                const savedTab = sessionStorage.getItem(this.storageKey);
                if (urlTab && this.validTabs.includes(urlTab)) {
                    this.tab = urlTab;
                } else if (savedTab && this.validTabs.includes(savedTab)) {
                    this.tab = savedTab;
                }
            },
            setTab(next) {
                this.tab = next;
                sessionStorage.setItem(this.storageKey, next);
            }
        }">
        <!-- Navigasi Tab -->
        <div class="flex flex-wrap items-center gap-1.5 p-1.5 rounded-2xl bg-white border border-slate-200/80 shadow-xs mb-5 overflow-x-auto">
            <button type="button" @click="setTab('modules')"
                    :class="tab === 'modules' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                <span>Modul &amp; Tugas</span>
                @if($ungradedSubmissions > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-400 text-slate-950 font-extrabold">{{ $ungradedSubmissions }}</span>
                @endif
            </button>

            <button type="button" @click="setTab('exams')"
                    :class="tab === 'exams' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                <span>Ujian CBT</span>
                @if($ungradedEssays > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-400 text-slate-950 font-extrabold">{{ $ungradedEssays }}</span>
                @endif
            </button>

            <button type="button" @click="setTab('sessions')"
                    :class="tab === 'sessions' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                <span>Presensi &amp; Diskusi</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200/80 text-slate-700 font-bold">{{ $courseClass->sessions->count() }}</span>
            </button>

            <button type="button" @click="setTab('grades')"
                    :class="tab === 'grades' ? 'bg-[#0B2D5C] text-[#FBBF24] shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                <span>Nilai &amp; Remedial</span>
                @if($remedials->isNotEmpty())
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-500 text-white font-extrabold">{{ $remedials->count() }}</span>
                @endif
            </button>
        </div>

        <!-- Tab 1: Modul, Materi & Tugas -->
        <div x-show="tab === 'modules'" x-cloak class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold font-space text-slate-900">Daftar Bab, Materi &amp; Penugasan</h2>
                    <p class="text-xs text-slate-500">Klik nama bab untuk membuka atau menutup detail materi dan tugas.</p>
                </div>
                <x-button type="button" size="sm" variant="primary" onclick="document.getElementById('modal-add-module').classList.remove('hidden')">
                    + Tambah Bab
                </x-button>
            </div>

            @forelse($courseClass->modules as $mod)
                @include('teacher.courses.partials._module-card', [
                    'mod' => $mod,
                    'isFirst' => $loop->first,
                    'objectives' => $objectives,
                ])
            @empty
                <x-card>
                    <x-empty-state title="Belum ada bab pembelajaran" description="Tambahkan bab atau modul pertama untuk menyusun materi dan tugas kelas." />
                </x-card>
            @endforelse
        </div>

        <!-- Tab 2: Ujian CBT & Koreksi Esai -->
        <div x-show="tab === 'exams'" x-cloak>
            @include('teacher.courses.partials._tab-exams')
        </div>

        <!-- Tab 3: Sesi Presensi & Forum Diskusi -->
        <div x-show="tab === 'sessions'" x-cloak>
            @include('teacher.courses.partials._tab-sessions-discussions')
        </div>

        <!-- Tab 4: Bobot, Rekap Nilai & Remedial -->
        <div x-show="tab === 'grades'" x-cloak>
            @include('teacher.courses.partials._tab-grades')
        </div>
    </div>

    <!-- Modal Tambah Bab / Modul -->
    <x-modal id="modal-add-module" title="Tambah Bab / Modul Belajar" :subtitle="$courseClass->subject->name . ' (' . $courseClass->schoolClass->name . ')'">
        <form action="{{ route('teacher.courses.modules.store', $courseClass) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="order_index" value="{{ $courseClass->modules->count() + 1 }}">
            <div>
                <label class="font-bold text-slate-700 block mb-1">Judul Bab / Modul</label>
                <input type="text" name="title" placeholder="Contoh: Bab 1: Dasar Pemetaan Topografi" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">Kaitkan Tujuan Pembelajaran (TP)</label>
                <select name="learning_objective_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                    <option value="">-- Tanpa TP --</option>
                    @foreach($objectives as $obj)
                        <option value="{{ $obj->id }}">{{ $obj->code }}: {{ Str::limit($obj->title, 45) }}</option>
                    @endforeach
                </select>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_sequential" value="1">
                <span>Prasyarat Berurutan (siswa harus menyelesaikan modul sebelumnya)</span>
            </label>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <x-button type="button" size="sm" variant="secondary" onclick="document.getElementById('modal-add-module').classList.add('hidden')">Batal</x-button>
                <x-button type="submit" size="sm">+ Tambah Bab</x-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
