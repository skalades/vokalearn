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

class SubjectGradeSubmissionSummaryExport implements FromArray, WithEvents, WithTitle
{
    /**
     * @param  Collection<int, array{subject: string, teacher: string, total_students: int, locked_count: int, average: float|null, status: string}>  $summaryRows
     */
    public function __construct(
        protected string $className,
        protected string $academicYearName,
        protected string $semester,
        protected Collection $summaryRows,
        protected string $schoolName = 'SMK',
    ) {}

    public function title(): string
    {
        return 'Status Setoran';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $semesterLabel = strtoupper($this->semester === 'ganjil' ? 'GANJIL' : 'GENAP');

        $rows = [
            [strtoupper($this->schoolName), '', '', '', '', '', ''],
            ['REKAP STATUS SETORAN NILAI GURU MAPEL', '', '', '', '', '', ''],
            ["Kelas {$this->className} — Tahun Pelajaran {$this->academicYearName} Semester {$semesterLabel}", '', '', '', '', '', ''],
            ['', '', '', '', '', '', ''],
            ['NO', 'MATA PELAJARAN', 'GURU PENGAMPU', 'SISWA AKTIF', 'NILAI TERKUNCI', 'RATA-RATA', 'STATUS'],
        ];

        foreach ($this->summaryRows->values() as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['subject'],
                $item['teacher'],
                $item['total_students'],
                $item['locked_count'],
                $item['average'] !== null ? round($item['average'], 2) : '-',
                $item['status'],
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells('A1:G1');
                $sheet->mergeCells('A2:G2');
                $sheet->mergeCells('A3:G3');

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0B2D5C']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0B2D5C']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['rgb' => '475569']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('A5:G5')->applyFromArray([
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

                $lastDataRow = 5 + max(1, $this->summaryRows->count());
                $sheet->getStyle("A6:G{$lastDataRow}")->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);

                $sheet->getStyle("A6:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D6:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $widths = [
                    'A' => 6,
                    'B' => 38,
                    'C' => 28,
                    'D' => 13,
                    'E' => 15,
                    'F' => 12,
                    'G' => 18,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                $sheet->getRowDimension(5)->setRowHeight(26);
                $sheet->freezePane('A6');
            },
        ];
    }
}
