<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ExtracurricularGradeSheetTemplateExport implements FromArray, WithEvents, WithTitle
{
    /**
     * @param  Collection<int, array{name: string, class_name: string}>  $students
     */
    public function __construct(
        protected string $className,
        protected string $academicYearName,
        protected Collection $students,
    ) {}

    public function title(): string
    {
        return 'Nilai Ekskul';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $rows = [
            ['', 'Nilai Kegiatan Ekstrakurikuler Pramuka', '', '', '', ''],
            ['', "Tahun Pelajaran {$this->academicYearName} (Ganti 'Pramuka' dengan nama ekskul sebenarnya)", '', '', '', ''],
            ['', 'Petunjuk: Isi kolom PREDIKAT dengan A/B/C/D. Kolom KELAS mendukung sel yang digabung (merged cells).', '', '', '', ''],
            ['', 'NO', 'NAMA', 'PREDIKAT', 'KETERANGAN', 'KELAS'],
        ];

        $studentRows = $this->students->isNotEmpty()
            ? $this->students->values()
            : collect([
                ['name' => 'Contoh Siswa Pertama', 'class_name' => $this->className],
                ['name' => 'Contoh Siswa Kedua', 'class_name' => $this->className],
            ]);

        foreach ($studentRows as $idx => $st) {
            $rows[] = [
                '',
                $idx + 1,
                (string) $st['name'],
                '',
                '',
                (string) ($st['class_name'] ?: $this->className),
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells('B1:F1');
                $sheet->mergeCells('B2:F2');
                $sheet->mergeCells('B3:F3');

                $sheet->getStyle('B1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0B2D5C']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('B2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '475569']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('B3')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '92400E']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF3C7'],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('B4:F4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '0B2D5C'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0B2D5C']],
                    ],
                ]);

                $studentCount = max(2, $this->students->count());
                $lastDataRow = 4 + $studentCount;

                $sheet->getStyle("B5:F{$lastDataRow}")->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);

                $sheet->getStyle("B5:B{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D5:D{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F5:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $widths = [
                    'A' => 3,
                    'B' => 7,
                    'C' => 32,
                    'D' => 12,
                    'E' => 42,
                    'F' => 15,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                $sheet->getRowDimension(4)->setRowHeight(24);
                $sheet->freezePane('B5');
            },
        ];
    }
}
