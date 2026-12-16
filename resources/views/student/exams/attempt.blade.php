<x-student-mobile-layout :title="'CBT: ' . $attempt->exam->title">
    <livewire:student.exam-runner :attempt="$attempt" />
</x-student-mobile-layout>
