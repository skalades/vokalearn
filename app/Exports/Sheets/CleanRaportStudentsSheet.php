<?php

namespace App\Exports\Sheets;

use App\Models\School;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CleanRaportStudentsSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected School $school,
        protected ?int $classId = null,
        protected ?int $majorId = null,
        protected bool $onlyImportedCohort = false
    ) {}

    public function title(): string
    {
        return 'DATA SISWA';
    }

    public function headings(): array
    {
        return [
            'NO',
            'NAMA',
            'NIS',
            'NISN',
            'TEMPAT LAHIR',
            'TANGGAL LAHIR',
            'JK (L/P)',
            'AGAMA',
            'STATUS DLM KELUARGA',
            'ANAK KE',
            'ALAMAT PESERTA DIDIK',
            'TELP SISWA',
            'SEKOLAH ASAL',
            'DITERIMA DI KELAS',
            'TANGGAL DITERIMA',
            'KELAS SAAT INI',
            'STATUS AKTIF',
            'NAMA AYAH',
            'NAMA IBU',
            'ALAMAT ORANG TUA',
            'TELP / WA ORTU',
            'PEKERJAAN AYAH',
            'PEKERJAAN IBU',
            'NAMA WALI',
            'ALAMAT WALI',
            'TELP WALI',
            'PEKERJAAN WALI',
            'NO REGISTER LCK',
        ];
    }

    public function array(): array
    {
        $domain = ($this->school->npsn === '20209203' || $this->school->slug === 'smkn-2-garut')
            ? 'smkn2garut.vokalearn.id'
            : ((preg_replace('/[^a-z0-9-]+/', '', strtolower((string) ($this->school->slug ?: $this->school->npsn ?: 'sekolah'))) ?: 'sekolah').'.vokalearn.id');

        $students = Student::withoutGlobalScopes()
            ->with(['user', 'currentClass'])
            ->where('school_id', $this->school->id)
            ->when($this->majorId, fn ($q) => $q->where('major_id', $this->majorId))
            ->when($this->onlyImportedCohort, function ($q) use ($domain) {
                $q->where(function ($sub) use ($domain) {
                    $sub->whereNotNull('lck_register_number')
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%@siswa.{$domain}"));
                });
            })
            ->when($this->classId, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('current_class_id', $this->classId)
                        ->orWhereHas('enrollments', fn ($e) => $e->where('class_id', $this->classId));
                });
            })
            ->orderBy('nis')
            ->get();

        $rows = [];
        foreach ($students as $i => $st) {
            $rows[] = [
                $i + 1,
                $st->user?->name,
                $st->nis,
                $st->nisn,
                $st->birth_place ?? '-',
                $st->birth_date?->format('Y-m-d') ?? '-',
                $st->gender ?? '-',
                $st->religion ?? '-',
                $st->family_status ?? '-',
                $st->child_order ?? '-',
                $st->address ?? '-',
                $st->phone ?? '-',
                $st->origin_school ?? '-',
                $st->accepted_class_name ?? '-',
                $st->accepted_date?->format('Y-m-d') ?? '-',
                $st->currentClass?->name ?? '-',
                strtoupper((string) $st->status),
                $st->father_name ?? '-',
                $st->mother_name ?? '-',
                $st->parent_address ?? '-',
                $st->parent_phone_wa ?? '-',
                $st->father_occupation ?? '-',
                $st->mother_occupation ?? '-',
                $st->guardian_name ?? '-',
                $st->guardian_address ?? '-',
                $st->guardian_phone ?? '-',
                $st->guardian_occupation ?? '-',
                $st->lck_register_number ?? '-',
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
