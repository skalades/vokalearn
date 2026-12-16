<?php

namespace App\Exports;

use App\Models\Major;
use App\Models\School;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PrincipalExecutiveExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(protected School $school) {}

    public function title(): string
    {
        return 'Ringkasan Jurusan';
    }

    public function headings(): array
    {
        return ['NPSN', 'Sekolah', 'Kode Jurusan', 'Nama Jurusan', 'Durasi Program (Tahun)', 'Jumlah Rombel', 'Siswa Aktif', 'Rata-rata Nilai'];
    }

    public function collection(): Collection
    {
        $majors = Major::withCount(['classes', 'students' => fn ($q) => $q->where('status', 'aktif')])->get();

        return $majors->map(function (Major $major) {
            $studentIds = Student::where('major_id', $major->id)->pluck('id');
            $avg = round((float) (SubjectFinalGrade::whereIn('student_id', $studentIds)->avg('numeric_score') ?? 0), 2);

            return [
                $this->school->npsn,
                $this->school->name,
                $major->code,
                $major->name,
                $major->program_duration_years,
                $major->classes_count,
                $major->students_count,
                $avg,
            ];
        });
    }
}
