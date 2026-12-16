<?php

namespace App\Livewire\Teacher;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\ExamProctorService;
use Illuminate\Support\Str;
use Livewire\Component;

class ExamMonitor extends Component
{
    public Exam $exam;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $autoRefresh = true;

    public string $exportRoute = 'teacher.exams.export';

    public ?string $flashMessage = null;

    public string $flashType = 'success';

    public function mount(Exam $exam, string $exportRoute = 'teacher.exams.export'): void
    {
        $this->authorize('manage', $exam->courseClass);
        $this->exam = $exam->load(['courseClass.schoolClass', 'courseClass.subject']);
        $this->exportRoute = $exportRoute;
    }

    public function setStatusFilter(string $filter): void
    {
        $allowed = ['all', 'not_started', 'in_progress', 'needs_grading', 'finished', 'flagged'];
        $this->statusFilter = in_array($filter, $allowed, true) ? $filter : 'all';
    }

    public function toggleAutoRefresh(): void
    {
        $this->autoRefresh = ! $this->autoRefresh;
    }

    public function togglePublish(): void
    {
        $this->authorize('manage', $this->exam->courseClass);
        $this->exam->update(['is_published' => ! $this->exam->is_published]);
        $this->exam->refresh();

        $this->setFlash(
            $this->exam->is_published
                ? "Ujian \"{$this->exam->title}\" dibuka untuk siswa."
                : "Ujian \"{$this->exam->title}\" ditutup dari siswa."
        );
    }

    public function regenerateToken(): void
    {
        $this->authorize('manage', $this->exam->courseClass);
        $newToken = Str::upper(Str::random(6));
        $this->exam->update(['token' => $newToken]);
        $this->exam->refresh();

        $this->setFlash("Token CBT diperbarui menjadi {$newToken}.");
    }

    public function forceSubmit(int $attemptId, ExamProctorService $proctor): void
    {
        $this->authorize('manage', $this->exam->courseClass);

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)
            ->with('student.user')
            ->find($attemptId);

        if (! $attempt) {
            $this->setFlash('Data pengerjaan siswa tidak ditemukan.', 'error');

            return;
        }

        if ($attempt->status !== 'in_progress') {
            $this->setFlash('Sesi siswa ini sudah dikumpulkan sebelumnya.', 'error');

            return;
        }

        $graded = $proctor->forceSubmit($attempt);
        $studentName = $attempt->student?->user?->name ?? 'Siswa';
        $scoreInfo = $graded->needs_manual_grading ? 'Menunggu koreksi esai' : "Nilai: {$graded->score}";

        $this->setFlash("Pengerjaan {$studentName} berhasil di-force submit ({$scoreInfo}).");
    }

    public function forceSubmitAll(ExamProctorService $proctor): void
    {
        $this->authorize('manage', $this->exam->courseClass);
        $count = $proctor->forceSubmitAllInProgress($this->exam);

        if ($count === 0) {
            $this->setFlash('Tidak ada peserta yang sedang mengerjakan saat ini.', 'error');

            return;
        }

        $this->setFlash("{$count} sesi pengerjaan yang aktif berhasil di-force submit.");
    }

    public function resetAttempt(int $attemptId, ExamProctorService $proctor): void
    {
        $this->authorize('manage', $this->exam->courseClass);

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)
            ->with('student.user')
            ->find($attemptId);

        if (! $attempt) {
            $this->setFlash('Data pengerjaan siswa tidak ditemukan atau sudah direset.', 'error');

            return;
        }

        $studentName = $attempt->student?->user?->name ?? 'Siswa';
        $proctor->resetAttempt($attempt);

        $this->setFlash("Percobaan ujian {$studentName} berhasil direset. Siswa dapat memulai ulang dengan token ujian.");
    }

    private function setFlash(string $message, string $type = 'success'): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }

    public function render(ExamProctorService $proctor)
    {
        $this->exam->refresh()->loadMissing(['courseClass.schoolClass', 'courseClass.subject']);
        $roster = $proctor->buildRoster($this->exam, $this->search, $this->statusFilter);

        return view('livewire.teacher.exam-monitor', [
            'rows' => $roster['rows'],
            'summary' => $roster['summary'],
        ]);
    }
}
