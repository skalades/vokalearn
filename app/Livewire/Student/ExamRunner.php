<?php

namespace App\Livewire\Student;

use App\Models\ExamAttempt;
use App\Models\QuestionBank;
use App\Services\ExamGradingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ExamRunner extends Component
{
    #[Locked]
    public ExamAttempt $attempt;

    public array $answers = [];

    #[Locked]
    public int $tabSwitchCount = 0;

    #[Locked]
    public int $remainingSeconds = 0;

    public function mount(ExamAttempt $attempt, ExamGradingService $grading): void
    {
        $student = auth()->user()?->student;
        if (! $student || (int) $attempt->student_id !== (int) $student->id) {
            abort(403);
        }

        $this->attempt = $attempt->load('exam.courseClass.subject');
        $this->answers = $attempt->answers ?? [];
        $this->tabSwitchCount = (int) ($attempt->tab_switch_count ?? 0);

        $expiresAt = $this->attempt->expiresAt();
        $this->remainingSeconds = max(0, now()->diffInSeconds($expiresAt, false));

        if ($this->attempt->status === 'in_progress' && $this->attempt->isExpired()) {
            $this->attempt->update(['submitted_at' => $expiresAt]);
            $this->attempt = $grading->gradeAttempt($this->attempt);
        }
    }

    public function saveAnswer(int $questionId, mixed $value)
    {
        if (! $this->syncActiveAttempt()) {
            return redirect()->route('student.exams.index')
                ->with('info', 'Sesi ujian telah direset atau dikumpulkan oleh pengawas.');
        }

        if ($this->attempt->isExpired()) {
            return $this->submitExam(app(ExamGradingService::class));
        }

        $allowedIds = array_map('intval', $this->attempt->question_order ?? []);
        if (! in_array($questionId, $allowedIds, true)) {
            return;
        }

        $this->answers[$questionId] = $value;
        $this->attempt->update(['answers' => $this->answers]);
    }

    public function toggleComplexOption(int $questionId, string $optionKey)
    {
        if (! $this->syncActiveAttempt()) {
            return redirect()->route('student.exams.index')
                ->with('info', 'Sesi ujian telah direset atau dikumpulkan oleh pengawas.');
        }

        if ($this->attempt->isExpired()) {
            return $this->submitExam(app(ExamGradingService::class));
        }

        $current = (array) ($this->answers[$questionId] ?? []);
        if (in_array($optionKey, $current, true)) {
            $current = array_values(array_diff($current, [$optionKey]));
        } else {
            $current[] = $optionKey;
        }

        return $this->saveAnswer($questionId, $current);
    }

    public function recordTabSwitch(): void
    {
        if (! $this->syncActiveAttempt() || $this->attempt->isExpired()) {
            return;
        }

        $this->attempt->increment('tab_switch_count');
        $this->tabSwitchCount = (int) ($this->attempt->fresh()?->tab_switch_count ?? $this->tabSwitchCount);
    }

    public function submitExam(ExamGradingService $grading)
    {
        $student = auth()->user()?->student;
        if (! $student || (int) $this->attempt->student_id !== (int) $student->id) {
            abort(403);
        }

        if (! $this->syncActiveAttempt()) {
            return redirect()->route('student.exams.index')
                ->with('info', 'Sesi ujian telah direset atau dikumpulkan sebelumnya.');
        }

        $allowedIds = array_map('intval', $this->attempt->question_order ?? []);
        $sanitizedAnswers = [];
        foreach ($this->answers as $qId => $val) {
            if (in_array((int) $qId, $allowedIds, true)) {
                $sanitizedAnswers[(int) $qId] = $val;
            }
        }
        $this->answers = $sanitizedAnswers;

        $graded = DB::transaction(function () use ($grading, $sanitizedAnswers) {
            $locked = ExamAttempt::with('exam')->lockForUpdate()->find($this->attempt->id);
            if (! $locked || $locked->status !== 'in_progress') {
                return null;
            }

            $locked->update([
                'answers' => $sanitizedAnswers,
                'submitted_at' => $locked->isExpired() ? $locked->expiresAt() : now(),
            ]);

            return $grading->gradeAttempt($locked);
        });

        if (! $graded) {
            return redirect()->route('student.exams.index')
                ->with('info', 'Sesi ujian telah direset atau dikumpulkan sebelumnya.');
        }

        $this->attempt = $graded;

        return redirect()->route('student.exams.index')
            ->with('success', 'Ujian berhasil dikumpulkan. Skor Anda: '.($this->attempt->needs_manual_grading ? 'Menunggu koreksi esai' : $this->attempt->score));
    }

    protected function syncActiveAttempt(): bool
    {
        $student = auth()->user()?->student;
        if (! $student || $student->isAlumni()) {
            return false;
        }

        $fresh = ExamAttempt::with('exam')->find($this->attempt->id);
        if (
            ! $fresh
            || (int) $fresh->student_id !== (int) $student->id
            || $fresh->status !== 'in_progress'
            || ! $fresh->exam
            || ! $fresh->exam->is_published
        ) {
            return false;
        }

        $this->attempt = $fresh;

        return true;
    }

    public function getQuestionsProperty(): Collection
    {
        $order = $this->attempt->question_order ?? [];
        if (empty($order)) {
            return collect();
        }

        $bankMap = QuestionBank::whereIn('id', $order)->get()->keyBy('id');

        return collect($order)->map(fn ($id) => $bankMap->get($id))->filter()->values();
    }

    /**
     * Deterministically shuffle options per attempt+question when shuffle_options is enabled.
     *
     * @return array<string, string>
     */
    public function shuffledOptionsFor(QuestionBank $question): array
    {
        $options = is_array($question->options) ? $question->options : [];
        if (count($options) <= 1 || ! $this->attempt->exam->shuffle_options || $question->question_type === 'benar_salah') {
            return $options;
        }

        $keys = array_keys($options);
        $seed = crc32($this->attempt->id.':'.$this->attempt->student_id.':'.$question->id);
        usort($keys, function (string $a, string $b) use ($seed) {
            return crc32($seed.':'.$a) <=> crc32($seed.':'.$b);
        });

        $shuffled = [];
        foreach ($keys as $k) {
            $shuffled[$k] = $options[$k];
        }

        return $shuffled;
    }

    public function render()
    {
        return view('livewire.student.exam-runner', [
            'questions' => $this->questions,
        ]);
    }
}
