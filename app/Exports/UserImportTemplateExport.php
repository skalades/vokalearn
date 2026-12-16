<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class UserImportTemplateExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected string $type = 'students') {}

    public function title(): string
    {
        return $this->type === 'teachers' ? 'Template Guru' : 'Template Siswa';
    }

    public function headings(): array
    {
        return $this->type === 'teachers'
            ? ['nama', 'email', 'nip', 'nuptk', 'role', 'no_hp', 'bidang']
            : ['nama', 'email', 'nis', 'nisn', 'kelas', 'no_hp_ortu', 'email_ortu', 'nama_ortu'];
    }

    public function array(): array
    {
        return $this->type === 'teachers'
            ? [['Herdi Pebryana Putra, S.T.', 'herdi.guru@smkn2garut.sch.id', '199102182019031004', '1234567890', 'guru-mapel', '6281234567890', 'Geologi Pertambangan']]
            : [['Siti Siswa', 'siti@siswa.vokalearn.id', '26271001', '0091234567', 'X GP 1', '6281398765432', 'ortu.siti@vokalearn.id', 'Bapak Siti']];
    }
}
