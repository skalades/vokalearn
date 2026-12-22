<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HomeroomGradeLegerSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array<int, string>  $headingsRow
     * @param  array<int, array<int, mixed>>  $dataRows
     */
    public function __construct(
        protected string $sheetTitle,
        protected array $headingsRow,
        protected array $dataRows
    ) {}

    public function title(): string
    {
        $clean = str_replace(['/', '\\', '*', '?', ':', '[', ']'], '-', $this->sheetTitle);

        return mb_substr($clean, 0, 31);
    }

    public function headings(): array
    {
        return $this->headingsRow;
    }

    public function array(): array
    {
        return $this->dataRows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
