<?php

namespace App\Exports;

use App\Exports\Sheets\HomeroomGradeLegerSheet;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\HomeroomLegerService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class HomeroomCohortLegerExport implements WithMultipleSheets
{
    public function __construct(
        protected User $user,
        protected SchoolClass $selectedClass,
        protected HomeroomLegerService $service
    ) {}

    public function sheets(): array
    {
        $accessible = $this->service->resolveAccessibleClasses($this->user);
        $rekapBundle = $this->service->buildWorkbookData(
            user: $this->user,
            selectedClass: $this->selectedClass,
            accessibleClasses: $accessible,
            requestedSheet: 'rekap'
        );

        $sheets = [];

        foreach ($rekapBundle['sheetTabs'] as $tab) {
            if ($tab['key'] === 'rekap') {
                continue;
            }

            $semTabs = $tab['semester_tabs'] ?? [];
            foreach ($semTabs as $semTab) {
                $semBundle = $this->service->buildWorkbookData(
                    user: $this->user,
                    selectedClass: $this->selectedClass,
                    accessibleClasses: $accessible,
                    requestedSheet: (string) $tab['grade_level'],
                    requestedYearId: (int) $semTab['academic_year_id']
                );

                if (empty($semBundle['columns'])) {
                    continue;
                }

                $headings = ['NO', 'NIS', 'NISN', 'NAMA PESERTA DIDIK', 'TINGKAT', 'SEMESTER', 'TAHUN AJARAN'];
                foreach ($semBundle['columns'] as $col) {
                    $label = "{$col['short_label']} ({$col['name']})";
                    $headings[] = "{$label} - NA";
                    $headings[] = "{$label} - Capaian Kompetensi";
                    $headings[] = "{$label} - Perlu Bimbingan";
                }
                $headings = array_merge($headings, [
                    'JUMLAH NILAI',
                    'RATA-RATA',
                    'PERINGKAT',
                    'DI BAWAH KKTP',
                    'NILAI KOSONG',
                    'SAKIT',
                    'IZIN',
                    'TANPA KETERANGAN',
                    'KEPUTUSAN RAPOR',
                ]);

                $dataRows = [];
                foreach ($semBundle['rows'] as $row) {
                    $line = [
                        $row['row_number'],
                        $row['nis'],
                        $row['nisn'],
                        $row['name'],
                        $tab['label'],
                        ucfirst((string) $semTab['semester']),
                        $semTab['year_name'],
                    ];

                    $emptyCount = 0;
                    foreach ($semBundle['columns'] as $col) {
                        $cell = $row['cells'][$col['course_class_id']] ?? null;
                        if ($cell && $cell['score'] !== null) {
                            $line[] = $cell['score'];
                        } else {
                            $line[] = null;
                            $emptyCount++;
                        }
                        $strength = $cell ? trim((string) ($cell['strength'] ?? '')) : '';
                        $guidance = $cell ? trim((string) ($cell['guidance'] ?? '')) : '';
                        $line[] = $strength !== '' ? $strength : null;
                        $line[] = $guidance !== '' ? $guidance : null;
                    }

                    $line[] = $row['sum'];
                    $line[] = $row['avg'];
                    $line[] = $row['rank'];
                    $line[] = $row['below_kktp_count'];
                    $line[] = $emptyCount;
                    $line[] = $row['sick_days'];
                    $line[] = $row['permission_days'];
                    $line[] = $row['absent_days'];
                    $line[] = strtoupper(str_replace('_', ' ', (string) $row['promotion_decision']));

                    $dataRows[] = $line;
                }

                $semShort = $semTab['semester'] === 'genap' ? 'GNP' : 'GJL';
                $title = "{$tab['label']} SMT {$semTab['semester_number']} {$semShort}";
                $sheets[] = new HomeroomGradeLegerSheet($title, $headings, $dataRows);
            }
        }

        // Append longitudinal Rekap Lintas Tingkat sheet
        $rekap = $rekapBundle['rekapData'];
        if ($rekap) {
            $rekapHeadings = ['NO', 'NIS', 'NISN', 'NAMA PESERTA DIDIK'];
            foreach ($rekap['period_columns'] as $pCol) {
                $rekapHeadings[] = "{$pCol['grade_label']} {$pCol['short_label']}";
            }
            $rekapHeadings[] = 'RATA-RATA KUMULATIF';
            $rekapHeadings[] = 'SELISIH TREN';
            $rekapHeadings[] = 'PERINGKAT KUMULATIF';

            $rekapRows = [];
            foreach ($rekap['rows'] as $r) {
                $line = [$r['row_number'], $r['nis'], $r['nisn'], $r['name']];
                foreach ($rekap['period_columns'] as $pCol) {
                    $line[] = $r['semesters'][$pCol['key']]['avg'] ?? null;
                }
                $line[] = $r['overall_avg'];
                $line[] = $r['delta'];
                $line[] = $r['rank'];
                $rekapRows[] = $line;
            }

            $sheets[] = new HomeroomGradeLegerSheet('REKAP LINTAS TINGKAT', $rekapHeadings, $rekapRows);
        }

        if (empty($sheets)) {
            $sheets[] = new HomeroomGradeLegerSheet(
                'BUKU LEGER '.$this->selectedClass->name,
                ['NO', 'NIS', 'NISN', 'NAMA PESERTA DIDIK'],
                []
            );
        }

        return $sheets;
    }
}
