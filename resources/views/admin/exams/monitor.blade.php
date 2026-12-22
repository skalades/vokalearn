<x-app-layout :title="'Pantau Panitia | ' . $exam->title">
    <x-page-header
        title="Monitoring Pengawas CBT (Panitia)"
        :subtitle="$exam->title . ' • ' . ($exam->courseClass?->subject?->name ?? '-') . ' (' . ($exam->courseClass?->schoolClass?->name ?? '-') . ')'"
    >
        <a href="{{ route('admin.exams.committee') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors">
            &larr; Kembali ke Panel Panitia
        </a>
    </x-page-header>

    <livewire:teacher.exam-monitor :exam="$exam" export-route="admin.exams.export" />
</x-app-layout>
