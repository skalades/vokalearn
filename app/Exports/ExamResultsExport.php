<?php

namespace App\Exports;

use App\Models\Exam;
use App\Services\ExamProctorService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExamResultsExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        protected Exam $exam,
        protected ExamProctorService $proctor,
    ) {}

    public function title(): string
    {
        return 'Rekap Nilai CBT';
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'NISN',
            'Nama Siswa',
            'Kelas',
            'Mapel',
            'Judul Ujian',
            'Tipe Ujian',
            'Status Pengerjaan',
            'Percobaan Ke',
            'Progres Dijawab',
            'Mulai',
            'Selesai',
            'Pindah Tab',
            'Perlu Koreksi Esai',
            'Nilai',
            'Status KKTP',
        ];
    }

    public function collection(): Collection
    {
        $this->exam->loadMissing(['courseClass.schoolClass', 'courseClass.subject']);
        $roster = $this->proctor->buildRoster($this->exam);
        $className = $this->exam->courseClass?->schoolClass?->name ?? '-';
        $subjectName = $this->exam->courseClass?->subject?->name ?? '-';
        $examType = $this->exam->typeLabel().($this->exam->is_makeup ? ' (Susulan)' : '');

        return $roster['rows']->values()->map(function (array $row, int $idx) use ($className, $subjectName, $examType) {
            $student = $row['student'];
            $attempt = $row['latest_attempt'];

            return [
                $idx + 1,
                $student->nis ?? '-',
                $student->nisn ?? '-',
                $student->user?->name ?? '-',
                $className,
                $subjectName,
                $this->exam->title,
                $examType,
                $row['status_label'],
                $row['attempts_count'],
                "{$row['answered_count']}/{$row['total_questions']}",
                $attempt?->started_at?->format('Y-m-d H:i:s') ?? '-',
                $attempt?->submitted_at?->format('Y-m-d H:i:s') ?? '-',
                $row['tab_switch_count'],
                $attempt?->needs_manual_grading ? 'Ya' : 'Tidak',
                $row['score'] !== null ? number_format((float) $row['score'], 2, '.', '') : '-',
                $row['kktp_status'],
            ];
        });
    }
}
