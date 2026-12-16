<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class QuestionBankTemplateExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        protected int $defaultGradeLevel = 10,
    ) {}

    public function title(): string
    {
        return 'Template Bank Soal';
    }

    public function headings(): array
    {
        return [
            'tipe_soal',
            'pertanyaan',
            'opsi_a',
            'opsi_b',
            'opsi_c',
            'opsi_d',
            'opsi_e',
            'kunci_jawaban',
            'bobot_poin',
            'tingkat',
            'kode_tp',
            'kode_mapel',
            'code_snippet',
        ];
    }

    public function array(): array
    {
        $grade = in_array($this->defaultGradeLevel, [10, 11, 12, 13], true) ? $this->defaultGradeLevel : 10;

        return [
            [
                'pg',
                'Alat keselamatan kerja wajib yang melindungi kepala saat praktik di bengkel atau lapangan adalah?',
                'Helm Safety',
                'Sarung Tangan Kain',
                'Kacamata Hitam',
                'Masker Debu',
                'Sepatu Olahraga',
                'A',
                10,
                $grade,
                '',
                '',
                '',
            ],
            [
                'pg_kompleks',
                'Pilih dua komponen dasar pada topologi jaringan lokal (LAN):',
                'Switch',
                'Kabel UTP',
                'Mesin Bubut',
                'Kompas Geologi',
                'Jangka Sorong',
                'A,B',
                15,
                $grade,
                '',
                '',
                '',
            ],
            [
                'benar_salah',
                'Pemeriksaan K3 harus dilakukan sebelum mengoperasikan mesin praktik.',
                '',
                '',
                '',
                '',
                '',
                'Benar',
                10,
                $grade,
                '',
                '',
                '',
            ],
            [
                'isian_singkat',
                'Sebutkan singkatan dari Kesehatan dan Keselamatan Kerja.',
                '',
                '',
                '',
                '',
                '',
                'K3',
                10,
                $grade,
                '',
                '',
                '',
            ],
            [
                'esai',
                'Jelaskan langkah-langkah kalibrasi alat ukur sebelum pengambilan data praktik!',
                '',
                '',
                '',
                '',
                '',
                '',
                25,
                $grade,
                '',
                '',
                '',
            ],
        ];
    }
}
