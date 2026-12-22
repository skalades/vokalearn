<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\RemedialRecord;
use Illuminate\Support\Facades\DB;

class ExamGradingService
{
    public function gradeAttempt(ExamAttempt $attempt): ExamAttempt
    {
        return DB::transaction(function () use ($attempt) {
            [$percentage, $hasEssay] = $this->computeAttemptScore($attempt, []);

            $attempt->update([
                'score' => $percentage,
                'needs_manual_grading' => $hasEssay,
                'status' => $hasEssay ? 'submitted' : 'graded',
                'submitted_at' => $attempt->submitted_at ?? now(),
            ]);

            if (! $hasEssay) {
                $this->evaluateRemedial($attempt->exam, $attempt->student_id, $percentage);
            }

            return $attempt->fresh();
        });
    }

    public function gradeEssayScores(ExamAttempt $attempt, array $essayScores): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $essayScores) {
            [$percentage] = $this->computeAttemptScore($attempt, $essayScores, includeEssayScores: true);

            $attempt->update([
                'score' => $percentage,
                'needs_manual_grading' => false,
                'status' => 'graded',
            ]);

            $this->evaluateRemedial($attempt->exam, $attempt->student_id, $percentage);

            return $attempt->fresh();
        });
    }

    /**
     * @param  array<int|string, mixed>  $essayScores
     * @return array{0: float, 1: bool}
     */
    protected function computeAttemptScore(ExamAttempt $attempt, array $essayScores, bool $includeEssayScores = false): array
    {
        $exam = $attempt->exam()->with(['examQuestions.questionBank', 'courseClass.subject'])->firstOrFail();
        $answers = $attempt->answers ?? [];

        $totalPoints = 0.0;
        $earnedPoints = 0.0;
        $hasEssay = false;

        foreach ($exam->examQuestions as $eq) {
            $q = $eq->questionBank;
            if (! $q) {
                continue;
            }
            $points = (float) ($eq->points_override ?? $q->points ?? 1);
            $totalPoints += $points;

            if ($q->question_type === 'esai') {
                $hasEssay = true;
                if ($includeEssayScores) {
                    $awarded = isset($essayScores[$q->id]) ? (float) $essayScores[$q->id] : 0.0;
                    $earnedPoints += max(0.0, min($points, $awarded));
                }

                continue;
            }

            $given = $answers[$q->id] ?? null;
            if ($this->isCorrect($q->question_type, $q->correct_answer, $given)) {
                $earnedPoints += $points;
            }
        }

        $percentage = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.0;

        return [$percentage, $hasEssay];
    }

    public function evaluateRemedial(Exam $exam, int $studentId, float $score): void
    {
        $courseClass = $exam->courseClass()->with('subject')->first();
        if (! $courseClass || ! $courseClass->subject) {
            return;
        }

        $kktp = (float) $courseClass->subject->kktp;

        if ($exam->exam_type === 'remedial') {
            $records = RemedialRecord::where('course_class_id', $exam->course_class_id)
                ->where('student_id', $studentId)
                ->where(fn ($q) => $q->where('remedial_exam_id', $exam->id)->orWhereNull('remedial_exam_id'))
                ->whereIn('status', ['perlu_remedial', 'sedang_remedial'])
                ->get();

            foreach ($records as $existing) {
                $existing->update([
                    'remedial_exam_id' => $existing->remedial_exam_id ?? $exam->id,
                    'remedial_score' => $score,
                    'status' => $score >= $kktp ? 'tuntas' : 'perlu_remedial',
                ]);
            }

            return;
        }

        if ($score < $kktp) {
            RemedialRecord::updateOrCreate(
                [
                    'school_id' => $exam->school_id,
                    'course_class_id' => $exam->course_class_id,
                    'student_id' => $studentId,
                    'source_type' => 'exam',
                    'source_id' => $exam->id,
                ],
                [
                    'learning_objective_id' => $exam->module?->learning_objective_id,
                    'initial_score' => $score,
                    'kktp' => $kktp,
                    'status' => 'perlu_remedial',
                ]
            );
        } else {
            RemedialRecord::where('school_id', $exam->school_id)
                ->where('course_class_id', $exam->course_class_id)
                ->where('student_id', $studentId)
                ->where('source_type', 'exam')
                ->where('source_id', $exam->id)
                ->update(['status' => 'tuntas', 'remedial_score' => $score]);
        }
    }

    protected function isCorrect(string $type, mixed $expected, mixed $given): bool
    {
        if ($given === null || $given === '' || $expected === null) {
            return false;
        }

        $expectedVal = is_array($expected) && array_key_exists('value', $expected) ? $expected['value'] : $expected;

        return match ($type) {
            'pg', 'benar_salah' => mb_strtolower(trim((string) $expectedVal)) === mb_strtolower(trim((string) $given)),
            'isian_singkat' => mb_strtolower(trim((string) $expectedVal)) === mb_strtolower(trim((string) $given)),
            'pg_kompleks' => $this->arraysMatch((array) $expectedVal, (array) $given),
            default => false,
        };
    }

    protected function arraysMatch(array $a, array $b): bool
    {
        $normA = array_values(array_unique(array_map(fn ($v) => mb_strtolower(trim((string) $v)), $a)));
        $normB = array_values(array_unique(array_map(fn ($v) => mb_strtolower(trim((string) $v)), $b)));
        sort($normA);
        sort($normB);

        return $normA === $normB && count($normA) > 0;
    }
}
