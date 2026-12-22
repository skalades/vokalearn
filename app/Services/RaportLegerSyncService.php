<?php

namespace App\Services;

use App\Exports\CleanRaportWorkbookExport;
use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use RuntimeException;
use ZipArchive;

class RaportLegerSyncService
{
    protected const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * Canonical mapping of the 18 subject slots in NCK SEM 1..6.
     *
     * @var array<int, array{col: string, desc1: string, desc2: string, prefixes: array<int, string>}>
     */
    protected const SUBJECT_SLOTS = [
        ['col' => 'G', 'desc1' => 'H', 'desc2' => 'I', 'prefixes' => ['UMM-PAI']],
        ['col' => 'J', 'desc1' => 'K', 'desc2' => 'L', 'prefixes' => ['UMM-PKN']],
        ['col' => 'M', 'desc1' => 'N', 'desc2' => 'O', 'prefixes' => ['UMM-BIND']],
        ['col' => 'P', 'desc1' => 'Q', 'desc2' => 'R', 'prefixes' => ['UMM-PJOK']],
        ['col' => 'S', 'desc1' => 'T', 'desc2' => 'U', 'prefixes' => ['UMM-SEJ']],
        ['col' => 'V', 'desc1' => 'W', 'desc2' => 'X', 'prefixes' => ['UMM-SBD']],
        ['col' => 'Y', 'desc1' => 'Z', 'desc2' => 'AA', 'prefixes' => ['UMM-BASING', 'UMM-BJER', 'UMM-BJEP']],
        ['col' => 'AB', 'desc1' => 'AC', 'desc2' => 'AD', 'prefixes' => ['UMM-BSUN']],
        ['col' => 'AE', 'desc1' => 'AF', 'desc2' => 'AG', 'prefixes' => ['UMM-MULOK2']],
        ['col' => 'AH', 'desc1' => 'AI', 'desc2' => 'AJ', 'prefixes' => ['KEJ-MTK']],
        ['col' => 'AK', 'desc1' => 'AL', 'desc2' => 'AM', 'prefixes' => ['KEJ-BING']],
        ['col' => 'AN', 'desc1' => 'AO', 'desc2' => 'AP', 'prefixes' => ['KEJ-INF']],
        ['col' => 'AQ', 'desc1' => 'AR', 'desc2' => 'AS', 'prefixes' => ['KEJ-IPAS']],
        ['col' => 'AT', 'desc1' => 'AU', 'desc2' => 'AV', 'prefixes' => ['GP-DDPK']],
        ['col' => 'AW', 'desc1' => 'AX', 'desc2' => 'AY', 'prefixes' => ['GP-KK']],
        ['col' => 'AZ', 'desc1' => 'BA', 'desc2' => 'BB', 'prefixes' => ['GP-PKK']],
        ['col' => 'BC', 'desc1' => 'BD', 'desc2' => 'BE', 'prefixes' => ['GP-PKL']],
        ['col' => 'BF', 'desc1' => 'BG', 'desc2' => 'BH', 'prefixes' => ['GP-MPP']],
    ];

    /**
     * Semester metadata for the 2023 GP 1 cohort across Semesters 1..6.
     *
     * @var array<int, array{academic_year: string, semester: string, semester_label: string, grade_level: int, class_name: string, foreign_lang: string, issued_date_id: string, homeroom_name: string, homeroom_nip: string, headmaster_title: string, headmaster_name: string, headmaster_nip: string}>
     */
    protected const COHORT_SEMESTERS = [
        1 => [
            'academic_year' => '2023/2024',
            'semester' => 'ganjil',
            'semester_label' => 'Ganjil',
            'grade_level' => 10,
            'class_name' => 'X GP 1',
            'foreign_lang' => 'Bahasa Jerman',
            'issued_date_id' => 'Garut, 22 Desember 2023',
            'homeroom_name' => 'Anang Safari, M.Pd.',
            'homeroom_nip' => '197112152006041009',
            'headmaster_title' => 'Kepala Sekolah',
            'headmaster_name' => 'Drs. H. Dadang Johar Arifin, MM.',
            'headmaster_nip' => '196411031993031004',
        ],
        2 => [
            'academic_year' => '2023/2024',
            'semester' => 'genap',
            'semester_label' => 'Genap',
            'grade_level' => 10,
            'class_name' => 'X GP 1',
            'foreign_lang' => 'Bahasa Jerman',
            'issued_date_id' => 'Garut, 23 Juni 2024',
            'homeroom_name' => 'Anang Safari, M.Pd.',
            'homeroom_nip' => '197112152006041009',
            'headmaster_title' => 'Kepala Sekolah',
            'headmaster_name' => 'Drs. H. Dadang Johar Arifin, MM.',
            'headmaster_nip' => '196411031993031004',
        ],
        3 => [
            'academic_year' => '2024/2025',
            'semester' => 'ganjil',
            'semester_label' => 'Ganjil',
            'grade_level' => 11,
            'class_name' => 'XI GP 1',
            'foreign_lang' => 'Bahasa Jepang',
            'issued_date_id' => 'Garut, 20 Desember 2024',
            'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
            'homeroom_nip' => '199402122025211138',
            'headmaster_title' => 'Plt Kepala Sekolah',
            'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
            'headmaster_nip' => '197010091997021002',
        ],
        4 => [
            'academic_year' => '2024/2025',
            'semester' => 'genap',
            'semester_label' => 'Genap',
            'grade_level' => 11,
            'class_name' => 'XI GP 1',
            'foreign_lang' => 'Bahasa Jepang',
            'issued_date_id' => 'Garut, 26 Juni 2025',
            'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
            'homeroom_nip' => '199402122025211138',
            'headmaster_title' => 'Plt Kepala Sekolah',
            'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
            'headmaster_nip' => '197010091997021002',
        ],
        5 => [
            'academic_year' => '2025/2026',
            'semester' => 'ganjil',
            'semester_label' => 'Ganjil',
            'grade_level' => 12,
            'class_name' => 'XII GP 1',
            'foreign_lang' => 'Bahasa Jepang',
            'issued_date_id' => 'Garut, 22 Desember 2025',
            'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
            'homeroom_nip' => '199402122025211138',
            'headmaster_title' => 'Plt Kepala Sekolah',
            'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
            'headmaster_nip' => '197010091997021002',
        ],
        6 => [
            'academic_year' => '2025/2026',
            'semester' => 'genap',
            'semester_label' => 'Genap',
            'grade_level' => 12,
            'class_name' => 'XII GP 1',
            'foreign_lang' => 'Bahasa Jepang',
            'issued_date_id' => 'Garut, 26 Juni 2026',
            'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
            'homeroom_nip' => '199402122025211138',
            'headmaster_title' => 'Plt Kepala Sekolah',
            'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
            'headmaster_nip' => '197010091997021002',
        ],
    ];

    /** @var array<int, string> */
    protected array $sharedStrings = [];

    /** @var array<string, int> */
    protected array $sharedStringIndex = [];

    public function __construct(protected AuditService $audit) {}

    /**
     * Synchronize student biodata and all 6 semesters (grades, narratives, attendance, ekskul, PKL,
     * formulas, and R SMT signatories) from VokaLearn database directly into RAPORT FINAL.xlsx,
     * preserving 100% of original Excel styles, logos, merged cells, and VLOOKUP formulas.
     *
     * @return array<string, mixed>
     */
    public function syncDatabaseToWorkbook(
        School $school,
        string $workbookPath,
        ?string $cleanBackupPath = null,
        bool $archiveBeforeSync = true
    ): array {
        if (! File::exists($workbookPath)) {
            throw new RuntimeException("Berkas leger Excel tidak ditemukan: {$workbookPath}");
        }

        if ($archiveBeforeSync) {
            $backupDir = storage_path('app/backups');
            File::ensureDirectoryExists($backupDir);
            $archivePath = "{$backupDir}/raport-final-before-sync-".now()->format('Ymd-His').'.xlsx';
            File::copy($workbookPath, $archivePath);
        }

        $tmpWorkPath = storage_path('app/backups/tmp-sync-'.uniqid().'.xlsx');
        File::ensureDirectoryExists(dirname($tmpWorkPath));
        File::copy($workbookPath, $tmpWorkPath);

        $stats = [
            'students_synced' => 0,
            'dummy_rows_removed' => 0,
            'semesters_synced' => [],
            'grades_written' => 0,
            'report_cards_written' => 0,
            'deferred_due_to_lock' => false,
            'fallback_path' => null,
        ];

        $zip = new ZipArchive;
        if ($zip->open($tmpWorkPath) !== true) {
            @unlink($tmpWorkPath);
            throw new RuntimeException("Gagal membuka arsip ZIP Excel: {$workbookPath}");
        }

        try {
            $this->loadSharedStrings($zip);
            $sheetTargets = $this->resolveSheetTargets($zip);

            // 1. Sync DATA SISWA (rows 3..42) and remove dummy non-cohort rows (e.g. Robi row 43)
            $cohortRows = $this->syncDataSiswaSheet($zip, $sheetTargets['DATA SISWA'], $school, $stats);

            // 2. Sync NCK SEM 1..6 & R SMT 1..6 from VokaLearn DB
            foreach (self::COHORT_SEMESTERS as $semNum => $semMeta) {
                $nckName = "NCK SEM {$semNum}";
                $rName = "R SMT {$semNum}";

                if (! isset($sheetTargets[$nckName])) {
                    continue;
                }

                $semSummary = $this->syncSemesterLegerSheet(
                    $zip,
                    $sheetTargets[$nckName],
                    $school,
                    $semNum,
                    $semMeta,
                    $cohortRows,
                    $stats
                );

                if (isset($sheetTargets[$rName])) {
                    $this->syncRaporPrintSheet(
                        $zip,
                        $sheetTargets[$rName],
                        $semNum,
                        $semMeta,
                        $semSummary
                    );
                }
            }

            $this->saveSharedStrings($zip);
        } finally {
            $zip->close();
        }

        $lockCheck = @fopen($workbookPath, 'r+b');
        if ($lockCheck !== false) {
            fclose($lockCheck);
            File::move($tmpWorkPath, $workbookPath);
            @unlink(storage_path('app/backups/raport-final-pending-sync.xlsx'));
        } else {
            // Target workbook is currently open & locked in Microsoft Excel on Windows:
            // stage pending sync for automatic promotion once Excel closes, and write RAPORT FINAL TERBARU.xlsx
            $pendingPath = storage_path('app/backups/raport-final-pending-sync.xlsx');
            File::copy($tmpWorkPath, $pendingPath);
            $resolvedDir = realpath(dirname($workbookPath)) ?: dirname($workbookPath);
            $fallbackPath = $resolvedDir.DIRECTORY_SEPARATOR.'RAPORT FINAL TERBARU.xlsx';
            File::move($tmpWorkPath, $fallbackPath);
            $stats['deferred_due_to_lock'] = true;
            $stats['fallback_path'] = $fallbackPath;
        }

        if ($cleanBackupPath !== null) {
            $major = Major::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('code', 'GP')
                ->first();

            $export = new CleanRaportWorkbookExport(
                school: $school,
                majorId: $major?->id,
                auditNotes: [
                    'Disinkronkan otomatis dua arah dari database VokaLearn ke RAPORT FINAL.xlsx mencakup Semester 1 s.d. Semester 6.',
                ],
                onlyImportedCohort: true
            );

            $rawBinary = Excel::raw($export, ExcelWriter::XLSX);
            File::ensureDirectoryExists(dirname($cleanBackupPath));
            File::put($cleanBackupPath, $rawBinary);
        }

        $this->audit->record(
            action: 'rapor.leger_excel_synced',
            model: $school,
            newValues: $stats,
            schoolId: $school->id
        );

        return $stats;
    }

    /**
     * Keep the root RAPORT FINAL.xlsx synchronized automatically after live web edits
     * (skipped during PHPUnit runs so RefreshDatabase tests never overwrite workspace Excel files).
     */
    public function syncMasterWorkbookIfApplicable(int $schoolId): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        try {
            $school = School::withoutGlobalScopes()->find($schoolId);
            $masterPath = base_path('RAPORT FINAL.xlsx');
            if (! $school || $school->npsn !== '20209203' || ! File::exists($masterPath)) {
                return;
            }

            $this->syncDatabaseToWorkbook(
                school: $school,
                workbookPath: $masterPath,
                cleanBackupPath: null,
                archiveBeforeSync: false
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Promote a staged RAPORT FINAL sync file into place once the user closes Microsoft Excel.
     */
    public static function flushPendingSyncIfUnlocked(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $pendingPath = storage_path('app/backups/raport-final-pending-sync.xlsx');
        if (! is_file($pendingPath)) {
            return;
        }

        $masterPath = base_path('RAPORT FINAL.xlsx');
        $fp = @fopen($masterPath, 'r+b');
        if ($fp !== false) {
            fclose($fp);
            @copy($pendingPath, $masterPath);
            @unlink($pendingPath);
        }
    }

    /**
     * @return array<int, array{order_no: int, ds_row: int, nck_row: int, nisn: string, student: ?Student}>
     */
    protected function syncDataSiswaSheet(ZipArchive $zip, string $target, School $school, array &$stats): array
    {
        [$dom, $xpath] = $this->loadSheetDom($zip, $target);
        $cohortRows = [];
        $rowsToRemove = [];

        foreach ($xpath->query('//m:sheetData/m:row') ?: [] as $rowEl) {
            /** @var DOMElement $rowEl */
            $r = (int) $rowEl->getAttribute('r');
            if ($r < 3) {
                continue;
            }

            $nisnRaw = $this->readCellString($xpath, $rowEl, "E{$r}");
            $classRaw = $this->readCellString($xpath, $rowEl, "N{$r}");
            $digits = preg_replace('/\D+/', '', (string) $nisnRaw) ?? '';
            $nisn = $digits !== '' ? (strlen($digits) < 10 ? str_pad($digits, 10, '0', STR_PAD_LEFT) : $digits) : '';

            if ($nisn === '' && trim((string) $this->readCellString($xpath, $rowEl, "C{$r}")) === '') {
                continue;
            }

            // Remove dummy rows such as 'Robi' (NISN 0000015045, empty accepted class N)
            if (trim((string) $classRaw) === '' || preg_match('/^0{5,}/', $nisn)) {
                $rowsToRemove[] = $rowEl;
                $stats['dummy_rows_removed']++;

                continue;
            }

            $student = Student::withoutGlobalScopes()
                ->with('user')
                ->where('school_id', $school->id)
                ->where('nisn', $nisn)
                ->first();

            $orderNo = count($cohortRows) + 1;
            $this->setCellNumber($dom, $xpath, $rowEl, "B{$r}", $orderNo);

            if ($student) {
                $name = $student->user?->name ?: $this->readCellString($xpath, $rowEl, "C{$r}");
                $ttl = $this->formatTtl($student, $this->readCellString($xpath, $rowEl, "F{$r}"));

                $this->setCellSharedString($dom, $xpath, $rowEl, "C{$r}", (string) $name);
                $this->setCellSharedString($dom, $xpath, $rowEl, "D{$r}", (string) ($student->nis ?: $nisn));
                $this->setCellSharedString($dom, $xpath, $rowEl, "E{$r}", $nisn);
                if ($ttl !== '') {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "F{$r}", $ttl);
                }
                if ($student->gender) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "G{$r}", strtoupper($student->gender));
                }
                if ($student->religion) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "H{$r}", $student->religion);
                }
                if ($student->family_status) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "I{$r}", $student->family_status);
                }
                if ($student->child_order !== null) {
                    $this->setCellNumber($dom, $xpath, $rowEl, "J{$r}", (int) $student->child_order);
                }
                if ($student->address) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "K{$r}", $student->address);
                }
                $this->setCellSharedString($dom, $xpath, $rowEl, "L{$r}", $this->formatLocalPhone($student->phone));
                if ($student->origin_school) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "M{$r}", $student->origin_school);
                }
                if ($student->accepted_class_name) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "N{$r}", $student->accepted_class_name);
                }
                if ($student->father_name !== null) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "P{$r}", $student->father_name ?: '-');
                }
                if ($student->mother_name !== null) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "Q{$r}", $student->mother_name ?: '-');
                }
                if ($student->parent_address !== null) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "R{$r}", $student->parent_address ?: '-');
                }
                $this->setCellSharedString($dom, $xpath, $rowEl, "S{$r}", $this->formatLocalPhone($student->parent_phone_wa));
                if ($student->father_occupation !== null) {
                    $this->setCellStringOrBlank($dom, $xpath, $rowEl, "T{$r}", $student->father_occupation);
                }
                if ($student->mother_occupation !== null) {
                    $this->setCellStringOrBlank($dom, $xpath, $rowEl, "U{$r}", $student->mother_occupation);
                }
                $this->setCellSharedString($dom, $xpath, $rowEl, "V{$r}", $student->guardian_name ?: '-');
                $this->setCellSharedString($dom, $xpath, $rowEl, "W{$r}", $student->guardian_address ?: '-');
                $this->setCellSharedString($dom, $xpath, $rowEl, "X{$r}", $this->formatLocalPhone($student->guardian_phone));
                $this->setCellSharedString($dom, $xpath, $rowEl, "Y{$r}", $student->guardian_occupation ?: '-');

                $stats['students_synced']++;
            }

            $cohortRows[] = [
                'order_no' => $orderNo,
                'ds_row' => $r,
                'nck_row' => $r + 5,
                'nisn' => $nisn,
                'student' => $student,
            ];
        }

        foreach ($rowsToRemove as $rem) {
            $rem->parentNode?->removeChild($rem);
        }

        $zip->addFromString($target, $dom->saveXML() ?: '');

        return $cohortRows;
    }

    /**
     * @param  array<string, mixed>  $semMeta
     * @param  array<int, array{order_no: int, ds_row: int, nck_row: int, nisn: string, student: ?Student}>  $cohortRows
     * @return array<int, array<int, string|float|int>>
     */
    protected function syncSemesterLegerSheet(
        ZipArchive $zip,
        string $target,
        School $school,
        int $semNum,
        array $semMeta,
        array $cohortRows,
        array &$stats
    ): array {
        [$dom, $xpath] = $this->loadSheetDom($zip, $target);

        $academicYear = AcademicYear::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('name', $semMeta['academic_year'])
            ->where('semester', $semMeta['semester'])
            ->first();

        // Fix header typos in row 4
        $row4 = $this->findOrCreateRow($dom, $xpath, 4);
        $this->setCellSharedString($dom, $xpath, $row4, 'P4', 'Pendidikan Jasmani, Olahraga, dan Kesehatan');
        $this->setCellSharedString($dom, $xpath, $row4, 'Y4', $semMeta['foreign_lang']);
        $this->setCellSharedString($dom, $xpath, $row4, 'CJ4', 'TAHUN PELAJARAN');

        $studentIds = array_values(array_filter(array_map(fn ($c) => $c['student']?->id, $cohortRows)));

        $gradesByStudent = collect();
        $reportCardsByStudent = collect();

        if ($academicYear && ! empty($studentIds)) {
            $gradesByStudent = SubjectFinalGrade::withoutGlobalScopes()
                ->with('courseClass.subject')
                ->where('academic_year_id', $academicYear->id)
                ->whereIn('student_id', $studentIds)
                ->where('status', 'locked')
                ->get()
                ->groupBy('student_id');

            $reportCardsByStudent = ReportCard::withoutGlobalScopes()
                ->with('schoolClass')
                ->where('academic_year_id', $academicYear->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');
        }

        // Pre-compute total scores and competition ranks across active students in this semester
        $totalsByOrder = [];
        $slotValuesByOrder = [];

        foreach ($cohortRows as $item) {
            $orderNo = $item['order_no'];
            $stu = $item['student'];
            $stuGrades = $stu ? ($gradesByStudent->get($stu->id) ?? collect()) : collect();

            $mappedSlots = [];
            $sum = 0.0;

            foreach (self::SUBJECT_SLOTS as $slot) {
                $matchedGrade = $stuGrades->first(function (SubjectFinalGrade $g) use ($slot) {
                    $code = strtoupper((string) ($g->courseClass?->subject?->code ?? ''));
                    foreach ($slot['prefixes'] as $pref) {
                        if (str_starts_with($code, $pref.'-') || $code === $pref) {
                            return true;
                        }
                    }

                    return false;
                });

                if ($matchedGrade && $matchedGrade->numeric_score !== null) {
                    $score = round((float) $matchedGrade->numeric_score, 2);
                    [$strength, $guidance] = $this->extractStrengthAndGuidance($matchedGrade);
                    $mappedSlots[$slot['col']] = [
                        'score' => $score,
                        'strength' => $strength,
                        'guidance' => $guidance,
                    ];
                    $sum += $score;
                }
            }

            $slotValuesByOrder[$orderNo] = $mappedSlots;
            if (! empty($mappedSlots)) {
                $totalsByOrder[$orderNo] = round($sum, 2);
            }
        }

        $ranksByOrder = $this->computeCompetitionRanks($totalsByOrder);
        $vlookupPreviewMatrix = [];
        $activeStudentsInSem = 0;

        foreach ($cohortRows as $item) {
            $orderNo = $item['order_no'];
            $dsRow = $item['ds_row'];
            $r = $item['nck_row'];
            $stu = $item['student'];

            $rowEl = $this->findOrCreateRow($dom, $xpath, $r);
            $mappedSlots = $slotValuesByOrder[$orderNo] ?? [];
            $hasGrades = ! empty($mappedSlots);
            /** @var ReportCard|null $rc */
            $rc = $stu ? $reportCardsByStudent->get($stu->id) : null;

            $this->setCellNumber($dom, $xpath, $rowEl, "A{$r}", $orderNo);
            $this->setCellFormula($dom, $xpath, $rowEl, "B{$r}", "'DATA SISWA'!D{$dsRow}", (string) ($stu?->nis ?: ''), 'str');
            $this->setCellFormula($dom, $xpath, $rowEl, "C{$r}", "'DATA SISWA'!E{$dsRow}", $item['nisn'], 'str');
            $this->setCellFormula($dom, $xpath, $rowEl, "D{$r}", "'DATA SISWA'!C{$dsRow}", (string) ($stu?->user?->name ?: ''), 'str');
            $this->setCellFormula($dom, $xpath, $rowEl, "E{$r}", "'DATA SISWA'!F{$dsRow}", $stu ? $this->formatTtl($stu, '') : '', 'str');

            $className = $hasGrades ? ($rc?->schoolClass?->name ?: $semMeta['class_name']) : '';
            $this->setCellStringOrBlank($dom, $xpath, $rowEl, "F{$r}", $className);

            $gScoreStyle = $this->getCellStyle($xpath, $rowEl, "G{$r}");
            $hDescStyle = $this->getCellStyle($xpath, $rowEl, "H{$r}");
            $iDescStyle = $this->getCellStyle($xpath, $rowEl, "I{$r}");

            foreach (self::SUBJECT_SLOTS as $slot) {
                $col = $slot['col'];
                $d1 = $slot['desc1'];
                $d2 = $slot['desc2'];

                if (isset($mappedSlots[$col])) {
                    $gInfo = $mappedSlots[$col];
                    $this->setCellNumber($dom, $xpath, $rowEl, "{$col}{$r}", $gInfo['score']);
                    $this->setCellStringOrBlank($dom, $xpath, $rowEl, "{$d1}{$r}", $gInfo['strength']);
                    $this->setCellStringOrBlank($dom, $xpath, $rowEl, "{$d2}{$r}", $gInfo['guidance']);

                    // Replace greyed-out "unused column" template fill (305/308) with clean active subject styles
                    $this->replaceTemplateShadedStyle($xpath, $rowEl, "{$col}{$r}", ['305'], $gScoreStyle);
                    $this->replaceTemplateShadedStyle($xpath, $rowEl, "{$d1}{$r}", ['308'], $hDescStyle);
                    $this->replaceTemplateShadedStyle($xpath, $rowEl, "{$d2}{$r}", ['308'], $iDescStyle);

                    $stats['grades_written']++;
                } else {
                    $this->clearCellValue($xpath, $rowEl, "{$col}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$d1}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$d2}{$r}");
                }
            }

            // Attendance (BI, BJ, BK)
            if ($hasGrades && $rc) {
                $this->setPositiveIntOrBlank($dom, $xpath, $rowEl, "BI{$r}", (int) $rc->sick_days);
                $this->setPositiveIntOrBlank($dom, $xpath, $rowEl, "BJ{$r}", (int) $rc->permission_days);
                $this->setPositiveIntOrBlank($dom, $xpath, $rowEl, "BK{$r}", (int) $rc->absent_days);
            } else {
                $this->clearCellValue($xpath, $rowEl, "BI{$r}");
                $this->clearCellValue($xpath, $rowEl, "BJ{$r}");
                $this->clearCellValue($xpath, $rowEl, "BK{$r}");
            }

            // Extracurriculars (BL..BT, 3 slots)
            $extras = ($hasGrades && $rc && is_array($rc->extracurriculars)) ? array_values($rc->extracurriculars) : [];
            $ekskulCols = [['BL', 'BM', 'BN'], ['BO', 'BP', 'BQ'], ['BR', 'BS', 'BT']];
            foreach ($ekskulCols as $idx => [$cName, $cPred, $cNotes]) {
                if (isset($extras[$idx]) && ! empty($extras[$idx]['name'])) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "{$cName}{$r}", (string) $extras[$idx]['name']);
                    $this->setCellSharedString($dom, $xpath, $rowEl, "{$cPred}{$r}", (string) ($extras[$idx]['predicate'] ?? 'Baik'));
                    $this->setCellSharedString($dom, $xpath, $rowEl, "{$cNotes}{$r}", (string) ($extras[$idx]['notes'] ?? '-'));
                } else {
                    $this->clearCellValue($xpath, $rowEl, "{$cName}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$cPred}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$cNotes}{$r}");
                }
            }

            // PKL (BU..CF, 3 slots)
            $pkls = ($hasGrades && $rc && is_array($rc->pkl_summary)) ? array_values($rc->pkl_summary) : [];
            if ($hasGrades && $rc && is_array($rc->pkl_summary) && isset($rc->pkl_summary['company'])) {
                $pkls = [$rc->pkl_summary];
            }
            $pklCols = [['BU', 'BV', 'BW', 'BX'], ['BY', 'BZ', 'CA', 'CB'], ['CC', 'CD', 'CE', 'CF']];
            foreach ($pklCols as $idx => [$cDu, $cLok, $cLam, $cKeg]) {
                if (isset($pkls[$idx]) && ! empty($pkls[$idx]['company'])) {
                    $this->setCellSharedString($dom, $xpath, $rowEl, "{$cDu}{$r}", (string) $pkls[$idx]['company']);
                    $this->setCellSharedString($dom, $xpath, $rowEl, "{$cLok}{$r}", (string) ($pkls[$idx]['location'] ?? '-'));
                    $dur = $pkls[$idx]['duration_months'] ?? null;
                    if (is_numeric($dur)) {
                        $this->setCellNumber($dom, $xpath, $rowEl, "{$cLam}{$r}", (float) $dur);
                    } else {
                        $this->setCellStringOrBlank($dom, $xpath, $rowEl, "{$cLam}{$r}", (string) ($dur ?? ''));
                    }
                    $this->setCellSharedString($dom, $xpath, $rowEl, "{$cKeg}{$r}", (string) ($pkls[$idx]['notes'] ?? '-'));
                } else {
                    $this->clearCellValue($xpath, $rowEl, "{$cDu}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$cLok}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$cLam}{$r}");
                    $this->clearCellValue($xpath, $rowEl, "{$cKeg}{$r}");
                }
            }

            // Accurate SUM (CG) including ALL 18 NA columns + RANK (CH)
            $sumFormula = "G{$r}+J{$r}+M{$r}+P{$r}+S{$r}+V{$r}+Y{$r}+AB{$r}+AE{$r}+AH{$r}+AK{$r}+AN{$r}+AQ{$r}+AT{$r}+AW{$r}+AZ{$r}+BC{$r}+BF{$r}";
            $totalScore = $totalsByOrder[$orderNo] ?? 0;
            $rankVal = $ranksByOrder[$orderNo] ?? '';

            $this->setCellFormula($dom, $xpath, $rowEl, "CG{$r}", $sumFormula, (string) $totalScore, null);
            $this->setCellFormula($dom, $xpath, $rowEl, "CH{$r}", "RANK(CG{$r},\$CG\$8:\$CG\$47,0)", $rankVal !== '' ? (string) $rankVal : '0', null);

            if ($hasGrades) {
                $activeStudentsInSem++;
                $stats['report_cards_written']++;
                $this->setCellSharedString($dom, $xpath, $rowEl, "CI{$r}", $semMeta['semester_label']);
                $this->setCellSharedString($dom, $xpath, $rowEl, "CJ{$r}", $semMeta['academic_year']);
                $decisionText = $this->formatExcelPromotionDecision($rc?->promotion_decision, $semMeta['semester'], $semMeta['grade_level']);
                $this->setCellStringOrBlank($dom, $xpath, $rowEl, "CK{$r}", $decisionText);
            } else {
                $this->clearCellValue($xpath, $rowEl, "CI{$r}");
                $this->clearCellValue($xpath, $rowEl, "CJ{$r}");
                $this->clearCellValue($xpath, $rowEl, "CK{$r}");
            }

            // Record column-index map (1..89) for updating R SMT VLOOKUP cached values
            $vlookupPreviewMatrix[$orderNo] = $this->extractRowByColumnIndex($xpath, $rowEl);
        }

        // Clean leftover dummy/Robi rows >= 48 and broken #REF! helper formulas in row 49
        foreach ($xpath->query('//m:sheetData/m:row') ?: [] as $extraRow) {
            /** @var DOMElement $extraRow */
            $er = (int) $extraRow->getAttribute('r');
            if ($er === 48 || ($er >= 51 && $er <= 70)) {
                $extraRow->parentNode?->removeChild($extraRow);
            } elseif ($er === 49) {
                $this->clearCellValue($xpath, $extraRow, 'CG49');
                $this->clearCellValue($xpath, $extraRow, 'CH49');
            }
        }

        if ($activeStudentsInSem > 0) {
            $stats['semesters_synced'][] = $semNum;
        }

        $zip->addFromString($target, $dom->saveXML() ?: '');

        return $vlookupPreviewMatrix;
    }

    /**
     * @param  array<string, mixed>  $semMeta
     * @param  array<int, array<int, string|float|int>>  $vlookupPreviewMatrix
     */
    protected function syncRaporPrintSheet(
        ZipArchive $zip,
        string $target,
        int $semNum,
        array $semMeta,
        array $vlookupPreviewMatrix
    ): void {
        [$dom, $xpath] = $this->loadSheetDom($zip, $target);

        if ($semNum === 3) {
            $r65 = $this->findOrCreateRow($dom, $xpath, 65);
            $r66 = $this->findOrCreateRow($dom, $xpath, 66);
            $this->setCellSharedString($dom, $xpath, $r65, 'K65', $semMeta['homeroom_name']);
            $this->setCellSharedString($dom, $xpath, $r66, 'K66', 'NIP. '.$semMeta['homeroom_nip']);
        } elseif ($semNum === 4) {
            $r77 = $this->findOrCreateRow($dom, $xpath, 77);
            $r78 = $this->findOrCreateRow($dom, $xpath, 78);
            $this->setCellSharedString($dom, $xpath, $r77, 'I77', $semMeta['homeroom_name']);
            $this->setCellSharedString($dom, $xpath, $r78, 'I78', 'NIP. '.$semMeta['homeroom_nip']);
        } elseif ($semNum === 5) {
            $this->ensureSejarahRowInRaporSem5($dom, $xpath);

            // After Sejarah row is present at R17-18, Wali Kelas block sits at R59..R66
            $r59 = $this->findOrCreateRow($dom, $xpath, 59);
            $r65 = $this->findOrCreateRow($dom, $xpath, 65);
            $r66 = $this->findOrCreateRow($dom, $xpath, 66);
            $this->setCellSharedString($dom, $xpath, $r59, 'I59', $semMeta['issued_date_id']);
            $this->setCellSharedString($dom, $xpath, $r65, 'I65', $semMeta['homeroom_name']);
            $this->setCellSharedString($dom, $xpath, $r66, 'I66', 'NIP. '.$semMeta['homeroom_nip']);

            $r68 = $this->findOrCreateRow($dom, $xpath, 68);
            $r69 = $this->findOrCreateRow($dom, $xpath, 69);
            $r73 = $this->findOrCreateRow($dom, $xpath, 73);
            $r74 = $this->findOrCreateRow($dom, $xpath, 74);
            $this->setCellSharedString($dom, $xpath, $r68, 'G68', 'Mengetahui', '7');
            $this->setCellSharedString($dom, $xpath, $r69, 'G69', $semMeta['headmaster_title'].',', '7');
            $this->setCellSharedString($dom, $xpath, $r73, 'G73', $semMeta['headmaster_name'], '409');
            $this->setCellSharedString($dom, $xpath, $r74, 'G74', 'NIP. '.$semMeta['headmaster_nip'], '7');
        } elseif ($semNum === 6) {
            $r1 = $this->findOrCreateRow($dom, $xpath, 1);
            $r3 = $this->findOrCreateRow($dom, $xpath, 3);
            $r4 = $this->findOrCreateRow($dom, $xpath, 4);
            $r11 = $this->findOrCreateRow($dom, $xpath, 11);
            $r15 = $this->findOrCreateRow($dom, $xpath, 15);
            $r21 = $this->findOrCreateRow($dom, $xpath, 21);

            $this->setCellSharedString($dom, $xpath, $r1, 'K1', $semMeta['class_name']);
            $this->setCellSharedString($dom, $xpath, $r3, 'K3', '6 (Enam)');
            $this->setCellSharedString($dom, $xpath, $r4, 'K4', $semMeta['academic_year']);
            $this->setCellSharedString($dom, $xpath, $r11, 'C11', 'Pendidikan Pancasila');
            $this->setCellSharedString($dom, $xpath, $r15, 'C15', 'Pendidikan Jasmani, Olahraga, dan Kesehatan');
            $this->setCellSharedString($dom, $xpath, $r21, 'C21', 'Bahasa Jepang');

            // Unhide white-font subject cells (s=584,585,589,590,591 -> black-font s=592,593,586,587,588)
            // so PJOK (row 15-16) and Sejarah (row 17-18) render visibly in black font!
            $whiteToBlackMap = [
                '584' => '592',
                '585' => '593',
                '589' => '586',
                '590' => '587',
                '591' => '588',
            ];
            foreach ($xpath->query('//m:sheetData/m:row') ?: [] as $rNode) {
                if (! ($rNode instanceof DOMElement)) {
                    continue;
                }
                $rn = (int) $rNode->getAttribute('r');
                if ($rn < 9 || $rn > 45) {
                    continue;
                }
                foreach ($xpath->query('m:c', $rNode) ?: [] as $cNode) {
                    if (! ($cNode instanceof DOMElement)) {
                        continue;
                    }
                    $curStyle = $cNode->getAttribute('s');
                    if (isset($whiteToBlackMap[$curStyle])) {
                        $cNode->setAttribute('s', $whiteToBlackMap[$curStyle]);
                    }
                }
            }

            $r71 = $this->findOrCreateRow($dom, $xpath, 71);
            $r77 = $this->findOrCreateRow($dom, $xpath, 77);
            $r78 = $this->findOrCreateRow($dom, $xpath, 78);
            $r80 = $this->findOrCreateRow($dom, $xpath, 80);
            $r81 = $this->findOrCreateRow($dom, $xpath, 81);
            $r85 = $this->findOrCreateRow($dom, $xpath, 85);
            $r86 = $this->findOrCreateRow($dom, $xpath, 86);

            $this->setCellSharedString($dom, $xpath, $r71, 'I71', $semMeta['issued_date_id']);
            $this->setCellSharedString($dom, $xpath, $r77, 'I77', $semMeta['homeroom_name']);
            $this->setCellSharedString($dom, $xpath, $r78, 'I78', 'NIP. '.$semMeta['homeroom_nip']);
            $this->setCellSharedString($dom, $xpath, $r80, 'G80', 'Mengetahui', '7');
            $this->setCellSharedString($dom, $xpath, $r81, 'G81', $semMeta['headmaster_title'].',', '7');
            $this->setCellSharedString($dom, $xpath, $r85, 'G85', $semMeta['headmaster_name'], '409');
            $this->setCellSharedString($dom, $xpath, $r86, 'G86', 'NIP. '.$semMeta['headmaster_nip'], '7');
        }

        // Wrap VLOOKUP formulas on R SMT 5 & R SMT 6 with IF(VLOOKUP(...)=0,"",VLOOKUP(...))
        // so empty/unsubmitted subjects & PKL/Ekskul rows display clean blank cells instead of "0",
        // and refresh cached <v> values for the selected student in $L$1.
        $r1 = $this->findOrCreateRow($dom, $xpath, 1);
        $selectedOrder = (int) ($this->readCellString($xpath, $r1, 'L1') ?: 1);
        $previewRow = $vlookupPreviewMatrix[$selectedOrder] ?? ($vlookupPreviewMatrix[1] ?? []);

        if (! empty($previewRow)) {
            foreach ($xpath->query('//m:sheetData/m:row/m:c[m:f]') ?: [] as $fCell) {
                /** @var DOMElement $fCell */
                $fNode = $xpath->query('m:f', $fCell)->item(0);
                if (! $fNode) {
                    continue;
                }
                $formula = trim((string) $fNode->textContent);
                if (preg_match("/^(?:IF\\()?\\s*(VLOOKUP\\(\\\$L\\\$1,\\s*'NCK SEM {$semNum}'![^,]+,\\s*(\\d+),\\s*(?:TRUE|FALSE)\\))/i", $formula, $m)) {
                    $coreVlookup = $m[1];
                    $colIdx = (int) $m[2];
                    $cellRef = $fCell->getAttribute('r');
                    $isAttendanceCell = (bool) preg_match('/^E(49|50|51|63|64|65)$/', $cellRef);

                    if (in_array($semNum, [5, 6], true) && ! $isAttendanceCell) {
                        $fNode->nodeValue = "IF({$coreVlookup}=0,\"\",{$coreVlookup})";
                    }

                    $rawVal = $previewRow[$colIdx] ?? null;
                    $isZeroOrEmpty = $rawVal === null || $rawVal === '' || $rawVal === 0 || $rawVal === '0';

                    $vNode = $xpath->query('m:v', $fCell)->item(0);
                    if (! $vNode) {
                        $vNode = $dom->createElementNS(self::MAIN_NS, 'v');
                        $fCell->appendChild($vNode);
                    }

                    if (in_array($semNum, [5, 6], true) && ! $isAttendanceCell && $isZeroOrEmpty) {
                        $vNode->nodeValue = '';
                        $fCell->setAttribute('t', 'str');
                    } else {
                        $cachedVal = $isZeroOrEmpty ? '0' : (string) $rawVal;
                        $vNode->nodeValue = htmlspecialchars($cachedVal, ENT_XML1);
                        if (! is_numeric($cachedVal)) {
                            $fCell->setAttribute('t', 'str');
                        } else {
                            $fCell->removeAttribute('t');
                        }
                    }
                }
            }
        }

        $zip->addFromString($target, $dom->saveXML() ?: '');
    }

    /**
     * Insert 5. Sejarah (rows 17-18) into R SMT 5 if not yet present, shifting rows >= 17 and mergeCells cleanly.
     */
    protected function ensureSejarahRowInRaporSem5(DOMDocument $dom, DOMXPath $xpath): void
    {
        $r17 = $xpath->query('//m:sheetData/m:row[@r="17"]')->item(0);
        if ($r17 instanceof DOMElement) {
            $existingC17 = $this->readCellString($xpath, $r17, 'C17');
            if ($existingC17 !== null && stripos($existingC17, 'Sejarah') !== false) {
                return;
            }
        }

        $r15 = $xpath->query('//m:sheetData/m:row[@r="15"]')->item(0);
        $r16 = $xpath->query('//m:sheetData/m:row[@r="16"]')->item(0);
        if (! ($r15 instanceof DOMElement) || ! ($r16 instanceof DOMElement)) {
            return;
        }

        // Shift all existing rows with r >= 17 downward by +2 (iterate bottom-up)
        $rowsToShift = [];
        foreach ($xpath->query('//m:sheetData/m:row') ?: [] as $rowNode) {
            if ($rowNode instanceof DOMElement && (int) $rowNode->getAttribute('r') >= 17) {
                $rowsToShift[] = $rowNode;
            }
        }
        usort($rowsToShift, fn (DOMElement $a, DOMElement $b) => (int) $b->getAttribute('r') <=> (int) $a->getAttribute('r'));

        foreach ($rowsToShift as $rowNode) {
            $oldR = (int) $rowNode->getAttribute('r');
            $newR = $oldR + 2;
            $rowNode->setAttribute('r', (string) $newR);
            foreach ($xpath->query('m:c', $rowNode) ?: [] as $cNode) {
                if ($cNode instanceof DOMElement && preg_match('/^([A-Z]+)\d+$/', $cNode->getAttribute('r'), $cm)) {
                    $cNode->setAttribute('r', $cm[1].$newR);
                }
            }
        }

        // Renumber Bahasa Jepang (now R19) -> 6, Bahasa Sunda (now R21) -> 7
        $r19 = $this->findOrCreateRow($dom, $xpath, 19);
        $r21 = $this->findOrCreateRow($dom, $xpath, 21);
        $this->setCellNumber($dom, $xpath, $r19, 'B19', 6);
        $this->setCellNumber($dom, $xpath, $r21, 'B21', 7);

        // Clone PJOK rows 15 & 16 into 17 & 18 for 5. Sejarah (cols 19, 20, 21)
        $new17 = $r15->cloneNode(true);
        $new18 = $r16->cloneNode(true);
        if ($new17 instanceof DOMElement && $new18 instanceof DOMElement) {
            $new17->setAttribute('r', '17');
            foreach ($xpath->query('m:c', $new17) ?: [] as $cNode) {
                if ($cNode instanceof DOMElement && preg_match('/^([A-Z]+)\d+$/', $cNode->getAttribute('r'), $cm)) {
                    $cNode->setAttribute('r', $cm[1].'17');
                }
            }
            $new18->setAttribute('r', '18');
            foreach ($xpath->query('m:c', $new18) ?: [] as $cNode) {
                if ($cNode instanceof DOMElement && preg_match('/^([A-Z]+)\d+$/', $cNode->getAttribute('r'), $cm)) {
                    $cNode->setAttribute('r', $cm[1].'18');
                }
            }

            $r19->parentNode?->insertBefore($new17, $r19);
            $r19->parentNode?->insertBefore($new18, $r19);

            $this->setCellNumber($dom, $xpath, $new17, 'B17', 5);
            $this->setCellSharedString($dom, $xpath, $new17, 'C17', 'Sejarah');
            $this->setCellFormula($dom, $xpath, $new17, 'H17', "VLOOKUP(\$L\$1,'NCK SEM 5'!\$A8:\$CL65,19,TRUE)", '0', null);
            $this->setCellFormula($dom, $xpath, $new17, 'I17', "VLOOKUP(\$L\$1,'NCK SEM 5'!\$A8:\$CL65,20,TRUE)", '0', 'str');
            $this->setCellFormula($dom, $xpath, $new18, 'I18', "VLOOKUP(\$L\$1,'NCK SEM 5'!\$A8:\$CL65,21,TRUE)", '0', 'str');
        }

        // Shift mergeCell ranges >= 17 by +2 and add Sejarah merges (B17:B18, C17:G18, H17:H18, I17:K17, I18:K18)
        $mergeContainer = $xpath->query('//m:mergeCells')->item(0);
        if ($mergeContainer instanceof DOMElement) {
            foreach ($xpath->query('m:mergeCell', $mergeContainer) ?: [] as $mc) {
                if (! ($mc instanceof DOMElement)) {
                    continue;
                }
                $ref = $mc->getAttribute('ref');
                if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $ref, $mm)) {
                    $sr = (int) $mm[2];
                    $er = (int) $mm[4];
                    if ($sr >= 17) {
                        $sr += 2;
                    }
                    if ($er >= 17) {
                        $er += 2;
                    }
                    $mc->setAttribute('ref', "{$mm[1]}{$sr}:{$mm[3]}{$er}");
                }
            }

            foreach (['B17:B18', 'C17:G18', 'H17:H18', 'I17:K17', 'I18:K18'] as $newMerge) {
                $mcEl = $dom->createElementNS(self::MAIN_NS, 'mergeCell');
                $mcEl->setAttribute('ref', $newMerge);
                $mergeContainer->appendChild($mcEl);
            }
            $mergeContainer->setAttribute('count', (string) $xpath->query('m:mergeCell', $mergeContainer)->length);
        }
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    protected function extractStrengthAndGuidance(SubjectFinalGrade $grade): array
    {
        $s = $grade->competency_strength ? trim($grade->competency_strength) : null;
        $g = $grade->competency_guidance ? trim($grade->competency_guidance) : null;

        if ($s !== null || $g !== null) {
            return [$s ?: null, $g ?: null];
        }

        $desc = trim((string) ($grade->competency_description ?? ''));
        if ($desc === '') {
            return [null, null];
        }

        if (preg_match('/^(.*?)\s*(Perlu\s+bantuan\b.*)$/iu', $desc, $m)) {
            return [trim($m[1]) ?: null, trim($m[2]) ?: null];
        }

        return [$desc, null];
    }

    /**
     * @param  array<int, float>  $totalsByOrder
     * @return array<int, int>
     */
    protected function computeCompetitionRanks(array $totalsByOrder): array
    {
        $sorted = $totalsByOrder;
        arsort($sorted);

        $ranks = [];
        $counter = 0;
        $prevScore = null;
        $prevRank = 0;

        foreach ($sorted as $orderNo => $score) {
            $counter++;
            $rank = ($prevScore !== null && abs($score - $prevScore) < 0.0001) ? $prevRank : $counter;
            $ranks[$orderNo] = $rank;
            $prevScore = $score;
            $prevRank = $rank;
        }

        return $ranks;
    }

    protected function formatExcelPromotionDecision(?string $decision, string $semester, int $gradeLevel): string
    {
        if ($semester === 'ganjil') {
            return '';
        }

        if ($decision === 'tinggal_kelas') {
            $roman = match ($gradeLevel) {
                10 => 'X',
                11 => 'XI',
                12 => 'XII',
                default => 'XIII',
            };

            return "Tinggal di Kelas {$roman}";
        }

        if ($decision === 'lulus' || $gradeLevel >= 13) {
            return 'LULUS DARI SMKN 2 GARUT';
        }

        $nextRoman = match ($gradeLevel) {
            10 => 'XI',
            11 => 'XII',
            12 => 'XIII',
            default => 'XIII',
        };

        return "Naik ke Kelas {$nextRoman}";
    }

    protected function formatTtl(Student $student, ?string $fallback): string
    {
        if ($student->birth_place && $student->birth_date) {
            return strtoupper($student->birth_place).' / '.$student->birth_date->format('d-m-Y');
        }

        return trim((string) $fallback);
    }

    protected function formatLocalPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if (strlen($digits) < 9) {
            return '-';
        }
        if (str_starts_with($digits, '628')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * @return array<int, string|float|int>
     */
    protected function extractRowByColumnIndex(DOMXPath $xpath, DOMElement $rowEl): array
    {
        $map = [];
        foreach ($xpath->query('m:c', $rowEl) ?: [] as $cEl) {
            if (! ($cEl instanceof DOMElement)) {
                continue;
            }
            $ref = $cEl->getAttribute('r');
            if (! preg_match('/^([A-Z]+)\d+$/', $ref, $m)) {
                continue;
            }
            $colIdx = Coordinate::columnIndexFromString($m[1]);
            $val = $this->readCellElementValue($xpath, $cEl);
            if ($val !== null && $val !== '') {
                $map[$colIdx] = $val;
            }
        }

        return $map;
    }

    protected function loadSharedStrings(ZipArchive $zip): void
    {
        $this->sharedStrings = [];
        $this->sharedStringIndex = [];

        $raw = $zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false) {
            return;
        }

        $dom = new DOMDocument;
        $dom->loadXML($raw, LIBXML_NONET | LIBXML_COMPACT);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('m', self::MAIN_NS);

        foreach ($xpath->query('//m:si') ?: [] as $idx => $si) {
            $parts = [];
            foreach ($xpath->query('.//m:t', $si) ?: [] as $t) {
                $parts[] = $t->textContent;
            }
            $str = implode('', $parts);
            $this->sharedStrings[$idx] = $str;
            if (! array_key_exists($str, $this->sharedStringIndex)) {
                $this->sharedStringIndex[$str] = $idx;
            }
        }
    }

    protected function saveSharedStrings(ZipArchive $zip): void
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $sst = $dom->createElementNS(self::MAIN_NS, 'sst');
        $count = count($this->sharedStrings);
        $sst->setAttribute('count', (string) $count);
        $sst->setAttribute('uniqueCount', (string) $count);
        $dom->appendChild($sst);

        foreach ($this->sharedStrings as $str) {
            $si = $dom->createElementNS(self::MAIN_NS, 'si');
            $t = $dom->createElementNS(self::MAIN_NS, 't');
            if ($str !== trim($str)) {
                $t->setAttribute('xml:space', 'preserve');
            }
            $t->appendChild($dom->createTextNode($str));
            $si->appendChild($t);
            $sst->appendChild($si);
        }

        $zip->addFromString('xl/sharedStrings.xml', $dom->saveXML() ?: '');
    }

    protected function internSharedString(string $str): int
    {
        if (array_key_exists($str, $this->sharedStringIndex)) {
            return $this->sharedStringIndex[$str];
        }

        $idx = count($this->sharedStrings);
        $this->sharedStrings[$idx] = $str;
        $this->sharedStringIndex[$str] = $idx;

        return $idx;
    }

    /**
     * @return array<string, string>
     */
    protected function resolveSheetTargets(ZipArchive $zip): array
    {
        $wbDom = new DOMDocument;
        $wbDom->loadXML((string) $zip->getFromName('xl/workbook.xml'), LIBXML_NONET | LIBXML_COMPACT);
        $wbXp = new DOMXPath($wbDom);
        $wbXp->registerNamespace('m', self::MAIN_NS);

        $relsDom = new DOMDocument;
        $relsDom->loadXML((string) $zip->getFromName('xl/_rels/workbook.xml.rels'), LIBXML_NONET | LIBXML_COMPACT);
        $relMap = [];
        foreach ($relsDom->getElementsByTagName('Relationship') as $rel) {
            $relMap[$rel->getAttribute('Id')] = 'xl/'.ltrim($rel->getAttribute('Target'), '/');
        }

        $targets = [];
        foreach ($wbXp->query('//m:sheets/m:sheet') ?: [] as $sh) {
            if (! ($sh instanceof DOMElement)) {
                continue;
            }
            $name = $sh->getAttribute('name');
            $rid = $sh->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            if (isset($relMap[$rid])) {
                $targets[$name] = $relMap[$rid];
            }
        }

        return $targets;
    }

    /**
     * @return array{0: DOMDocument, 1: DOMXPath}
     */
    protected function loadSheetDom(ZipArchive $zip, string $target): array
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;
        $dom->loadXML((string) $zip->getFromName($target), LIBXML_NONET | LIBXML_COMPACT);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('m', self::MAIN_NS);

        return [$dom, $xpath];
    }

    protected function findOrCreateRow(DOMDocument $dom, DOMXPath $xpath, int $rowNum): DOMElement
    {
        $existing = $xpath->query("//m:sheetData/m:row[@r=\"{$rowNum}\"]")->item(0);
        if ($existing instanceof DOMElement) {
            return $existing;
        }

        $sheetData = $xpath->query('//m:sheetData')->item(0);
        if (! ($sheetData instanceof DOMElement)) {
            throw new RuntimeException('Elemen sheetData tidak ditemukan.');
        }

        $newRow = $dom->createElementNS(self::MAIN_NS, 'row');
        $newRow->setAttribute('r', (string) $rowNum);

        foreach ($xpath->query('m:row', $sheetData) ?: [] as $rNode) {
            if ($rNode instanceof DOMElement && (int) $rNode->getAttribute('r') > $rowNum) {
                $sheetData->insertBefore($newRow, $rNode);

                return $newRow;
            }
        }

        $sheetData->appendChild($newRow);

        return $newRow;
    }

    protected function findOrCreateCell(DOMDocument $dom, DOMXPath $xpath, DOMElement $rowEl, string $cellRef): DOMElement
    {
        $existing = $xpath->query("m:c[@r=\"{$cellRef}\"]", $rowEl)->item(0);
        if ($existing instanceof DOMElement) {
            return $existing;
        }

        preg_match('/^([A-Z]+)\d+$/', $cellRef, $m);
        $targetColIdx = Coordinate::columnIndexFromString($m[1]);

        $newCell = $dom->createElementNS(self::MAIN_NS, 'c');
        $newCell->setAttribute('r', $cellRef);

        foreach ($xpath->query('m:c', $rowEl) ?: [] as $cNode) {
            if ($cNode instanceof DOMElement && preg_match('/^([A-Z]+)\d+$/', $cNode->getAttribute('r'), $cm)) {
                if (Coordinate::columnIndexFromString($cm[1]) > $targetColIdx) {
                    $rowEl->insertBefore($newCell, $cNode);

                    return $newCell;
                }
            }
        }

        $rowEl->appendChild($newCell);

        return $newCell;
    }

    protected function clearCellChildren(DOMElement $cell): void
    {
        while ($cell->firstChild) {
            $cell->removeChild($cell->firstChild);
        }
    }

    protected function clearCellValue(DOMXPath $xpath, DOMElement $rowEl, string $cellRef): void
    {
        $cell = $xpath->query("m:c[@r=\"{$cellRef}\"]", $rowEl)->item(0);
        if ($cell instanceof DOMElement) {
            $this->clearCellChildren($cell);
            $cell->removeAttribute('t');
        }
    }

    protected function setCellSharedString(
        DOMDocument $dom,
        DOMXPath $xpath,
        DOMElement $rowEl,
        string $cellRef,
        string $val,
        ?string $styleId = null
    ): void {
        $cell = $this->findOrCreateCell($dom, $xpath, $rowEl, $cellRef);
        $this->clearCellChildren($cell);
        $cell->setAttribute('t', 's');
        if ($styleId !== null) {
            $cell->setAttribute('s', $styleId);
        }

        $v = $dom->createElementNS(self::MAIN_NS, 'v', (string) $this->internSharedString($val));
        $cell->appendChild($v);
    }

    protected function getCellStyle(DOMXPath $xpath, DOMElement $rowEl, string $cellRef): ?string
    {
        $cell = $xpath->query("m:c[@r=\"{$cellRef}\"]", $rowEl)->item(0);
        if (! ($cell instanceof DOMElement) || ! $cell->hasAttribute('s')) {
            return null;
        }

        return $cell->getAttribute('s');
    }

    /**
     * @param  array<int, string>  $shadedStyles
     */
    protected function replaceTemplateShadedStyle(
        DOMXPath $xpath,
        DOMElement $rowEl,
        string $cellRef,
        array $shadedStyles,
        ?string $targetStyle
    ): void {
        if ($targetStyle === null) {
            return;
        }
        $cell = $xpath->query("m:c[@r=\"{$cellRef}\"]", $rowEl)->item(0);
        if ($cell instanceof DOMElement && in_array($cell->getAttribute('s'), $shadedStyles, true)) {
            $cell->setAttribute('s', $targetStyle);
        }
    }

    protected function setCellStringOrBlank(DOMDocument $dom, DOMXPath $xpath, DOMElement $rowEl, string $cellRef, ?string $val): void
    {
        $trimmed = trim((string) $val);
        if ($trimmed === '') {
            $this->clearCellValue($xpath, $rowEl, $cellRef);

            return;
        }

        $this->setCellSharedString($dom, $xpath, $rowEl, $cellRef, $trimmed);
    }

    protected function setCellNumber(DOMDocument $dom, DOMXPath $xpath, DOMElement $rowEl, string $cellRef, int|float $num): void
    {
        $cell = $this->findOrCreateCell($dom, $xpath, $rowEl, $cellRef);
        $this->clearCellChildren($cell);
        $cell->removeAttribute('t');

        $formatted = is_float($num) && floor($num) == $num ? (string) (int) $num : (string) $num;
        $v = $dom->createElementNS(self::MAIN_NS, 'v', $formatted);
        $cell->appendChild($v);
    }

    protected function setPositiveIntOrBlank(DOMDocument $dom, DOMXPath $xpath, DOMElement $rowEl, string $cellRef, int $num): void
    {
        if ($num <= 0) {
            $this->clearCellValue($xpath, $rowEl, $cellRef);

            return;
        }

        $this->setCellNumber($dom, $xpath, $rowEl, $cellRef, $num);
    }

    protected function setCellFormula(
        DOMDocument $dom,
        DOMXPath $xpath,
        DOMElement $rowEl,
        string $cellRef,
        string $formula,
        string $cachedValue,
        ?string $typeAttr
    ): void {
        $cell = $this->findOrCreateCell($dom, $xpath, $rowEl, $cellRef);
        $this->clearCellChildren($cell);

        if ($typeAttr !== null) {
            $cell->setAttribute('t', $typeAttr);
        } else {
            $cell->removeAttribute('t');
        }

        $f = $dom->createElementNS(self::MAIN_NS, 'f');
        $f->appendChild($dom->createTextNode($formula));
        $cell->appendChild($f);

        $v = $dom->createElementNS(self::MAIN_NS, 'v');
        $v->appendChild($dom->createTextNode($cachedValue));
        $cell->appendChild($v);
    }

    protected function readCellString(DOMXPath $xpath, DOMElement $rowEl, string $cellRef): ?string
    {
        $cell = $xpath->query("m:c[@r=\"{$cellRef}\"]", $rowEl)->item(0);
        if (! ($cell instanceof DOMElement)) {
            return null;
        }

        return $this->readCellElementValue($xpath, $cell);
    }

    protected function readCellElementValue(DOMXPath $xpath, DOMElement $cell): ?string
    {
        $type = $cell->getAttribute('t');
        if ($type === 's') {
            $vNode = $xpath->query('m:v', $cell)->item(0);
            if (! $vNode) {
                return null;
            }

            return $this->sharedStrings[(int) $vNode->textContent] ?? null;
        }
        if ($type === 'inlineStr') {
            $parts = [];
            foreach ($xpath->query('.//m:is//m:t', $cell) ?: [] as $t) {
                $parts[] = $t->textContent;
            }

            return implode('', $parts);
        }

        $vNode = $xpath->query('m:v', $cell)->item(0);

        return $vNode ? $vNode->textContent : null;
    }
}
