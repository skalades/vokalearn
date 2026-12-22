<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\Major;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Spreadsheet\XlsxSheetReader;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use ZipArchive;

class RaportLegerImportService
{
    /**
     * Canonical mapping of the 18 subject slots in NCK SEM 1..6.
     *
     * @var array<int, array{col: string, desc1: string, desc2: string, category: string, code_prefix: string}>
     */
    protected const SUBJECT_SLOTS = [
        ['col' => 'G', 'desc1' => 'H', 'desc2' => 'I', 'category' => 'umum', 'code_prefix' => 'UMM-PAI'],
        ['col' => 'J', 'desc1' => 'K', 'desc2' => 'L', 'category' => 'umum', 'code_prefix' => 'UMM-PKN'],
        ['col' => 'M', 'desc1' => 'N', 'desc2' => 'O', 'category' => 'umum', 'code_prefix' => 'UMM-BIND'],
        ['col' => 'P', 'desc1' => 'Q', 'desc2' => 'R', 'category' => 'umum', 'code_prefix' => 'UMM-PJOK'],
        ['col' => 'S', 'desc1' => 'T', 'desc2' => 'U', 'category' => 'umum', 'code_prefix' => 'UMM-SEJ'],
        ['col' => 'V', 'desc1' => 'W', 'desc2' => 'X', 'category' => 'umum', 'code_prefix' => 'UMM-SBD'],
        ['col' => 'Y', 'desc1' => 'Z', 'desc2' => 'AA', 'category' => 'umum', 'code_prefix' => 'UMM-BASING'],
        ['col' => 'AB', 'desc1' => 'AC', 'desc2' => 'AD', 'category' => 'umum', 'code_prefix' => 'UMM-BSUN'],
        ['col' => 'AE', 'desc1' => 'AF', 'desc2' => 'AG', 'category' => 'umum', 'code_prefix' => 'UMM-MULOK2'],
        ['col' => 'AH', 'desc1' => 'AI', 'desc2' => 'AJ', 'category' => 'kejuruan', 'code_prefix' => 'KEJ-MTK'],
        ['col' => 'AK', 'desc1' => 'AL', 'desc2' => 'AM', 'category' => 'kejuruan', 'code_prefix' => 'KEJ-BING'],
        ['col' => 'AN', 'desc1' => 'AO', 'desc2' => 'AP', 'category' => 'kejuruan', 'code_prefix' => 'KEJ-INF'],
        ['col' => 'AQ', 'desc1' => 'AR', 'desc2' => 'AS', 'category' => 'kejuruan', 'code_prefix' => 'KEJ-IPAS'],
        ['col' => 'AT', 'desc1' => 'AU', 'desc2' => 'AV', 'category' => 'kejuruan', 'code_prefix' => 'GP-DDPK'],
        ['col' => 'AW', 'desc1' => 'AX', 'desc2' => 'AY', 'category' => 'kejuruan', 'code_prefix' => 'GP-KK'],
        ['col' => 'AZ', 'desc1' => 'BA', 'desc2' => 'BB', 'category' => 'kejuruan', 'code_prefix' => 'GP-PKK'],
        ['col' => 'BC', 'desc1' => 'BD', 'desc2' => 'BE', 'category' => 'kejuruan', 'code_prefix' => 'GP-PKL'],
        ['col' => 'BF', 'desc1' => 'BG', 'desc2' => 'BH', 'category' => 'kejuruan', 'code_prefix' => 'GP-MPP'],
    ];

    public function __construct(protected AuditService $audit) {}

    /**
     * Parse and clean a RAPORT FINAL.xlsx workbook into structured, anomaly-free arrays
     * without touching the database yet (used by both DB importer and Clean Excel Backup exporter).
     *
     * @param  array<int, array{academic_year: string, semester: string, grade_level: int, class_name: string, homeroom_name?: string, homeroom_nip?: string}>|null  $semesterMap
     * @return array{
     *   students: array<int, array<string, mixed>>,
     *   skipped_students: array<int, string>,
     *   semesters: array<int, array<string, mixed>>,
     *   cleaning_notes: array<int, string>
     * }
     */
    public function parseAndCleanWorkbook(string $filePath, ?array $semesterMap = null): array
    {
        $sheetsMap = $this->loadWorkbookSheetsAsMaps($filePath);

        $cleaningNotes = [];
        $students = [];
        $skippedStudents = [];

        if (isset($sheetsMap['DATA SISWA'])) {
            [$students, $skippedStudents] = $this->extractCleanStudents($sheetsMap['DATA SISWA'], $cleaningNotes);
        }

        $defaultSemesterMap = $semesterMap ?? [
            1 => [
                'academic_year' => '2023/2024',
                'semester' => 'ganjil',
                'grade_level' => 10,
                'class_name' => 'X GP 1',
                'homeroom_name' => 'Anang Safari, M.Pd.',
                'homeroom_nip' => '197112152006041009',
                'headmaster_title' => 'Kepala Sekolah',
                'headmaster_name' => 'Drs. H. Dadang Johar Arifin, MM.',
                'headmaster_nip' => '196411031993031004',
                'issued_place' => 'Garut',
                'issued_date' => '2023-12-22',
            ],
            2 => [
                'academic_year' => '2023/2024',
                'semester' => 'genap',
                'grade_level' => 10,
                'class_name' => 'X GP 1',
                'homeroom_name' => 'Anang Safari, M.Pd.',
                'homeroom_nip' => '197112152006041009',
                'headmaster_title' => 'Kepala Sekolah',
                'headmaster_name' => 'Drs. H. Dadang Johar Arifin, MM.',
                'headmaster_nip' => '196411031993031004',
                'issued_place' => 'Garut',
                'issued_date' => '2024-06-23',
            ],
            3 => [
                'academic_year' => '2024/2025',
                'semester' => 'ganjil',
                'grade_level' => 11,
                'class_name' => 'XI GP 1',
                'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
                'homeroom_nip' => null,
                'headmaster_title' => 'Plt Kepala Sekolah',
                'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
                'headmaster_nip' => '197010091997021002',
                'issued_place' => 'Garut',
                'issued_date' => '2024-12-20',
            ],
            4 => [
                'academic_year' => '2024/2025',
                'semester' => 'genap',
                'grade_level' => 11,
                'class_name' => 'XI GP 1',
                'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
                'homeroom_nip' => null,
                'headmaster_title' => 'Plt Kepala Sekolah',
                'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
                'headmaster_nip' => '197010091997021002',
                'issued_place' => 'Garut',
                'issued_date' => '2025-06-26',
            ],
            5 => [
                'academic_year' => '2025/2026',
                'semester' => 'ganjil',
                'grade_level' => 12,
                'class_name' => 'XII GP 1',
                'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
                'homeroom_nip' => '199402122025211138',
                'headmaster_title' => 'Plt Kepala Sekolah',
                'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
                'headmaster_nip' => '197010091997021002',
                'issued_place' => 'Garut',
                'issued_date' => '2025-12-22',
            ],
            6 => [
                'academic_year' => '2025/2026',
                'semester' => 'genap',
                'grade_level' => 12,
                'class_name' => 'XII GP 1',
                'homeroom_name' => 'Herdi Pebryana Putra, S.T.',
                'homeroom_nip' => '199402122025211138',
                'headmaster_title' => 'Plt Kepala Sekolah',
                'headmaster_name' => 'Nur Al Purkon, S.Pd. M.Si.',
                'headmaster_nip' => '197010091997021002',
                'issued_place' => 'Garut',
                'issued_date' => '2026-06-26',
            ],
        ];

        $validStudentsByRow = collect($students)->keyBy('nck_row');
        $semesters = [];

        foreach ($sheetsMap as $sheetName => $sheetCells) {
            if (! preg_match('/^NCK\s+SEM\s+(\d+)$/i', trim($sheetName), $m)) {
                continue;
            }
            $semNum = (int) $m[1];

            if ($this->isTemplateDummySemesterSheet($sheetCells, $semNum, $cleaningNotes)) {
                continue;
            }

            $meta = $defaultSemesterMap[$semNum] ?? $this->inferSemesterMeta($semNum);
            $rSheet = $sheetsMap["R SMT {$semNum}"] ?? null;
            if ($rSheet) {
                $meta = $this->enrichSemesterMetaFromRaporSheet($rSheet, $meta);
            }
            $semesters[$semNum] = $this->extractCleanSemester($sheetCells, $semNum, $meta, $validStudentsByRow, $cleaningNotes);
        }

        if (isset($sheetsMap['TRANSKRIP'])) {
            $cleaningNotes[] = "Sheet tersembunyi 'TRANSKRIP' diabaikan karena seluruh rumus berisi #REF! (sisa template K13 tahun 2019).";
        }

        return [
            'students' => $students,
            'skipped_students' => $skippedStudents,
            'semesters' => $semesters,
            'cleaning_notes' => array_values(array_unique($cleaningNotes)),
        ];
    }

    /**
     * Load workbook sheets into `[sheetName => [rowInt => [colLetters => scalarValue]]]`.
     * Uses native ZipArchive + SimpleXML for `.xlsx` (fast, zero evaluation errors on broken external links,
     * and works reliably under OneDrive Windows ACLs), falling back to PhpSpreadsheet for `.xls`.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function loadWorkbookSheetsAsMaps(string $filePath): array
    {
        return app(XlsxSheetReader::class)->loadAsSheetMap($filePath);
    }

    /**
     * Persist cleaned workbook data into VokaLearn database inside transactions.
     *
     * @return array<string, mixed>
     */
    public function importToDatabase(
        string $filePath,
        School $school,
        ?Major $major = null,
        ?int $actorId = null,
        ?array $semesterMap = null
    ): array {
        $parsed = $this->parseAndCleanWorkbook($filePath, $semesterMap);
        $hashedDefaultPassword = null;

        $stats = [
            'students_created' => 0,
            'students_updated' => 0,
            'students_skipped' => count($parsed['skipped_students']),
            'subjects_synced' => 0,
            'grades_imported' => 0,
            'report_cards_imported' => 0,
            'semesters_imported' => array_keys($parsed['semesters']),
            'cleaning_notes' => $parsed['cleaning_notes'],
        ];

        DB::transaction(function () use ($parsed, $school, $major, $actorId, &$stats, &$hashedDefaultPassword) {
            $targetMajor = $major ?? Major::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('code', 'GP')
                ->first();

            if (! $targetMajor) {
                $targetMajor = Major::create([
                    'school_id' => $school->id,
                    'code' => 'GP',
                    'name' => 'Geologi Pertambangan',
                    'program_duration_years' => 4,
                ]);
            }

            $defaultTeacher = $this->resolveDefaultSubjectTeacher($school);

            // Track which students remain active in latest imported semester (Sem 4 / XI GP 1)
            $latestSemNum = ! empty($parsed['semesters']) ? max(array_keys($parsed['semesters'])) : null;
            $activeNisnsInLatest = [];
            if ($latestSemNum !== null) {
                foreach ($parsed['semesters'][$latestSemNum]['records'] as $rec) {
                    if (count($rec['grades']) >= 1) {
                        $activeNisnsInLatest[$rec['nisn']] = true;
                    }
                }
            }

            $studentModelsByNisn = [];
            $defaultClassX = $this->resolveOrCreateClass($school, $targetMajor, 10, 'X GP 1', null);
            $latestClass = $latestSemNum !== null
                ? $this->resolveOrCreateClass(
                    $school,
                    $targetMajor,
                    (int) $parsed['semesters'][$latestSemNum]['meta']['grade_level'],
                    (string) $parsed['semesters'][$latestSemNum]['meta']['class_name'],
                    null
                )
                : $defaultClassX;

            foreach ($parsed['students'] as $stData) {
                $nisn = $stData['nisn'];
                $existingStudent = Student::withoutGlobalScopes()->where('nisn', $nisn)->first();
                if ($existingStudent && (int) $existingStudent->school_id !== (int) $school->id) {
                    $stats['students_skipped']++;
                    $stats['cleaning_notes'][] = "Siswa NISN {$nisn} ({$stData['name']}) dilewati karena sudah terdaftar di sekolah lain.";

                    continue;
                }

                $isStillActiveInLatest = $latestSemNum === null || isset($activeNisnsInLatest[$nisn]);
                $studentStatus = $isStillActiveInLatest ? 'aktif' : 'keluar';
                $currentClassId = $isStillActiveInLatest ? $latestClass->id : null;

                $parentId = $this->resolveOrCreateParentUser($school, $stData, $existingStudent, $hashedDefaultPassword);

                if ($existingStudent) {
                    $existingStudent->user?->update([
                        'name' => $stData['name'],
                        'is_active' => $studentStatus === 'aktif',
                    ]);
                    $existingStudent->update(array_merge(
                        $this->studentBiodataAttributes($stData),
                        [
                            'major_id' => $targetMajor->id,
                            'current_class_id' => $isStillActiveInLatest ? $currentClassId : null,
                            'parent_user_id' => $parentId ?? $existingStudent->parent_user_id,
                            'status' => $studentStatus,
                        ]
                    ));
                    $studentModelsByNisn[$nisn] = $existingStudent;
                    $stats['students_updated']++;
                } else {
                    if ($studentStatus === 'aktif' && $school->max_students > 0) {
                        $activeCount = Student::withoutGlobalScopes()
                            ->where('school_id', $school->id)
                            ->where('status', 'aktif')
                            ->count();
                        if ($activeCount >= $school->max_students) {
                            $stats['students_skipped']++;
                            $stats['cleaning_notes'][] = "Siswa NISN {$nisn} ({$stData['name']}) dilewati karena kuota maksimal siswa aktif sekolah ({$school->max_students}) telah penuh.";

                            continue;
                        }
                    }

                    $domain = $this->schoolEmailDomain($school);
                    $email = "{$nisn}@siswa.{$domain}";
                    if (User::where('email', $email)->exists()) {
                        $email = "{$nisn}.".strtolower(Str::random(4))."@siswa.{$domain}";
                    }

                    $hashedDefaultPassword ??= Hash::make('password');
                    $user = User::create([
                        'school_id' => $school->id,
                        'name' => $stData['name'],
                        'email' => $email,
                        'password' => $hashedDefaultPassword,
                        'role' => 'siswa',
                        'phone_wa' => $stData['phone'],
                        'is_active' => $studentStatus === 'aktif',
                    ]);

                    $studentModelsByNisn[$nisn] = Student::create(array_merge(
                        $this->studentBiodataAttributes($stData),
                        [
                            'school_id' => $school->id,
                            'user_id' => $user->id,
                            'major_id' => $targetMajor->id,
                            'current_class_id' => $currentClassId,
                            'parent_user_id' => $parentId,
                            'status' => $studentStatus,
                        ]
                    ));
                    $stats['students_created']++;
                }
            }

            $syncedSubjectIds = [];

            foreach ($parsed['semesters'] as $semNum => $semPayload) {
                $meta = $semPayload['meta'];
                $academicYear = $this->resolveOrCreateAcademicYear($school, $meta['academic_year'], $meta['semester']);
                $homeroomTeacher = ! empty($meta['homeroom_name'])
                    ? $this->resolveOrCreateHomeroomTeacher($school, $meta['homeroom_name'], $meta['homeroom_nip'] ?? null, $hashedDefaultPassword)
                    : null;

                $schoolClass = $this->resolveOrCreateClass(
                    $school,
                    $targetMajor,
                    (int) $meta['grade_level'],
                    (string) $meta['class_name'],
                    $homeroomTeacher?->id
                );

                $courseClassesBySlot = [];
                foreach ($semPayload['subjects'] as $slotKey => $subjMeta) {
                    $subject = $this->resolveOrCreateSubject(
                        $school,
                        $targetMajor,
                        (int) $meta['grade_level'],
                        $subjMeta['code'],
                        $subjMeta['name'],
                        $subjMeta['category']
                    );
                    $syncedSubjectIds[$subject->id] = true;

                    $existingCc = CourseClass::withoutGlobalScopes()
                        ->where('academic_year_id', $academicYear->id)
                        ->where('class_id', $schoolClass->id)
                        ->where('subject_id', $subject->id)
                        ->first();

                    if ($existingCc) {
                        $existingCc->update([
                            'school_id' => $school->id,
                            'teacher_id' => $existingCc->teacher_id ?: ($homeroomTeacher?->id ?? $defaultTeacher->id),
                            'weekly_jp' => $subject->default_weekly_jp,
                            'is_active' => true,
                        ]);
                        $courseClassesBySlot[$slotKey] = $existingCc;
                    } else {
                        $courseClassesBySlot[$slotKey] = CourseClass::withoutGlobalScopes()->create([
                            'school_id' => $school->id,
                            'academic_year_id' => $academicYear->id,
                            'class_id' => $schoolClass->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $homeroomTeacher?->id ?? $defaultTeacher->id,
                            'weekly_jp' => $subject->default_weekly_jp,
                            'is_active' => true,
                        ]);
                    }
                }

                foreach ($semPayload['records'] as $rec) {
                    $student = $studentModelsByNisn[$rec['nisn']] ?? Student::withoutGlobalScopes()->where('nisn', $rec['nisn'])->first();
                    if (! $student || empty($rec['grades'])) {
                        continue;
                    }

                    StudentEnrollment::withoutGlobalScopes()->updateOrCreate(
                        [
                            'academic_year_id' => $academicYear->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'school_id' => $school->id,
                            'class_id' => $schoolClass->id,
                            'status' => $rec['enrollment_status'],
                            'promoted_at' => $rec['enrollment_status'] === 'naik_kelas' ? now() : null,
                        ]
                    );

                    foreach ($rec['grades'] as $slotKey => $gData) {
                        $cc = $courseClassesBySlot[$slotKey] ?? null;
                        if (! $cc) {
                            continue;
                        }

                        SubjectFinalGrade::withoutGlobalScopes()->updateOrCreate(
                            [
                                'course_class_id' => $cc->id,
                                'academic_year_id' => $academicYear->id,
                                'student_id' => $student->id,
                            ],
                            [
                                'school_id' => $school->id,
                                'formative_score' => $gData['score'],
                                'summative_score' => $gData['score'],
                                'pts_score' => $gData['score'],
                                'pas_score' => $gData['score'],
                                'attendance_score' => 100,
                                'numeric_score' => $gData['score'],
                                'competency_strength' => $gData['strength'],
                                'competency_guidance' => $gData['guidance'],
                                'competency_description' => $gData['combined_description'],
                                'status' => 'locked',
                                'submitted_at' => now(),
                                'locked_by' => $actorId,
                                'locked_at' => now(),
                            ]
                        );
                        $stats['grades_imported']++;
                    }

                    $existingRc = ReportCard::withoutGlobalScopes()
                        ->where('academic_year_id', $academicYear->id)
                        ->where('student_id', $student->id)
                        ->first();

                    ReportCard::withoutGlobalScopes()->updateOrCreate(
                        [
                            'academic_year_id' => $academicYear->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'school_id' => $school->id,
                            'class_id' => $schoolClass->id,
                            'homeroom_teacher_id' => $homeroomTeacher?->id ?? $schoolClass->homeroom_teacher_id,
                            'headmaster_title' => $meta['headmaster_title'] ?? $existingRc?->headmaster_title ?? 'Kepala Sekolah',
                            'headmaster_name' => $meta['headmaster_name'] ?? $existingRc?->headmaster_name ?? $school->headmaster_name,
                            'headmaster_nip' => $meta['headmaster_nip'] ?? $existingRc?->headmaster_nip ?? $school->headmaster_nip,
                            'phase' => $schoolClass->phase,
                            'sick_days' => $rec['sick_days'],
                            'permission_days' => $rec['permission_days'],
                            'absent_days' => $rec['absent_days'],
                            'extracurriculars' => $rec['extracurriculars'],
                            'achievements' => $existingRc?->achievements ?? [],
                            'pkl_summary' => ! empty($rec['pkl_summary']) ? $rec['pkl_summary'] : ($existingRc?->pkl_summary ?? null),
                            'homeroom_notes' => $existingRc?->homeroom_notes ?? 'Terus tingkatkan kedisiplinan dan kompetensi kejuruan.',
                            'promotion_decision' => $rec['promotion_decision'],
                            'issued_place' => $meta['issued_place'] ?? $existingRc?->issued_place ?? 'Garut',
                            'issued_date' => $meta['issued_date'] ?? $existingRc?->issued_date?->format('Y-m-d'),
                            'verification_token' => $existingRc?->verification_token ?? Str::upper(Str::random(16)),
                            'published_at' => $existingRc?->published_at ?? now(),
                        ]
                    );
                    $stats['report_cards_imported']++;
                }
            }

            // Sync latest imported headmaster & Rapor address onto School & Kepala Sekolah user if present
            if ($latestSemNum !== null) {
                $latestMeta = $parsed['semesters'][$latestSemNum]['meta'];
                if (! empty($latestMeta['headmaster_name'])) {
                    $school->update([
                        'headmaster_name' => $latestMeta['headmaster_name'],
                        'headmaster_nip' => $latestMeta['headmaster_nip'] ?? $school->headmaster_nip,
                        'address' => $latestMeta['school_address'] ?? $school->address,
                    ]);
                    User::where('school_id', $school->id)
                        ->where('role', 'kepala-sekolah')
                        ->update(['name' => $latestMeta['headmaster_name']]);
                }
            }

            $stats['subjects_synced'] = count($syncedSubjectIds);

            $this->audit->record(
                action: 'rapor.leger_excel_imported',
                model: $school,
                newValues: [
                    'students_created' => $stats['students_created'],
                    'students_updated' => $stats['students_updated'],
                    'grades_imported' => $stats['grades_imported'],
                    'report_cards_imported' => $stats['report_cards_imported'],
                    'semesters' => $stats['semesters_imported'],
                ],
                schoolId: $school->id
            );
        });

        return $stats;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheet
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    protected function extractCleanStudents(array $sheet, array &$cleaningNotes): array
    {
        $maxRow = empty($sheet) ? 0 : max(array_keys($sheet));
        $students = [];
        $skipped = [];

        for ($r = 3; $r <= $maxRow; $r++) {
            $no = trim((string) $this->mapVal($sheet, $r, 'B'));
            $name = $this->cleanText($this->mapVal($sheet, $r, 'C'));
            $nis = $this->cleanId($this->mapVal($sheet, $r, 'D'));
            $nisn = $this->cleanNisn($this->mapVal($sheet, $r, 'E'));
            $ttlRaw = $this->cleanText($this->mapVal($sheet, $r, 'F'));
            $classRaw = $this->cleanText($this->mapVal($sheet, $r, 'N'));

            if ($name === null && $nis === null && $nisn === null) {
                continue;
            }

            if ($classRaw === null || preg_match('/^0{5,}/', (string) $nisn)) {
                $skipped[] = "Baris {$r} ({$name}, NISN {$nisn}): dilewati karena terdeteksi sebagai baris dummy/non-rombel (kelas '{$classRaw}').";
                $cleaningNotes[] = "Baris DATA SISWA ke-{$r} ('{$name}', NIS {$nis}, NISN {$nisn}) dihapus/dilewati karena bukan siswa rombel aktif.";

                continue;
            }

            if (! $nisn || ! $name) {
                $skipped[] = "Baris {$r}: Nama atau NISN kosong.";

                continue;
            }

            [$birthPlace, $birthDate] = $this->parseTtl($ttlRaw);
            $acceptedDateRaw = $this->cleanText($this->mapVal($sheet, $r, 'O'));
            $acceptedDate = $this->parseIndonesianDate($acceptedDateRaw);
            $entryYear = $acceptedDate ? (int) $acceptedDate->format('Y') : 2023;

            $lckReg = $this->cleanText($this->mapVal($sheet, $r, 'Z'));
            if (! $lckReg || str_starts_with($lckReg, '=')) {
                $suffix = $this->cleanText($this->mapVal($sheet, $r, 'AC')) ?? '/XGP/2022';
                $lckReg = $nisn.$suffix;
            }

            $students[] = [
                'order_no' => is_numeric($no) ? (int) $no : (count($students) + 1),
                'ds_row' => $r,
                'nck_row' => $r + 5,
                'name' => $name,
                'nis' => $nis ?: $nisn,
                'nisn' => $nisn,
                'ttl_raw' => $ttlRaw,
                'birth_place' => $birthPlace,
                'birth_date' => $birthDate?->format('Y-m-d'),
                'gender' => in_array(strtoupper((string) $this->cleanText($this->mapVal($sheet, $r, 'G'))), ['L', 'P'], true)
                    ? strtoupper((string) $this->cleanText($this->mapVal($sheet, $r, 'G')))
                    : null,
                'religion' => $this->cleanText($this->mapVal($sheet, $r, 'H')),
                'family_status' => $this->cleanText($this->mapVal($sheet, $r, 'I')),
                'child_order' => is_numeric($this->mapVal($sheet, $r, 'J')) ? (int) $this->mapVal($sheet, $r, 'J') : null,
                'address' => $this->cleanText($this->mapVal($sheet, $r, 'K')),
                'phone' => $this->cleanPhone($this->mapVal($sheet, $r, 'L')),
                'origin_school' => $this->cleanText($this->mapVal($sheet, $r, 'M')),
                'accepted_class_name' => $classRaw,
                'accepted_date_raw' => $acceptedDateRaw,
                'accepted_date' => $acceptedDate?->format('Y-m-d'),
                'entry_year' => $entryYear,
                'father_name' => $this->cleanPersonName($this->mapVal($sheet, $r, 'P')),
                'mother_name' => $this->cleanPersonName($this->mapVal($sheet, $r, 'Q')),
                'parent_address' => $this->cleanText($this->mapVal($sheet, $r, 'R')),
                'parent_phone_wa' => $this->cleanPhone($this->mapVal($sheet, $r, 'S')),
                'father_occupation' => $this->cleanText($this->mapVal($sheet, $r, 'T')),
                'mother_occupation' => $this->cleanText($this->mapVal($sheet, $r, 'U')),
                'guardian_name' => $this->cleanPersonName($this->mapVal($sheet, $r, 'V')),
                'guardian_address' => $this->cleanText($this->mapVal($sheet, $r, 'W')),
                'guardian_phone' => $this->cleanPhone($this->mapVal($sheet, $r, 'X')),
                'guardian_occupation' => $this->cleanText($this->mapVal($sheet, $r, 'Y')),
                'lck_register_number' => $lckReg,
            ];
        }

        return [$students, $skipped];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheet
     */
    protected function isTemplateDummySemesterSheet(array $sheet, int $semNum, array &$cleaningNotes): bool
    {
        $maxRow = empty($sheet) ? 0 : min(55, max(array_keys($sheet)));
        $dummyNarratives = 0;
        $over100Scores = 0;
        $studentsWithCompleteSet = 0;

        for ($r = 8; $r <= $maxRow; $r++) {
            $validSubjectCount = 0;
            foreach (self::SUBJECT_SLOTS as $slot) {
                $rawScore = $this->mapVal($sheet, $r, $slot['col']);
                if (is_numeric($rawScore)) {
                    $f = (float) $rawScore;
                    if ($f > 100) {
                        $over100Scores++;
                    } elseif ($f > 10) {
                        $validSubjectCount++;
                    }
                }
                foreach ([$slot['desc1'], $slot['desc2']] as $dc) {
                    $txt = strtolower(trim((string) $this->mapVal($sheet, $r, $dc)));
                    if (preg_match('/^(agama\s*\d+|pkn\s*(no\s*)?\d+|sudah|perlu|sudah menguasai|perlu bantuan dalam pengeprinan|a{4,})$/i', $txt)) {
                        $dummyNarratives++;
                    }
                }
            }
            if ($validSubjectCount >= 8) {
                $studentsWithCompleteSet++;
            }
        }

        if ($dummyNarratives >= 10 || ($over100Scores >= 5 && $studentsWithCompleteSet < 10)) {
            $cleaningNotes[] = "Sheet 'NCK SEM {$semNum}' diabaikan otomatis karena berisi data template/dummy ({$dummyNarratives} narasi placeholder, {$over100Scores} sel nilai >100, hanya {$studentsWithCompleteSet} baris terisi).";

            return true;
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheet
     * @param  Collection<int, array<string, mixed>>  $validStudentsByRow
     * @return array<string, mixed>
     */
    protected function extractCleanSemester(
        array $sheet,
        int $semNum,
        array $meta,
        $validStudentsByRow,
        array &$cleaningNotes
    ): array {
        $gradeLevel = (int) $meta['grade_level'];

        $activeSlots = [];
        foreach (self::SUBJECT_SLOTS as $slot) {
            $col = $slot['col'];
            $rawHeader = $this->cleanSubjectName((string) $this->mapVal($sheet, 4, $col), $gradeLevel);
            if ($rawHeader === null) {
                continue;
            }

            $hasRealScore = false;
            foreach ($validStudentsByRow as $r => $_st) {
                $val = $this->mapVal($sheet, $r, $col);
                if (is_numeric($val) && (float) $val > 10 && (float) $val <= 100) {
                    $hasRealScore = true;
                    break;
                }
            }

            if (! $hasRealScore) {
                continue;
            }

            $codeSuffix = $this->resolveSubjectCode($slot['code_prefix'], $rawHeader, $gradeLevel);
            $activeSlots[$col] = [
                'col' => $col,
                'desc1' => $slot['desc1'],
                'desc2' => $slot['desc2'],
                'name' => $rawHeader,
                'category' => $slot['category'],
                'code' => $codeSuffix,
            ];
        }

        $records = [];
        foreach ($validStudentsByRow as $r => $st) {
            $rawRowClass = $this->cleanText($this->mapVal($sheet, $r, 'F'));
            if ($rawRowClass && stripos($rawRowClass, 'TAV') !== false) {
                $cleaningNotes[] = "NCK SEM {$semNum}: Kelas salah ketik '{$rawRowClass}' dinormalisasi menjadi '{$meta['class_name']}'.";
            }

            $grades = [];
            foreach ($activeSlots as $col => $slotMeta) {
                $rawScore = $this->mapVal($sheet, $r, $col);
                if ($rawScore === null || $rawScore === '' || $rawScore === '-' || ! is_numeric($rawScore)) {
                    continue;
                }

                $score = round((float) $rawScore, 2);

                if ($score <= 0) {
                    continue;
                }
                if ($score <= 5 && in_array($col, ['AZ', 'BF'], true)) {
                    $cleaningNotes[] = "NCK SEM {$semNum}: Angka nyasar {$col}{$r}={$score} pada {$st['name']} dibersihkan.";

                    continue;
                }
                if ($score > 100) {
                    $cleaningNotes[] = "NCK SEM {$semNum}: Nilai tidak wajar {$col}{$r}={$score} (>100) pada {$st['name']} diabaikan.";

                    continue;
                }

                $rawDesc1 = $this->mapVal($sheet, $r, $slotMeta['desc1']);
                $rawDesc2 = $this->mapVal($sheet, $r, $slotMeta['desc2']);
                $strength = $this->cleanCompetencyText($rawDesc1, $cleaningNotes, "NCK SEM {$semNum}");
                $guidance = $this->cleanCompetencyText($rawDesc2, $cleaningNotes, "NCK SEM {$semNum}");
                $combined = collect([$strength, $guidance])->filter()->implode(' ');

                $grades[$col] = [
                    'subject_code' => $slotMeta['code'],
                    'subject_name' => $slotMeta['name'],
                    'category' => $slotMeta['category'],
                    'score' => $score,
                    'strength' => $strength,
                    'guidance' => $guidance,
                    'combined_description' => $combined !== '' ? $combined : null,
                ];
            }

            $sick = $this->cleanAttendanceDays($this->mapVal($sheet, $r, 'BI'), $semNum, $st['name'], $cleaningNotes);
            $perm = $this->cleanAttendanceDays($this->mapVal($sheet, $r, 'BJ'), $semNum, $st['name'], $cleaningNotes);
            $alfa = $this->cleanAttendanceDays($this->mapVal($sheet, $r, 'BK'), $semNum, $st['name'], $cleaningNotes);

            $extras = [];
            foreach ([['BL', 'BM', 'BN'], ['BO', 'BP', 'BQ'], ['BR', 'BS', 'BT']] as [$cName, $cPred, $cNotes]) {
                $exName = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, $cName));
                if (! $exName) {
                    if ($this->isNumericArtifact($this->mapVal($sheet, $r, $cName))) {
                        $cleaningNotes[] = "NCK SEM {$semNum}: Sampah autofill angka pada kolom Ekskul baris {$st['name']} dibersihkan.";
                    }

                    continue;
                }
                $exPred = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, $cPred)) ?? 'Baik';
                $exNotes = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, $cNotes)) ?? '-';
                if (preg_match('/^a{4,}$/i', $exNotes)) {
                    $exNotes = '-';
                }

                $extras[] = [
                    'name' => $exName,
                    'predicate' => $exPred,
                    'notes' => $exNotes,
                ];
            }

            $pkls = [];
            foreach ([['BU', 'BV', 'BW', 'BX'], ['BY', 'BZ', 'CA', 'CB'], ['CC', 'CD', 'CE', 'CF']] as [$cDu, $cLok, $cLam, $cKeg]) {
                $duName = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, $cDu));
                if (! $duName) {
                    if ($this->isNumericArtifact($this->mapVal($sheet, $r, $cDu)) || $this->isNumericArtifact($this->mapVal($sheet, $r, $cKeg))) {
                        $cleaningNotes[] = "NCK SEM {$semNum}: Sampah autofill angka pada kolom PKL baris {$st['name']} dibersihkan.";
                    }

                    continue;
                }
                $lok = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, $cLok)) ?? '-';
                $lamRaw = $this->mapVal($sheet, $r, $cLam);
                $lam = (is_numeric($lamRaw) && (float) $lamRaw > 0 && (float) $lamRaw <= 24)
                    ? (int) round((float) $lamRaw)
                    : ($this->cleanNonNumericLabel($lamRaw) ?? '-');
                $keg = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, $cKeg)) ?? '-';

                $pkls[] = [
                    'company' => $duName,
                    'location' => $lok,
                    'duration_months' => $lam,
                    'score' => null,
                    'predicate' => 'Baik',
                    'notes' => $keg,
                ];
            }

            $totalScore = round(collect($grades)->sum('score'), 2);
            $avgScore = count($grades) > 0 ? round($totalScore / count($grades), 2) : 0.0;

            $rawDecision = $this->cleanNonNumericLabel($this->mapVal($sheet, $r, 'CK'));
            $decision = $this->resolvePromotionDecision($rawDecision, $meta['semester'], (int) $meta['grade_level']);
            $enrollmentStatus = $meta['semester'] === 'genap' && $decision === 'naik_kelas' ? 'naik_kelas' : 'aktif';

            $records[] = [
                'order_no' => $st['order_no'],
                'nis' => $st['nis'],
                'nisn' => $st['nisn'],
                'name' => $st['name'],
                'class_name' => $meta['class_name'],
                'grades' => $grades,
                'total_score' => $totalScore,
                'average_score' => $avgScore,
                'rank' => null,
                'sick_days' => $sick,
                'permission_days' => $perm,
                'absent_days' => $alfa,
                'extracurriculars' => $extras,
                'pkl_summary' => $pkls,
                'promotion_decision' => $decision,
                'enrollment_status' => $enrollmentStatus,
            ];
        }

        $scoredIndices = collect($records)
            ->filter(fn ($r) => count($r['grades']) > 0)
            ->sortByDesc('total_score')
            ->keys()
            ->values();

        $rankCounter = 0;
        $prevScore = null;
        $prevRank = 0;
        foreach ($scoredIndices as $idx) {
            $rankCounter++;
            $sc = $records[$idx]['total_score'];
            $rank = ($prevScore !== null && abs($sc - $prevScore) < 0.0001) ? $prevRank : $rankCounter;
            $records[$idx]['rank'] = $rank;
            $prevScore = $sc;
            $prevRank = $rank;
        }

        if ($semNum === 1) {
            $cleaningNotes[] = 'NCK SEM 1: Rumus Jumlah Nilai & Peringkat dihitung ulang menyertakan nilai PAI (memperbaiki bug rumus Excel CG8 yang melewatkan kolom G).';
        }
        if ($semNum === 5) {
            $cleaningNotes[] = 'NCK SEM 5: Rumus Jumlah Nilai & Peringkat dihitung ulang menyertakan nilai PJOK (memperbaiki bug rumus Excel CG8 yang melewatkan kolom P).';
        }

        return [
            'semester_number' => $semNum,
            'meta' => $meta,
            'subjects' => $activeSlots,
            'records' => $records,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheet
     */
    protected function mapVal(array $sheet, int $row, string $col): mixed
    {
        return $sheet[$row][$col] ?? null;
    }

    protected function cleanSubjectName(string $raw, int $gradeLevel): ?string
    {
        $name = preg_replace('/\s+/', ' ', trim($raw)) ?? '';
        if ($name === '' || $name === '0' || $name === '-') {
            return null;
        }

        $replacements = [
            'Pendiidkan Jasmani, Olahraga, dan Kesehatan' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
            'Pendidikan Jasmani, Olahraga dan Kesehatan' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
            'Pendidikan Pancasila dan Kewarganegaraan' => 'Pendidikan Pancasila',
            'Dasar-Dasar Program Keahlian' => 'Dasar-Dasar Program Keahlian Geologi Pertambangan',
            'Dasar-Dasar Program Keahlian Geologi' => 'Dasar-Dasar Program Keahlian Geologi Pertambangan',
            'Konsentrasi Keahlian' => 'Konsentrasi Keahlian Geologi Pertambangan',
            'Konsentrasi Keahlian Pertambangan' => 'Konsentrasi Keahlian Geologi Pertambangan',
            'Mata Pelajaran Pilihan' => 'Mata Pelajaran Pilihan (Ilmu Ukur Tanah)',
        ];

        return $replacements[$name] ?? $name;
    }

    protected function resolveSubjectCode(string $prefix, string $cleanName, int $gradeLevel): string
    {
        if ($prefix === 'UMM-BASING') {
            if (stripos($cleanName, 'Jerman') !== false) {
                return "UMM-BJER-{$gradeLevel}";
            }
            if (stripos($cleanName, 'Jepang') !== false) {
                return "UMM-BJEP-{$gradeLevel}";
            }
        }

        return "{$prefix}-{$gradeLevel}";
    }

    protected function cleanCompetencyText(mixed $val, ?array &$cleaningNotes = null, string $contextLabel = 'Leger'): ?string
    {
        if ($val === null) {
            return null;
        }
        $s = preg_replace('/\s+/', ' ', trim((string) $val)) ?? '';
        if ($s === '' || $s === '0' || $s === '-' || str_starts_with($s, '#')) {
            return null;
        }

        if (preg_match('/(\.{4,}|…{2,}|…\.{2,})/u', $s)) {
            return null;
        }

        if (preg_match('/^(agama\s*\d+|pkn\s*(no\s*)?\d+|sunda\s*\d+|sudah|perlu|a{4,}|\d+)$/i', $s)) {
            return null;
        }

        $s = str_ireplace('Perlu bantuam ', 'Perlu bantuan ', $s);
        $s = str_ireplace('Menunujukkan ', 'Menunjukkan ', $s);

        $uudFixed = preg_replace(
            '/\b(Undang-Undang\s+Dasar\s+Negara\s+Republik\s+Indonesia\s+Tahun)\s+(?!1945\b)(?:19[4-9]\d|20\d{2})\b/iu',
            '$1 1945',
            $s,
            -1,
            $uudCount
        ) ?? $s;
        if ($uudCount > 0) {
            $s = $uudFixed;
            if ($cleaningNotes !== null) {
                $cleaningNotes[] = "{$contextLabel}: Anomali drag-fill tahun UUD NRI (1946..1977) dinormalisasi kembali menjadi 'Tahun 1945'.";
            }
        }

        $ibrahimFixed = preg_replace(
            '/(al-Baqarah\s*:\s*155\s*-\s*156\s+dan\s+Q\.?S\.?\s+Ibrahim\s*:\s*)(?!9\b)\d+\b/iu',
            '${1}9',
            $s,
            -1,
            $ibrahimCount
        ) ?? $s;
        if ($ibrahimCount > 0) {
            $s = $ibrahimFixed;
            if ($cleaningNotes !== null) {
                $cleaningNotes[] = "{$contextLabel}: Anomali drag-fill nomor ayat 'Q.S Ibrahim : 10..73' dinormalisasi kembali menjadi 'Q.S Ibrahim : 9'.";
            }
        }

        return $s;
    }

    protected function cleanAttendanceDays(mixed $val, int $semNum, string $studentName, array &$cleaningNotes): int
    {
        if ($val === null || $val === '' || $val === '-') {
            return 0;
        }
        if (! is_numeric($val)) {
            return 0;
        }
        $n = (int) round((float) $val);
        if ($n < 0) {
            return 0;
        }
        if ($n >= 100) {
            $cleaningNotes[] = "NCK SEM {$semNum}: Angka autofill absensi ({$n}) pada {$studentName} di-reset menjadi 0.";

            return 0;
        }

        return $n;
    }

    protected function cleanNonNumericLabel(mixed $val): ?string
    {
        $txt = $this->cleanText($val);
        if ($txt === null || is_numeric($txt)) {
            return null;
        }

        return $txt;
    }

    protected function isNumericArtifact(mixed $val): bool
    {
        if ($val === null || $val === '' || $val === '-' || $val === '0' || $val === 0) {
            return false;
        }

        return is_numeric($val) && (float) $val >= 10;
    }

    protected function cleanText(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $s = preg_replace('/\s+/', ' ', trim((string) $val)) ?? '';
        if ($s === '' || $s === '-' || $s === '0' || str_starts_with($s, '#')) {
            return null;
        }

        return $s;
    }

    protected function cleanPersonName(mixed $val): ?string
    {
        $txt = $this->cleanText($val);
        if (! $txt) {
            return null;
        }

        return mb_convert_case($txt, MB_CASE_UPPER, 'UTF-8');
    }

    protected function cleanId(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $s = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $val)) ?? '';

        return $s !== '' ? $s : null;
    }

    protected function cleanNisn(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $digits = preg_replace('/\D/', '', trim((string) $val)) ?? '';
        if ($digits === '') {
            return null;
        }

        return strlen($digits) < 10 ? str_pad($digits, 10, '0', STR_PAD_LEFT) : $digits;
    }

    protected function cleanPhone(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $digits = preg_replace('/\D/', '', trim((string) $val)) ?? '';
        if (strlen($digits) < 9 || preg_match('/^0+$/', $digits)) {
            return null;
        }
        if (str_starts_with($digits, '08')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * @return array{0: ?string, 1: ?Carbon}
     */
    protected function parseTtl(?string $ttl): array
    {
        if (! $ttl) {
            return [null, null];
        }
        $parts = array_map('trim', explode('/', $ttl, 2));
        $place = ($parts[0] ?? '') !== '' ? $parts[0] : null;
        $dateStr = $parts[1] ?? '';
        $date = null;
        if (preg_match('/^(\d{1,2})[-.\/](\d{1,2})[-.\/](\d{4})$/', $dateStr, $m)) {
            try {
                $date = Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1]);
            } catch (\Throwable) {
                $date = null;
            }
        }

        return [$place, $date];
    }

    protected function parseIndonesianDate(?string $raw): ?Carbon
    {
        if (! $raw) {
            return null;
        }
        $months = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];
        if (preg_match('/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/u', $raw, $m)) {
            $mon = $months[strtolower($m[2])] ?? null;
            if ($mon) {
                return Carbon::createFromDate((int) $m[3], $mon, (int) $m[1]);
            }
        }

        return null;
    }

    protected function resolvePromotionDecision(?string $raw, string $semester, int $gradeLevel): string
    {
        if ($semester === 'ganjil') {
            return 'lanjut_semester';
        }
        if ($raw) {
            $lower = strtolower($raw);
            if (str_contains($lower, 'tidak naik') && ! str_contains($lower, 'naik / tidak naik')) {
                return 'tinggal_kelas';
            }
            if (str_contains($lower, 'lulus') && ! str_contains($lower, 'lulus / tidak lulus')) {
                return 'lulus';
            }
            if (str_contains($lower, 'naik ke kelas')) {
                return 'naik_kelas';
            }
        }

        return $gradeLevel >= 13 ? 'lulus' : 'naik_kelas';
    }

    /**
     * Extract headmaster title, name, NIP, and place/date from an R SMT sheet footer when present.
     *
     * @param  array<int, array<string, mixed>>  $rSheet
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function enrichSemesterMetaFromRaporSheet(array $rSheet, array $meta): array
    {
        $addrCandidate = $this->cleanText($rSheet[4]['E'] ?? null);
        if ($addrCandidate && ! str_contains($addrCandidate, '....')) {
            $meta['school_address'] = $addrCandidate;
        }

        $maxRow = empty($rSheet) ? 0 : max(array_keys($rSheet));
        for ($r = 55; $r <= $maxRow; $r++) {
            foreach ($rSheet[$r] ?? [] as $col => $rawVal) {
                $val = trim((string) $rawVal);
                if ($val === '') {
                    continue;
                }

                // Match "Garut, 26 Juni 2025"
                if (preg_match('/^([A-Za-z\s]+),\s*(\d{1,2}\s+[A-Za-z]+\s+\d{4})$/u', $val, $dm)) {
                    $parsedDate = $this->parseIndonesianDate($dm[2]);
                    // Only override if year aligns with academic_year (ignore stale template dates like 2021/2022)
                    [$y1, $y2] = array_pad(explode('/', (string) ($meta['academic_year'] ?? '')), 2, '');
                    if ($parsedDate && in_array($parsedDate->format('Y'), [$y1, $y2], true)) {
                        $meta['issued_place'] = trim($dm[1]);
                        $meta['issued_date'] = $parsedDate->format('Y-m-d');
                    }
                }

                // Match "Wali Kelas,"
                if (preg_match('/^Wali\s*Kelas\s*,?$/iu', $val)) {
                    for ($nr = $r + 2; $nr <= min($maxRow, $r + 6); $nr++) {
                        $candidateHomeroom = $this->cleanText($rSheet[$nr][$col] ?? null);
                        if ($candidateHomeroom && ! str_starts_with(strtoupper($candidateHomeroom), 'NIP') && ! str_contains($candidateHomeroom, '....')) {
                            $normalizedHr = preg_replace('/,\s*(S\.T|M\.T|S\.Pd|M\.Pd|M\.Si)$/iu', ', $1.', $candidateHomeroom) ?? $candidateHomeroom;
                            $meta['homeroom_name'] = $normalizedHr;
                            $nipLine = (string) ($rSheet[$nr + 1][$col] ?? '');
                            $digits = preg_replace('/\D/', '', $nipLine) ?? '';
                            if (strlen($digits) >= 8) {
                                $meta['homeroom_nip'] = $digits;
                            }
                            break;
                        }
                    }
                }

                // Match "Kepala Sekolah," or "Plt Kepala Sekolah,"
                if (preg_match('/^(Plt\.?\s*Kepala\s*Sekolah|Kepala\s*Sekolah)\s*,?$/iu', $val, $tm)) {
                    $meta['headmaster_title'] = rtrim(trim($tm[1]), ',');
                    // Name is typically 3 to 5 rows below in the same column
                    for ($nr = $r + 2; $nr <= min($maxRow, $r + 6); $nr++) {
                        $candidateName = $this->cleanText($rSheet[$nr][$col] ?? null);
                        if ($candidateName && ! str_starts_with(strtoupper($candidateName), 'NIP') && ! str_contains($candidateName, '....')) {
                            $meta['headmaster_name'] = $candidateName;
                            $nipLine = (string) ($rSheet[$nr + 1][$col] ?? '');
                            $digits = preg_replace('/\D/', '', $nipLine) ?? '';
                            if ($digits !== '') {
                                $meta['headmaster_nip'] = $digits;
                            }
                            break;
                        }
                    }
                }
            }
        }

        return $meta;
    }

    /**
     * @return array{academic_year: string, semester: string, grade_level: int, class_name: string}
     */
    protected function inferSemesterMeta(int $semNum): array
    {
        $grade = 10 + intdiv(max(0, $semNum - 1), 2);
        $sem = ($semNum % 2 === 1) ? 'ganjil' : 'genap';
        $roman = match ($grade) {
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            13 => 'XIII',
            default => (string) $grade,
        };
        $startYear = 2023 + ($grade - 10);

        return [
            'academic_year' => "{$startYear}/".($startYear + 1),
            'semester' => $sem,
            'grade_level' => $grade,
            'class_name' => "{$roman} GP 1",
        ];
    }

    /**
     * @param  array<string, mixed>  $stData
     * @return array<string, mixed>
     */
    protected function studentBiodataAttributes(array $stData): array
    {
        return [
            'nis' => $stData['nis'],
            'nisn' => $stData['nisn'],
            'gender' => $stData['gender'],
            'birth_place' => $stData['birth_place'],
            'birth_date' => $stData['birth_date'],
            'religion' => $stData['religion'],
            'family_status' => $stData['family_status'],
            'child_order' => $stData['child_order'],
            'address' => $stData['address'],
            'phone' => $stData['phone'],
            'origin_school' => $stData['origin_school'],
            'accepted_class_name' => $stData['accepted_class_name'],
            'accepted_date' => $stData['accepted_date'],
            'entry_year' => $stData['entry_year'],
            'father_name' => $stData['father_name'],
            'mother_name' => $stData['mother_name'],
            'parent_address' => $stData['parent_address'],
            'parent_phone_wa' => $stData['parent_phone_wa'],
            'father_occupation' => $stData['father_occupation'],
            'mother_occupation' => $stData['mother_occupation'],
            'guardian_name' => $stData['guardian_name'],
            'guardian_address' => $stData['guardian_address'],
            'guardian_phone' => $stData['guardian_phone'],
            'guardian_occupation' => $stData['guardian_occupation'],
            'lck_register_number' => $stData['lck_register_number'],
        ];
    }

    protected function resolveOrCreateParentUser(School $school, array $stData, ?Student $existingStudent, ?string &$hashedDefaultPassword): ?int
    {
        if ($existingStudent?->parent_user_id) {
            return $existingStudent->parent_user_id;
        }

        $parentName = $stData['father_name'] ?? $stData['mother_name'] ?? $stData['guardian_name'];
        $parentPhone = $stData['parent_phone_wa'] ?? $stData['guardian_phone'];
        if (! $parentName && ! $parentPhone) {
            return null;
        }

        $domain = $this->schoolEmailDomain($school);
        $email = "ortu.{$stData['nisn']}@{$domain}";
        $existing = User::where('email', $email)->first();
        if ($existing) {
            if ((int) $existing->school_id === (int) $school->id) {
                return $existing->id;
            }
            $email = "ortu.{$stData['nisn']}.".strtolower(Str::random(4))."@{$domain}";
        }

        $hashedDefaultPassword ??= Hash::make('password');
        $parent = User::create([
            'school_id' => $school->id,
            'name' => $parentName ?: "Orang Tua {$stData['name']}",
            'email' => $email,
            'password' => $hashedDefaultPassword,
            'role' => 'orang-tua',
            'phone_wa' => $parentPhone,
            'is_active' => true,
        ]);

        return $parent->id;
    }

    protected function schoolEmailDomain(School $school): string
    {
        if ($school->npsn === '20209203' || $school->slug === 'smkn-2-garut') {
            return 'smkn2garut.vokalearn.id';
        }

        $slug = preg_replace('/[^a-z0-9-]+/', '', strtolower((string) ($school->slug ?: $school->npsn ?: 'sekolah')));

        return ($slug ?: 'sekolah').'.vokalearn.id';
    }

    protected function resolveOrCreateAcademicYear(School $school, string $name, string $semester): AcademicYear
    {
        $year = AcademicYear::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('name', $name)
            ->where('semester', $semester)
            ->first();

        if ($year) {
            return $year;
        }

        [$y1, $y2] = array_pad(explode('/', $name), 2, (string) now()->year);
        $startDate = $semester === 'ganjil' ? "{$y1}-07-15" : "{$y2}-01-06";
        $endDate = $semester === 'ganjil' ? "{$y1}-12-22" : "{$y2}-06-28";

        return AcademicYear::create([
            'school_id' => $school->id,
            'name' => $name,
            'semester' => $semester,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => false,
            'report_release_at' => "{$endDate} 08:00:00",
        ]);
    }

    protected function resolveOrCreateHomeroomTeacher(School $school, string $name, ?string $nip, ?string &$hashedDefaultPassword): Teacher
    {
        $cleanNip = $nip ? preg_replace('/\D/', '', $nip) : null;
        if ($cleanNip) {
            $byNip = Teacher::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('nip', $cleanNip)
                ->first();
            if ($byNip) {
                return $byNip;
            }
        }

        $baseName = trim(preg_replace('/,.*$/', '', $name) ?? $name);
        $byName = Teacher::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$baseName}%"))
            ->first();
        if ($byName) {
            if ($cleanNip && $byName->nip !== $cleanNip) {
                $nipTaken = Teacher::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('nip', $cleanNip)
                    ->where('id', '!=', $byName->id)
                    ->exists();
                if (! $nipTaken) {
                    $byName->update(['nip' => $cleanNip]);
                }
            }

            return $byName;
        }

        $slug = Str::slug($baseName, '.');
        $email = "{$slug}@smkn2garut.vokalearn.id";
        if (User::where('email', $email)->exists()) {
            $email = "{$slug}.".strtolower(Str::random(3)).'@smkn2garut.vokalearn.id';
        }

        $hashedDefaultPassword ??= Hash::make('password');
        $user = User::create([
            'school_id' => $school->id,
            'name' => $name,
            'email' => $email,
            'password' => $hashedDefaultPassword,
            'role' => 'wali-kelas',
            'is_active' => true,
        ]);

        return Teacher::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'nip' => $cleanNip ?: null,
            'specialization' => 'Wali Kelas',
        ]);
    }

    protected function resolveDefaultSubjectTeacher(School $school): Teacher
    {
        $teacher = Teacher::withoutGlobalScopes()->where('school_id', $school->id)->first();
        if ($teacher) {
            return $teacher;
        }

        $user = User::create([
            'school_id' => $school->id,
            'name' => 'Guru Pengampu Rapor',
            'email' => 'guru.rapor.'.$school->id.'@vokalearn.id',
            'password' => Hash::make('password'),
            'role' => 'guru-mapel',
            'is_active' => true,
        ]);

        return Teacher::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'specialization' => 'Umum & Kejuruan',
        ]);
    }

    protected function resolveOrCreateClass(
        School $school,
        Major $major,
        int $gradeLevel,
        string $name,
        ?int $homeroomTeacherId
    ): SchoolClass {
        $cls = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('name', $name)
            ->first();

        if ($cls) {
            if ($homeroomTeacherId && ! $cls->homeroom_teacher_id) {
                $cls->update(['homeroom_teacher_id' => $homeroomTeacherId]);
            }

            return $cls;
        }

        return SchoolClass::create([
            'school_id' => $school->id,
            'major_id' => $major->id,
            'homeroom_teacher_id' => $homeroomTeacherId,
            'grade_level' => $gradeLevel,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    protected function resolveOrCreateSubject(
        School $school,
        Major $major,
        int $gradeLevel,
        string $code,
        string $name,
        string $category
    ): Subject {
        $existing = Subject::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('grade_level', $gradeLevel)
            ->where(function ($q) use ($code, $name) {
                $q->where('code', $code)->orWhere('name', $name);
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        return Subject::create([
            'school_id' => $school->id,
            'major_id' => $category === 'kejuruan' ? $major->id : null,
            'code' => $code,
            'name' => $name,
            'grade_level' => $gradeLevel,
            'category' => $category,
            'default_weekly_jp' => $category === 'kejuruan' ? 4 : 2,
            'kktp' => 75,
        ]);
    }
}
