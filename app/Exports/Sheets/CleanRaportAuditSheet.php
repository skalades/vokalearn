<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CleanRaportAuditSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(protected array $notes) {}

    public function title(): string
    {
        return 'LOG PEMBERSIHAN DATA';
    }

    public function headings(): array
    {
        return ['NO', 'CATATAN PEMBERSIHAN & NORMALISASI DATA RAPOR'];
    }

    public function array(): array
    {
        $rows = [];
        foreach (array_values($this->notes) as $i => $note) {
            $rows[] = [$i + 1, $note];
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
