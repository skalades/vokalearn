<?php

namespace App\Exports;

use App\Models\AcademicYear;
use App\Models\SubjectFinalGrade;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class EraporExport implements FromQuery, WithChunkReading, WithHeadings, WithMapping, WithTitle
{
    public function __construct(protected ?AcademicYear $activeYear = null) {}

    public function title(): string
    {
        return 'eRapor SMK';
    }

    public function headings(): array
    {
        return ['NISN', 'NIS', 'Nama Siswa', 'Rombel', 'Kode Mapel', 'Mata Pelajaran', 'Nilai Akhir', 'Deskripsi Capaian Kompetensi'];
    }

    public function chunkSize(): int
    {
        return 250;
    }

    public function query(): Builder
    {
        return SubjectFinalGrade::query()
            ->with(['student.user', 'student.currentClass', 'courseClass.subject'])
            ->where('status', 'locked')
            ->when($this->activeYear, fn ($q) => $q->where('academic_year_id', $this->activeYear->id))
            ->orderBy('id');
    }

    /**
     * @param  SubjectFinalGrade  $row
     */
    public function map($row): array
    {
        return [
            $row->student?->nisn,
            $row->student?->nis,
            $row->student?->user?->name,
            $row->student?->currentClass?->name,
            $row->courseClass?->subject?->code,
            $row->courseClass?->subject?->name,
            $row->numeric_score,
            $row->competency_description,
        ];
    }
}
