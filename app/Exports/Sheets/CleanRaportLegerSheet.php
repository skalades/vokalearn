<?php

namespace App\Exports\Sheets;

use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CleanRaportLegerSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /** @var array<int, Subject> */
    protected array $subjects = [];

    public function __construct(
        protected School $school,
        protected AcademicYear $year,
        protected SchoolClass $schoolClass,
        protected int $semIndex
    ) {
        $grades = SubjectFinalGrade::withoutGlobalScopes()
            ->with('courseClass.subject')
            ->where('school_id', $this->school->id)
            ->where('academic_year_id', $this->year->id)
            ->whereHas('courseClass', fn ($q) => $q->where('class_id', $this->schoolClass->id))
            ->get();

        $this->subjects = $grades->pluck('courseClass.subject')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($s) => ($s->category === 'umum' ? '0-' : '1-').$s->id)
            ->values()
            ->all();
    }

    public function title(): string
    {
        $semLabel = $this->year->semester === 'ganjil' ? 'GJL' : 'GNP';
        $raw = "LEGER {$this->schoolClass->name} {$this->year->name} {$semLabel}";

        return mb_substr(str_replace(['/', '\\', '*', '?', ':', '[', ']'], '-', $raw), 0, 31);
    }

    public function headings(): array
    {
        $cols = ['NO', 'NIS', 'NISN', 'NAMA PESERTA DIDIK', 'KELAS', 'FASE', 'TAHUN PELAJARAN', 'SEMESTER'];

        foreach ($this->subjects as $subj) {
            $cols[] = "{$subj->name} - NA";
            $cols[] = "{$subj->name} - Capaian Penguasaan";
            $cols[] = "{$subj->name} - Perlu Bimbingan";
        }

        return array_merge($cols, [
            'JUMLAH NILAI',
            'RATA-RATA',
            'PERINGKAT',
            'SAKIT (HARI)',
            'IZIN (HARI)',
            'TANPA KETERANGAN (HARI)',
            'EKSTRAKURIKULER',
            'PKL (DU/DI)',
            'KEPUTUSAN RAPOR',
            'WALI KELAS',
            'JABATAN KEPSEK',
            'KEPALA SEKOLAH',
            'NIP KEPALA SEKOLAH',
            'TANGGAL RAPOR',
        ]);
    }

    public function array(): array
    {
        $reportCards = ReportCard::withoutGlobalScopes()
            ->with(['student.user', 'homeroomTeacher.user'])
            ->where('school_id', $this->school->id)
            ->where('academic_year_id', $this->year->id)
            ->where('class_id', $this->schoolClass->id)
            ->get()
            ->sortBy(fn ($rc) => $rc->student?->nis ?? '')
            ->values();

        $allGrades = SubjectFinalGrade::withoutGlobalScopes()
            ->with('courseClass')
            ->where('school_id', $this->school->id)
            ->where('academic_year_id', $this->year->id)
            ->whereIn('student_id', $reportCards->pluck('student_id'))
            ->get()
            ->groupBy('student_id');

        $tempRows = [];
        foreach ($reportCards as $i => $rc) {
            $stGrades = ($allGrades->get($rc->student_id) ?? collect())
                ->keyBy(fn ($g) => $g->courseClass?->subject_id);

            $sum = 0.0;
            $cnt = 0;
            $subjCells = [];
            foreach ($this->subjects as $subj) {
                $g = $stGrades->get($subj->id);
                if ($g) {
                    $sum += (float) $g->numeric_score;
                    $cnt++;
                    $subjCells[] = round((float) $g->numeric_score, 2);
                    $subjCells[] = $g->competency_strength ?? $g->competency_description ?? '-';
                    $subjCells[] = $g->competency_guidance ?? '-';
                } else {
                    $subjCells[] = null;
                    $subjCells[] = null;
                    $subjCells[] = null;
                }
            }

            $extrasText = collect($rc->extracurriculars ?? [])
                ->map(fn ($ex) => trim(($ex['name'] ?? '').' ('.($ex['predicate'] ?? '-').'): '.($ex['notes'] ?? '-')))
                ->implode(' | ');

            $pklRows = $rc->pkl_summary
                ? (isset($rc->pkl_summary[0]) && is_array($rc->pkl_summary[0]) ? $rc->pkl_summary : [$rc->pkl_summary])
                : [];
            $pklText = collect($pklRows)
                ->map(fn ($p) => trim(($p['company'] ?? '').' - '.($p['location'] ?? '').' ('.($p['duration_months'] ?? '-').' bln)'))
                ->implode(' | ');

            $tempRows[] = [
                'order' => $i + 1,
                'rc' => $rc,
                'subj_cells' => $subjCells,
                'total' => round($sum, 2),
                'avg' => $cnt > 0 ? round($sum / $cnt, 2) : 0.0,
                'rank' => null,
                'extras_text' => $extrasText ?: '-',
                'pkl_text' => $pklText ?: '-',
            ];
        }

        // Compute rank by total descending
        $sortedKeys = collect($tempRows)->sortByDesc('total')->keys()->values();
        $pos = 0;
        $prev = null;
        $prevRank = 0;
        foreach ($sortedKeys as $k) {
            $pos++;
            $tot = $tempRows[$k]['total'];
            $rk = ($prev !== null && abs($tot - $prev) < 0.0001) ? $prevRank : $pos;
            $tempRows[$k]['rank'] = $rk;
            $prev = $tot;
            $prevRank = $rk;
        }

        $out = [];
        foreach ($tempRows as $row) {
            /** @var ReportCard $rc */
            $rc = $row['rc'];
            $out[] = array_merge(
                [
                    $row['order'],
                    $rc->student?->nis,
                    $rc->student?->nisn,
                    $rc->student?->user?->name,
                    $this->schoolClass->name,
                    $rc->phase,
                    $this->year->name,
                    ucfirst($this->year->semester),
                ],
                $row['subj_cells'],
                [
                    $row['total'],
                    $row['avg'],
                    $row['rank'],
                    $rc->sick_days,
                    $rc->permission_days,
                    $rc->absent_days,
                    $row['extras_text'],
                    $row['pkl_text'],
                    strtoupper(str_replace('_', ' ', (string) $rc->promotion_decision)),
                    $rc->homeroomTeacher?->user?->name ?? '-',
                    $rc->headmaster_title ?? 'Kepala Sekolah',
                    $rc->headmaster_name ?? $this->school->headmaster_name ?? '-',
                    $rc->headmaster_nip ?? $this->school->headmaster_nip ?? '-',
                    $rc->issued_date?->format('Y-m-d') ?? '-',
                ]
            );
        }

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
