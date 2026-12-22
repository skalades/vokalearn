<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class SubjectGradeSheetTemplateExport implements FromArray, WithColumnFormatting, WithEvents, WithTitle
{
    /**
     * @param  Collection<int, array{nis: string, nisn: string, name: string, gender: string, score?: mixed, strength?: ?string, guidance?: ?string}>  $students
     */
    public function __construct(
        protected string $className,
        protected string $academicYearName,
        protected string $semester,
        protected Collection $students,
        protected string $schoolName = 'SMK',
        protected string $issuedPlace = 'Garut',
        protected ?string $subjectName = null,
        protected ?string $teacherName = null,
        protected ?string $teacherNip = null,
        protected ?string $sheetTitleOverride = null,
    ) {}

    public function title(): string
    {
        $raw = $this->sheetTitleOverride !== null && trim($this->sheetTitleOverride) !== ''
            ? $this->sheetTitleOverride
            : $this->className;
        $clean = preg_replace('/[:\\\\\/?*\[\]]+/', ' ', trim($raw)) ?: 'Template Mapel';

        return mb_substr($clean, 0, 31);
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'F' => '0.##',
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $rows = [];
        for ($i = 1; $i <= 14; $i++) {
            $rows[$i] = array_fill(0, 8, '');
        }

        $semesterLabel = strtoupper($this->semester === 'ganjil' ? 'GANJIL' : 'GENAP');
        $yearParts = explode('/', $this->academicYearName);
        $endYear = isset($yearParts[1]) && is_numeric($yearParts[1]) ? (int) $yearParts[1] : (int) date('Y');
        $startYear = isset($yearParts[0]) && is_numeric($yearParts[0]) ? (int) $yearParts[0] : ($endYear - 1);
        $dateLabel = $this->semester === 'ganjil'
            ? "{$this->issuedPlace}, 19 Desember {$startYear}"
            : "{$this->issuedPlace}, 19 Juni {$endYear}";

        $rows[1][0] = strtoupper($this->schoolName);
        $rows[8][0] = 'DAFTAR NILAI CAPAIAN HASIL BELAJAR';
        $rows[9][0] = "TAHUN PELAJARAN {$this->academicYearName} SEMESTER {$semesterLabel}";
        $rows[11][0] = $this->subjectName !== null && trim($this->subjectName) !== ''
            ? 'Mata Pelajaran : '.trim($this->subjectName)
            : 'Mata Pelajaran : ........................................';
        $rows[11][7] = "Kelas : {$this->className}";

        $rows[13] = [
            'NO',
            'NIS',
            'NISN',
            'NAMA SISWA',
            'L/P',
            'NILAI AKHIR',
            'CAPAIAN KOMPETENSI (KEKUATAN)',
            'CAPAIAN KOMPETENSI (PERLU BIMBINGAN)',
        ];

        $rows[14] = [
            '(otomatis)',
            '(6-12 digit)',
            '(teks 10 digit)',
            '(nama lengkap)',
            '(L/P)',
            '(angka 0-100)',
            '(opsional)',
            '(opsional)',
        ];

        $studentRows = $this->students->isNotEmpty()
            ? $this->students->values()
            : collect([
                ['nis' => '25261001', 'nisn' => '0091234567', 'name' => 'Contoh Siswa Pertama', 'gender' => 'L'],
                ['nis' => '25261002', 'nisn' => '0091234568', 'name' => 'Contoh Siswa Kedua', 'gender' => 'P'],
            ]);

        $rowIndex = 15;
        foreach ($studentRows as $idx => $st) {
            $rows[$rowIndex] = [
                $idx + 1,
                (string) $st['nis'],
                (string) $st['nisn'],
                (string) $st['name'],
                (string) ($st['gender'] ?? ''),
                $st['score'] ?? '',
                (string) ($st['strength'] ?? ''),
                (string) ($st['guidance'] ?? ''),
            ];
            $rowIndex++;
        }

        // Pad up to row 45 so footer signature starts where SubjectGradeSheetImportService scans (>= 45)
        $footerStart = max(45, $rowIndex + 2);
        for ($i = $rowIndex; $i < $footerStart; $i++) {
            $rows[$i] = array_fill(0, 8, '');
        }

        $teacherLabel = $this->teacherName !== null && trim($this->teacherName) !== ''
            ? trim($this->teacherName)
            : '........................................';
        $nipLabel = $this->teacherNip !== null && trim($this->teacherNip) !== ''
            ? 'NIP. '.trim($this->teacherNip)
            : 'NIP. .................................';

        $rows[$footerStart] = ['', '', '', '', '', '', $dateLabel, ''];
        $rows[$footerStart + 1] = ['', '', '', '', '', '', 'Guru Mata Pelajaran,', ''];
        $rows[$footerStart + 2] = array_fill(0, 8, '');
        $rows[$footerStart + 3] = array_fill(0, 8, '');
        $rows[$footerStart + 4] = ['', '', '', '', '', '', $teacherLabel, ''];
        $rows[$footerStart + 5] = ['', '', '', '', '', '', $nipLabel, ''];

        ksort($rows);

        return array_values($rows);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells('A1:H1');
                $sheet->mergeCells('A8:H8');
                $sheet->mergeCells('A9:H9');
                $sheet->mergeCells('A11:F11');

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0B2D5C']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('A8')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0B2D5C']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('A9')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '334155']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle('A11:H11')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                ]);

                $sheet->getStyle('A13:H13')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '0B2D5C'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0B2D5C']],
                    ],
                ]);

                $sheet->getStyle('A14:H14')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '475569']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF3C7'],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                ]);

                $studentCount = max(2, $this->students->count());
                $lastDataRow = 14 + $studentCount;

                $sheet->getStyle("A15:H{$lastDataRow}")->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);

                $sheet->getStyle("A15:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E15:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $widths = [
                    'A' => 6,
                    'B' => 14,
                    'C' => 15,
                    'D' => 30,
                    'E' => 7,
                    'F' => 13,
                    'G' => 36,
                    'H' => 36,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                $sheet->getRowDimension(13)->setRowHeight(28);
                $sheet->freezePane('A15');

                // Set explicit string data types for NIS/NISN so Excel never drops leading zeros
                for ($r = 15; $r <= $lastDataRow; $r++) {
                    $sheet->setCellValueExplicit(
                        "B{$r}",
                        (string) $sheet->getCell("B{$r}")->getValue(),
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                    );
                    $sheet->setCellValueExplicit(
                        "C{$r}",
                        (string) $sheet->getCell("C{$r}")->getValue(),
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                    );
                }
            },
        ];
    }
}
