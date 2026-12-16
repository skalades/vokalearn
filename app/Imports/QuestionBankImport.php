<?php

namespace App\Imports;

use App\Models\LearningObjective;
use App\Models\QuestionBank;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionBankImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    /** @var array<int, string> */
    public array $errors = [];

    /**
     * @param  array<int, int>  $allowedSubjectIds
     */
    public function __construct(
        protected int $schoolId,
        protected int $teacherId,
        protected int $defaultSubjectId,
        protected int $defaultGradeLevel = 10,
        protected bool $needsReview = false,
        protected array $allowedSubjectIds = [],
    ) {}

    public function collection(Collection $rows): void
    {
        $subjectsByCode = Subject::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->get()
            ->keyBy(fn (Subject $s) => mb_strtolower(trim((string) $s->code)));

        $objectivesBySubjectAndCode = LearningObjective::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->get()
            ->groupBy('subject_id')
            ->map(fn (Collection $group) => $group->keyBy(fn (LearningObjective $lo) => mb_strtolower(trim((string) $lo->code))));

        $allowedMap = array_flip(array_map('intval', $this->allowedSubjectIds));
        $validRecords = [];

        $rowNum = 1;
        foreach ($rows as $row) {
            $rowNum++;
            $data = $this->normalizeRow($row);

            if ($this->isEmptyRow($data)) {
                continue;
            }

            $parsed = $this->parseRow($data, $rowNum, $subjectsByCode, $objectivesBySubjectAndCode, $allowedMap);
            if ($parsed === null) {
                $this->skipped++;

                continue;
            }

            $validRecords[] = $parsed;
        }

        if ($validRecords === []) {
            return;
        }

        DB::transaction(function () use ($validRecords) {
            foreach ($validRecords as $payload) {
                QuestionBank::create($payload);
                $this->imported++;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    private function normalizeRow(mixed $row): array
    {
        return collect($row)
            ->mapWithKeys(function ($value, $key) {
                $normalizedKey = preg_replace('/[\s\-]+/', '_', strtolower(trim((string) $key))) ?? '';

                return [$normalizedKey => trim((string) ($value ?? ''))];
            })
            ->all();
    }

    /**
     * @param  array<string, string>  $data
     */
    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $value) {
            if ($value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<int, int>  $allowedMap
     * @return ?array<string, mixed>
     */
    private function parseRow(
        array $data,
        int $rowNum,
        Collection $subjectsByCode,
        Collection $objectivesBySubjectAndCode,
        array $allowedMap,
    ): ?array {
        $questionType = $this->resolveQuestionType($this->firstNonEmpty($data, ['tipe_soal', 'question_type', 'tipe']));
        if ($questionType === null) {
            $rawType = $this->firstNonEmpty($data, ['tipe_soal', 'question_type', 'tipe']);
            $this->errors[] = "Baris {$rowNum}: Tipe soal '{$rawType}' tidak dikenali (gunakan: pg, pg_kompleks, benar_salah, isian_singkat, atau esai).";

            return null;
        }

        $questionText = $this->firstNonEmpty($data, ['pertanyaan', 'question_text', 'soal']);
        if ($questionText === '') {
            $this->errors[] = "Baris {$rowNum}: Kolom pertanyaan wajib diisi.";

            return null;
        }

        $subjectId = $this->resolveSubjectId($data, $rowNum, $subjectsByCode, $allowedMap);
        if ($subjectId === null) {
            return null;
        }

        $gradeLevel = $this->resolveGradeLevel($this->firstNonEmpty($data, ['tingkat', 'grade_level']));
        if ($gradeLevel === null) {
            $this->errors[] = "Baris {$rowNum}: Tingkat kelas harus bernilai 10, 11, 12, atau 13 (X–XIII).";

            return null;
        }

        $learningObjectiveId = $this->resolveLearningObjectiveId($data, $rowNum, $subjectId, $objectivesBySubjectAndCode);
        if ($learningObjectiveId === false) {
            return null;
        }

        $rawPoints = $this->firstNonEmpty($data, ['bobot_poin', 'poin', 'points']);
        $points = $rawPoints === '' ? 10.0 : (is_numeric($rawPoints) ? (float) $rawPoints : -1.0);
        if ($points < 1 || $points > 100) {
            $this->errors[] = "Baris {$rowNum}: Bobot poin '{$rawPoints}' harus angka antara 1 sampai 100.";

            return null;
        }

        $optionInputs = [
            'A' => $this->firstNonEmpty($data, ['opsi_a', 'option_a', 'a']),
            'B' => $this->firstNonEmpty($data, ['opsi_b', 'option_b', 'b']),
            'C' => $this->firstNonEmpty($data, ['opsi_c', 'option_c', 'c']),
            'D' => $this->firstNonEmpty($data, ['opsi_d', 'option_d', 'd']),
            'E' => $this->firstNonEmpty($data, ['opsi_e', 'option_e', 'e']),
        ];
        $rawAnswer = $this->firstNonEmpty($data, ['kunci_jawaban', 'correct_answer', 'kunci']);

        $validatedAnswer = $this->validateOptionsAndAnswer($questionType, $optionInputs, $rawAnswer, $rowNum);
        if ($validatedAnswer === false) {
            return null;
        }

        [$options, $correct] = QuestionBank::buildOptionsAndAnswer($questionType, $optionInputs, $validatedAnswer);

        return [
            'school_id' => $this->schoolId,
            'subject_id' => $subjectId,
            'learning_objective_id' => $learningObjectiveId,
            'teacher_id' => $this->teacherId,
            'grade_level' => $gradeLevel,
            'question_type' => $questionType,
            'question_text' => $questionText,
            'code_snippet' => ($snippet = $this->firstNonEmpty($data, ['code_snippet', 'kode_program'])) !== '' ? $snippet : null,
            'media_path' => null,
            'options' => $options,
            'correct_answer' => $correct,
            'points' => $points,
            'review_status' => $this->needsReview ? 'draft' : 'approved',
        ];
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<int, string>  $keys
     */
    private function firstNonEmpty(array $data, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                return $data[$key];
            }
        }

        return '';
    }

    private function resolveQuestionType(string $rawType): ?string
    {
        $normalized = preg_replace('/[\s\-\/]+/', '_', mb_strtolower(trim($rawType))) ?? '';

        return match ($normalized) {
            'pg', 'pilihan_ganda' => 'pg',
            'pg_kompleks', 'pilihan_ganda_kompleks' => 'pg_kompleks',
            'benar_salah', 'bs', 'true_false' => 'benar_salah',
            'isian_singkat', 'isian', 'short_answer' => 'isian_singkat',
            'esai', 'essay', 'uraian' => 'esai',
            default => null,
        };
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<int, int>  $allowedMap
     */
    private function resolveSubjectId(array $data, int $rowNum, Collection $subjectsByCode, array $allowedMap): ?int
    {
        $subjectCode = $this->firstNonEmpty($data, ['kode_mapel', 'subject_code']);
        if ($subjectCode === '') {
            $subjectId = $this->defaultSubjectId;
        } else {
            /** @var ?Subject $subject */
            $subject = $subjectsByCode->get(mb_strtolower($subjectCode));
            if (! $subject) {
                $this->errors[] = "Baris {$rowNum}: Kode mapel '{$subjectCode}' tidak ditemukan di sekolah ini.";

                return null;
            }
            $subjectId = (int) $subject->id;
        }

        if ($allowedMap !== [] && ! isset($allowedMap[$subjectId])) {
            $this->errors[] = "Baris {$rowNum}: Anda tidak mengampu mata pelajaran dengan kode '{$subjectCode}'.";

            return null;
        }

        return $subjectId;
    }

    private function resolveGradeLevel(string $rawGrade): ?int
    {
        if ($rawGrade === '') {
            return in_array($this->defaultGradeLevel, [10, 11, 12, 13], true) ? $this->defaultGradeLevel : 10;
        }

        $mapped = match (strtoupper(trim($rawGrade))) {
            'X', '10' => 10,
            'XI', '11' => 11,
            'XII', '12' => 12,
            'XIII', '13' => 13,
            default => null,
        };

        return $mapped;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function resolveLearningObjectiveId(
        array $data,
        int $rowNum,
        int $subjectId,
        Collection $objectivesBySubjectAndCode,
    ): int|null|false {
        $tpCode = $this->firstNonEmpty($data, ['kode_tp', 'tp', 'learning_objective_code']);
        if ($tpCode === '') {
            return null;
        }

        $subjectObjectives = $objectivesBySubjectAndCode->get($subjectId);
        /** @var ?LearningObjective $objective */
        $objective = $subjectObjectives?->get(mb_strtolower($tpCode));

        if (! $objective) {
            $this->errors[] = "Baris {$rowNum}: Kode CP/TP '{$tpCode}' tidak ditemukan pada mata pelajaran tersebut.";

            return false;
        }

        return (int) $objective->id;
    }

    /**
     * @param  array<string, string>  $optionInputs
     */
    private function validateOptionsAndAnswer(string $questionType, array $optionInputs, string $rawAnswer, int $rowNum): string|false
    {
        $nonEmptyOptions = array_filter($optionInputs, fn (string $v) => $v !== '');

        if ($questionType === 'pg') {
            if (count($nonEmptyOptions) < 2) {
                $this->errors[] = "Baris {$rowNum}: Soal PG minimal harus memiliki 2 opsi jawaban (A–E).";

                return false;
            }
            $letter = strtoupper($rawAnswer);
            if (! in_array($letter, ['A', 'B', 'C', 'D', 'E'], true) || ! isset($nonEmptyOptions[$letter])) {
                $this->errors[] = "Baris {$rowNum}: Kunci jawaban PG '{$rawAnswer}' tidak valid atau teks opsinya kosong.";

                return false;
            }

            return $letter;
        }

        if ($questionType === 'pg_kompleks') {
            if (count($nonEmptyOptions) < 2) {
                $this->errors[] = "Baris {$rowNum}: Soal PG Kompleks minimal harus memiliki 2 opsi jawaban (A–E).";

                return false;
            }
            $parts = preg_split('/[,;]+/', strtoupper($rawAnswer)) ?: [];
            $letters = array_values(array_unique(array_filter(array_map('trim', $parts))));
            if ($letters === []) {
                $this->errors[] = "Baris {$rowNum}: Kunci jawaban PG Kompleks wajib diisi (contoh: A,C).";

                return false;
            }
            foreach ($letters as $letter) {
                if (! in_array($letter, ['A', 'B', 'C', 'D', 'E'], true) || ! isset($nonEmptyOptions[$letter])) {
                    $this->errors[] = "Baris {$rowNum}: Kunci PG Kompleks memuat opsi '{$letter}' yang kosong/tidak valid.";

                    return false;
                }
            }

            return implode(',', $letters);
        }

        if ($questionType === 'benar_salah') {
            return match (mb_strtolower($rawAnswer)) {
                'benar', 'true', 'b', '1' => 'Benar',
                'salah', 'false', 's', '0' => 'Salah',
                default => $this->failRow($rowNum, "Kunci jawaban Benar/Salah '{$rawAnswer}' harus bernilai Benar atau Salah."),
            };
        }

        if ($questionType === 'isian_singkat') {
            if ($rawAnswer === '') {
                return $this->failRow($rowNum, 'Kunci jawaban untuk soal Isian Singkat wajib diisi.');
            }

            return $rawAnswer;
        }

        return '';
    }

    private function failRow(int $rowNum, string $message): false
    {
        $this->errors[] = "Baris {$rowNum}: {$message}";

        return false;
    }
}
