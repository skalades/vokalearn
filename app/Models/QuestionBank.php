<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionBank extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'subject_id',
        'learning_objective_id',
        'teacher_id',
        'grade_level',
        'question_type',
        'question_text',
        'code_snippet',
        'media_path',
        'options',
        'correct_answer',
        'points',
        'review_status',
        'review_notes',
    ];

    protected $hidden = [
        'correct_answer',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'options' => 'array',
            'correct_answer' => 'array',
            'points' => 'float',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function learningObjective(): BelongsTo
    {
        return $this->belongsTo(LearningObjective::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Build normalized JSON options and correct_answer payloads for any question type.
     *
     * @param  array<string, mixed>  $optionInputs  Keys 'A'..'E' or 'option_a'..'option_e'
     * @return array{0: ?array<string, string>, 1: ?array<string, mixed>}
     */
    public static function buildOptionsAndAnswer(string $questionType, array $optionInputs = [], ?string $rawCorrectAnswer = null): array
    {
        $options = null;
        $correct = null;

        if (in_array($questionType, ['pg', 'pg_kompleks'], true)) {
            $mapped = [];
            foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d', 'E' => 'option_e'] as $letter => $altKey) {
                $val = $optionInputs[$letter] ?? $optionInputs[$altKey] ?? null;
                if ($val !== null && trim((string) $val) !== '') {
                    $mapped[$letter] = trim((string) $val);
                }
            }
            $options = $mapped;
        }

        $answer = trim((string) ($rawCorrectAnswer ?? ''));

        if ($questionType === 'pg') {
            $correct = ['value' => strtoupper($answer)];
        } elseif ($questionType === 'pg_kompleks') {
            $parts = preg_split('/[,;]+/', strtoupper($answer)) ?: [];
            $vals = array_values(array_unique(array_filter(array_map('trim', $parts))));
            $correct = ['value' => $vals];
        } elseif ($questionType === 'benar_salah') {
            $options = ['Benar' => 'Benar', 'Salah' => 'Salah'];
            $normalized = mb_strtolower($answer) === 'salah' ? 'Salah' : 'Benar';
            $correct = ['value' => $answer !== '' ? $normalized : 'Benar'];
        } elseif ($questionType === 'isian_singkat') {
            $correct = ['value' => $answer];
        }

        return [$options, $correct];
    }
}
