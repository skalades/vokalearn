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
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class SubjectGradeSheetImportService
{
    public function __construct(protected AuditService $audit) {}

    /**
     * Parse and clean one or more subject grade sheets ("DAFTAR NILAI CAPAIAN HASIL BELAJAR")
     * and/or extracurricular sheets ("Nilai Kegiatan Ekstrakurikuler ...") without touching DB.
     *
     * @param  array<int, string|array{path: string, original_name?: string}>  $fileSpecs
     * @return array{
     *   subject_sheets: array<int, array<string, mixed>>,
     *   extracurricular_sheets: array<int, array<string, mixed>>,
     *   cleaning_notes: array<int, string>
     * }
     */
    public function parseAndCleanFiles(array $fileSpecs): array
    {
        $subjectSheets = [];
        $extracurricularSheets = [];
        $cleaningNotes = [];

        foreach ($fileSpecs as $spec) {
            $path = is_array($spec) ? (string) $spec['path'] : (string) $spec;
            $origName = is_array($spec) && ! empty($spec['original_name'])
                ? (string) $spec['original_name']
                : basename($path);

            $sheets = $this->loadWorkbookWithMerges($path);
            $workbookSubjectSheets = [];

            foreach ($sheets as $sheet) {
                $sheetTitle = trim((string) $sheet['name']);
                $rows = $sheet['rows'];
                $merges = $sheet['merges'];

                if ($this->isExtracurricularSheet($rows, $origName)) {
                    $parsedEkskul = $this->parseExtracurricularSheet($rows, $merges, $sheetTitle, $origName, $cleaningNotes);
                    if (! empty($parsedEkskul['records'])) {
                        $extracurricularSheets[] = $parsedEkskul;
                    }

                    continue;
                }

                if ($this->isSubjectGradeSheet($rows)) {
                    $parsedSubj = $this->parseSubjectSheet($rows, $sheetTitle, $origName, $cleaningNotes);
                    if (! empty($parsedSubj['roster'])) {
                        $workbookSubjectSheets[] = $parsedSubj;
                    }
                }
            }

            // Carry forward subject teacher across sibling sheets in the same single-subject workbook
            // when the teacher only filled the signature block on one or two class tabs.
            $scoredSubjectNames = array_values(array_unique(array_filter(array_map(
                fn (array $s) => $s['is_scored'] ? ($s['subject_name'] ?? null) : null,
                $workbookSubjectSheets
            ))));
            if (count($scoredSubjectNames) === 1) {
                $fallbackTeacher = null;
                $fallbackNip = null;
                foreach ($workbookSubjectSheets as $ws) {
                    if (! empty($ws['teacher_name'])) {
                        $fallbackTeacher = $ws['teacher_name'];
                        $fallbackNip = $ws['teacher_nip'] ?? $fallbackNip;
                        if ($fallbackNip) {
                            break;
                        }
                    }
                }
                if ($fallbackTeacher) {
                    foreach ($workbookSubjectSheets as &$ws) {
                        if ($ws['is_scored'] && empty($ws['teacher_name'])) {
                            $ws['teacher_name'] = $fallbackTeacher;
                            $ws['teacher_nip'] = $fallbackNip;
                        }
                    }
                    unset($ws);
                }
            }

            foreach ($workbookSubjectSheets as $ws) {
                $subjectSheets[] = $ws;
            }
        }

        // Process Ganjil sheets before Genap sheets so progression and enrollments advance chronologically
        usort($subjectSheets, function (array $a, array $b): int {
            $cmpYear = strcmp((string) $a['academic_year'], (string) $b['academic_year']);
            if ($cmpYear !== 0) {
                return $cmpYear;
            }
            $semA = $a['semester'] === 'ganjil' ? 1 : 2;
            $semB = $b['semester'] === 'ganjil' ? 1 : 2;
            if ($semA !== $semB) {
                return $semA <=> $semB;
            }

            return $b['scored_count'] <=> $a['scored_count'];
        });

        return [
            'subject_sheets' => $subjectSheets,
            'extracurricular_sheets' => $extracurricularSheets,
            'cleaning_notes' => array_values(array_unique($cleaningNotes)),
        ];
    }

    /**
     * Clean and import one or more subject grade / extracurricular Excel workbooks into VokaLearn.
     *
     * @param  array<int, string|array{path: string, original_name?: string}>  $fileSpecs
     * @return array<string, mixed>
     */
    public function importFilesToDatabase(
        array $fileSpecs,
        School $school,
        ?int $actorId = null,
        bool $syncActiveClassProgression = true,
        bool $activateLatestAcademicYear = false,
        ?array $allowedClassNames = null
    ): array {
        $parsed = $this->parseAndCleanFiles($fileSpecs);
        $hashedDefaultPassword = null;

        $normalizedAllowed = null;
        if ($allowedClassNames !== null) {
            $normalizedAllowed = array_values(array_unique(array_map(
                fn (string $n) => strtoupper($this->normalizeClassName($n)),
                $allowedClassNames
            )));
            foreach ($parsed['subject_sheets'] as $sh) {
                $sheetClass = strtoupper($this->normalizeClassName((string) ($sh['class_name'] ?? '')));
                if ($sheetClass !== '' && ! in_array($sheetClass, $normalizedAllowed, true)) {
                    abort(403, "Anda hanya berwenang mengimpor nilai untuk kelas perwalian Anda, bukan kelas {$sh['class_name']}.");
                }
            }
            $syncActiveClassProgression = false;
            $activateLatestAcademicYear = false;
        }

        $stats = [
            'files_processed' => count($fileSpecs),
            'subject_sheets_scored' => 0,
            'roster_templates_synced' => 0,
            'classes_synced' => 0,
            'teachers_synced' => 0,
            'subjects_synced' => 0,
            'students_created' => 0,
            'students_updated' => 0,
            'students_marked_left' => 0,
            'grades_imported' => 0,
            'report_cards_synced' => 0,
            'ekskul_rows_parsed' => 0,
            'ekskul_matched' => 0,
            'ekskul_unmatched_other_majors' => 0,
            'academic_years_touched' => [],
            'imported_targets' => [],
            'cleaning_notes' => $parsed['cleaning_notes'],
        ];

        DB::transaction(function () use ($parsed, $school, $actorId, $syncActiveClassProgression, $activateLatestAcademicYear, $normalizedAllowed, &$stats, &$hashedDefaultPassword) {
            $defaultTeacher = $this->resolveDefaultSubjectTeacher($school);

            $touchedClassIds = [];
            $touchedTeacherIds = [];
            $touchedSubjectIds = [];
            $touchedAcademicYears = [];

            // Track student presence & score counts per (academic_year_name, class_name, semester)
            // so we can accurately update current_class_id and detect mid-year / inter-year dropouts.
            $rosterPresence = [];
            $studentLatestClassInLatestYear = [];
            $studentLatestYearName = [];
            $scoredStudentYearPairs = [];

            foreach ($parsed['subject_sheets'] as $sh) {
                $yearName = $sh['academic_year'];
                $semester = $sh['semester'];
                $academicYear = $this->resolveOrCreateAcademicYear($school, $yearName, $semester);
                $touchedAcademicYears["{$yearName} ({$semester})"] = $academicYear;

                $major = $this->resolveOrCreateMajor($school, $sh['major_code']);
                $schoolClass = $this->resolveOrCreateClass($school, $major, (int) $sh['grade_level'], $sh['class_name']);
                $touchedClassIds[$schoolClass->id] = true;

                $subjectTeacher = null;
                if (! empty($sh['teacher_name'])) {
                    $subjectTeacher = $this->resolveOrCreateSubjectTeacher(
                        $school,
                        $sh['teacher_name'],
                        $sh['teacher_nip'],
                        $sh['subject_name'] ?? 'Mata Pelajaran',
                        $hashedDefaultPassword
                    );
                    $touchedTeacherIds[$subjectTeacher->id] = true;
                }

                $courseClass = null;
                if ($sh['is_scored'] && ! empty($sh['subject_code']) && ! empty($sh['subject_name'])) {
                    $stats['subject_sheets_scored']++;
                    $subject = $this->resolveOrCreateSubject(
                        $school,
                        $major,
                        (int) $sh['grade_level'],
                        $sh['subject_code'],
                        $sh['subject_name'],
                        $sh['subject_category'] ?? 'umum'
                    );
                    $touchedSubjectIds[$subject->id] = true;

                    $courseClass = CourseClass::withoutGlobalScopes()
                        ->where('academic_year_id', $academicYear->id)
                        ->where('class_id', $schoolClass->id)
                        ->where('subject_id', $subject->id)
                        ->first();

                    if ($courseClass) {
                        $ccUpdates = [
                            'weekly_jp' => $subject->default_weekly_jp,
                            'is_active' => true,
                        ];
                        if ($subjectTeacher) {
                            $ccUpdates['teacher_id'] = $subjectTeacher->id;
                        }
                        $courseClass->update($ccUpdates);
                    } else {
                        $courseClass = CourseClass::withoutGlobalScopes()->create([
                            'school_id' => $school->id,
                            'academic_year_id' => $academicYear->id,
                            'class_id' => $schoolClass->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $subjectTeacher?->id ?? $defaultTeacher->id,
                            'weekly_jp' => $subject->default_weekly_jp,
                            'is_active' => true,
                        ]);
                    }

                    $targetKey = "{$academicYear->id}|{$schoolClass->id}|{$subject->id}";
                    $stats['imported_targets'][$targetKey] = [
                        'subject' => $subject->name,
                        'class' => $schoolClass->name,
                        'class_id' => $schoolClass->id,
                        'academic_year_id' => $academicYear->id,
                        'academic_year' => $yearName,
                        'semester' => $semester,
                    ];
                } else {
                    $stats['roster_templates_synced']++;
                }

                foreach ($sh['roster'] as $stRow) {
                    $student = $this->resolveOrCreateRosterStudent(
                        $school,
                        $major,
                        $schoolClass,
                        $stRow,
                        $stats,
                        $hashedDefaultPassword
                    );
                    if (! $student) {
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
                            'status' => 'aktif',
                        ]
                    );

                    $presenceKey = "{$yearName}|{$schoolClass->id}|{$semester}";
                    $rosterPresence[$presenceKey][$student->id] = ($rosterPresence[$presenceKey][$student->id] ?? 0)
                        + ($stRow['score'] !== null ? 1 : 0);

                    $prevYear = $studentLatestYearName[$student->id] ?? '';
                    if ($yearName >= $prevYear) {
                        $studentLatestYearName[$student->id] = $yearName;
                        $studentLatestClassInLatestYear[$student->id] = [
                            'year_name' => $yearName,
                            'semester' => $semester,
                            'class_id' => $schoolClass->id,
                            'grade_level' => (int) $schoolClass->grade_level,
                        ];
                    }

                    if ($courseClass && $stRow['score'] !== null) {
                        SubjectFinalGrade::withoutGlobalScopes()->updateOrCreate(
                            [
                                'course_class_id' => $courseClass->id,
                                'academic_year_id' => $academicYear->id,
                                'student_id' => $student->id,
                            ],
                            [
                                'school_id' => $school->id,
                                'formative_score' => $stRow['score'],
                                'summative_score' => $stRow['score'],
                                'pts_score' => $stRow['score'],
                                'pas_score' => $stRow['score'],
                                'attendance_score' => 100,
                                'numeric_score' => $stRow['score'],
                                'competency_strength' => $stRow['strength'],
                                'competency_guidance' => $stRow['guidance'],
                                'competency_description' => $stRow['combined_description'],
                                'status' => 'locked',
                                'submitted_at' => now(),
                                'locked_by' => $actorId,
                                'locked_at' => now(),
                            ]
                        );
                        $stats['grades_imported']++;

                        $pairKey = "{$academicYear->id}|{$student->id}";
                        $scoredStudentYearPairs[$pairKey] = [
                            'academic_year' => $academicYear,
                            'school_class' => $schoolClass,
                            'student' => $student,
                            'issued_place' => $sh['issued_place'] ?? 'Garut',
                            'issued_date' => $sh['issued_date'] ?? ($scoredStudentYearPairs[$pairKey]['issued_date'] ?? null),
                        ];
                    }
                }
            }

            // Carry forward homeroom teacher onto promoted classes whose homeroom_teacher_id is still null
            // (e.g. 2023 GP 1 cohort promoted from XI GP 1 -> XII GP 1 keeps continuity with Herdi Pebryana Putra, S.T.)
            $this->syncPromotedHomeroomTeachers($school, array_keys($touchedClassIds));

            // Generate / sync ReportCard records for all students who received >= 1 subject grade in an imported period
            foreach ($scoredStudentYearPairs as $pair) {
                /** @var AcademicYear $ay */
                $ay = $pair['academic_year'];
                /** @var SchoolClass $cls */
                $cls = $pair['school_class']->fresh();
                /** @var Student $stu */
                $stu = $pair['student'];

                $this->upsertStudentReportCard(
                    $school,
                    $ay,
                    $cls,
                    $stu,
                    $pair['issued_place'],
                    $pair['issued_date']
                );
                $stats['report_cards_synced']++;
            }

            if ($syncActiveClassProgression && ! empty($studentLatestClassInLatestYear)) {
                $this->applyCohortProgression(
                    $school,
                    $studentLatestClassInLatestYear,
                    $rosterPresence,
                    $stats
                );
            }

            // Process extracurricular sheets AFTER student rosters & report cards exist
            foreach ($parsed['extracurricular_sheets'] as $exSheet) {
                $this->importExtracurricularSheetToDb($school, $exSheet, $touchedAcademicYears, $stats, $normalizedAllowed);
            }

            if ($activateLatestAcademicYear && ! empty($touchedAcademicYears)) {
                $latestAy = collect($touchedAcademicYears)
                    ->sortBy(fn (AcademicYear $ay) => $ay->name.'-'.($ay->semester === 'genap' ? '2' : '1'))
                    ->last();
                if ($latestAy) {
                    AcademicYear::withoutGlobalScopes()
                        ->where('school_id', $school->id)
                        ->where('id', '!=', $latestAy->id)
                        ->update(['is_active' => false]);
                    $latestAy->update(['is_active' => true]);
                }
            }

            $stats['classes_synced'] = count($touchedClassIds);
            $stats['teachers_synced'] = count($touchedTeacherIds);
            $stats['subjects_synced'] = count($touchedSubjectIds);
            $stats['academic_years_touched'] = array_keys($touchedAcademicYears);
            $stats['imported_targets'] = array_values($stats['imported_targets']);

            $this->audit->record(
                action: 'rapor.subject_sheets_imported',
                model: $school,
                newValues: [
                    'files_processed' => $stats['files_processed'],
                    'subject_sheets_scored' => $stats['subject_sheets_scored'],
                    'students_created' => $stats['students_created'],
                    'students_updated' => $stats['students_updated'],
                    'grades_imported' => $stats['grades_imported'],
                    'report_cards_synced' => $stats['report_cards_synced'],
                    'ekskul_matched' => $stats['ekskul_matched'],
                    'academic_years' => $stats['academic_years_touched'],
                ],
                schoolId: $school->id
            );
        });

        return $stats;
    }

    /**
     * Move a CourseClass and all of its SubjectFinalGrade rows to another AcademicYear.
     * Merges safely if the destination AcademicYear already has a CourseClass for the same class & subject.
     *
     * @return array{grades_moved: int, report_cards_synced: int, merged_existing: bool, subject_name: string, class_name: string, source_label: string, target_label: string}
     */
    public function migrateCourseClassToAcademicYear(
        CourseClass $source,
        AcademicYear $targetYear,
        ?int $actorId = null
    ): array {
        $source->loadMissing(['school', 'schoolClass', 'academicYear', 'subject', 'teacher']);
        $school = $source->school;
        $schoolClass = $source->schoolClass;
        $sourceYear = $source->academicYear;
        $subject = $source->subject;

        if (! $school || ! $schoolClass || ! $sourceYear || ! $subject) {
            throw new \InvalidArgumentException('Data kelas mapel tidak lengkap untuk dimigrasi.');
        }

        if ((int) $sourceYear->id === (int) $targetYear->id) {
            throw new \InvalidArgumentException('Tahun ajaran tujuan harus berbeda dari tahun ajaran asal.');
        }

        if ((int) $targetYear->school_id !== (int) $school->id) {
            throw new \InvalidArgumentException('Tahun ajaran tujuan tidak sesuai dengan sekolah.');
        }

        $result = [
            'grades_moved' => 0,
            'report_cards_synced' => 0,
            'merged_existing' => false,
            'subject_name' => $subject->name,
            'class_name' => $schoolClass->name,
            'source_label' => "{$sourceYear->name} (".ucfirst($sourceYear->semester).')',
            'target_label' => "{$targetYear->name} (".ucfirst($targetYear->semester).')',
        ];

        DB::transaction(function () use ($source, $school, $schoolClass, $sourceYear, $targetYear, $subject, $actorId, &$result) {
            $sourceGrades = SubjectFinalGrade::withoutGlobalScopes()
                ->with('student')
                ->where('course_class_id', $source->id)
                ->where('academic_year_id', $sourceYear->id)
                ->get();

            $existingDest = CourseClass::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('academic_year_id', $targetYear->id)
                ->where('class_id', $schoolClass->id)
                ->where('subject_id', $subject->id)
                ->where('id', '!=', $source->id)
                ->first();

            if ($existingDest) {
                $result['merged_existing'] = true;
                if ($source->teacher_id && ! $existingDest->teacher_id) {
                    $existingDest->update(['teacher_id' => $source->teacher_id]);
                }

                foreach ($sourceGrades as $grade) {
                    SubjectFinalGrade::withoutGlobalScopes()->updateOrCreate(
                        [
                            'course_class_id' => $existingDest->id,
                            'academic_year_id' => $targetYear->id,
                            'student_id' => $grade->student_id,
                        ],
                        [
                            'school_id' => $school->id,
                            'formative_score' => $grade->formative_score,
                            'summative_score' => $grade->summative_score,
                            'pts_score' => $grade->pts_score,
                            'pas_score' => $grade->pas_score,
                            'attendance_score' => $grade->attendance_score,
                            'numeric_score' => $grade->numeric_score,
                            'competency_strength' => $grade->competency_strength,
                            'competency_guidance' => $grade->competency_guidance,
                            'competency_description' => $grade->competency_description,
                            'status' => $grade->status,
                            'submitted_at' => $grade->submitted_at ?? now(),
                            'locked_by' => $grade->locked_by ?? $actorId,
                            'locked_at' => $grade->locked_at ?? now(),
                        ]
                    );
                    $result['grades_moved']++;
                }

                SubjectFinalGrade::withoutGlobalScopes()
                    ->where('course_class_id', $source->id)
                    ->where('academic_year_id', $sourceYear->id)
                    ->delete();

                $source->delete();
            } else {
                $source->update(['academic_year_id' => $targetYear->id]);

                $result['grades_moved'] = SubjectFinalGrade::withoutGlobalScopes()
                    ->where('course_class_id', $source->id)
                    ->where('academic_year_id', $sourceYear->id)
                    ->update(['academic_year_id' => $targetYear->id]);
            }

            foreach ($sourceGrades as $grade) {
                $student = $grade->student;
                if (! $student) {
                    continue;
                }

                StudentEnrollment::withoutGlobalScopes()->updateOrCreate(
                    [
                        'academic_year_id' => $targetYear->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'school_id' => $school->id,
                        'class_id' => $schoolClass->id,
                        'status' => 'aktif',
                    ]
                );

                $this->upsertStudentReportCard($school, $targetYear, $schoolClass, $student, 'Garut', null);
                $result['report_cards_synced']++;
            }

            $this->audit->record(
                action: 'rapor.course_class_migrated',
                model: $schoolClass,
                oldValues: [
                    'academic_year' => $result['source_label'],
                    'subject' => $subject->name,
                ],
                newValues: [
                    'academic_year' => $result['target_label'],
                    'subject' => $subject->name,
                    'grades_moved' => $result['grades_moved'],
                    'report_cards_synced' => $result['report_cards_synced'],
                    'merged_existing' => $result['merged_existing'],
                ],
                schoolId: $school->id
            );
        });

        return $result;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    protected function isExtracurricularSheet(array $rows, string $origName): bool
    {
        for ($r = 1; $r <= 6; $r++) {
            foreach ($rows[$r] ?? [] as $val) {
                if (stripos($val, 'Ekstrakurikuler') !== false || stripos($val, 'Ekskul') !== false) {
                    return true;
                }
            }
        }

        return stripos($origName, 'EKSKUL') !== false || stripos($origName, 'EKSTRAKURIKULER') !== false;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    protected function isSubjectGradeSheet(array $rows): bool
    {
        for ($r = 7; $r <= 14; $r++) {
            foreach ($rows[$r] ?? [] as $val) {
                if (stripos($val, 'DAFTAR NILAI') !== false || stripos($val, 'CAPAIAN HASIL BELAJAR') !== false) {
                    return true;
                }
            }
        }

        return isset($rows[13]['B'], $rows[13]['C'])
            && stripos($rows[13]['B'], 'NIS') !== false
            && stripos($rows[13]['C'], 'NISN') !== false;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array<string, mixed>
     */
    protected function parseSubjectSheet(
        array $rows,
        string $sheetTitle,
        string $origName,
        array &$cleaningNotes
    ): array {
        // 1. Extract class name, grade level & major code
        $rawClass = null;
        for ($r = 10; $r <= 12; $r++) {
            foreach (['H', 'G', 'I', 'J', 'K'] as $col) {
                $cellVal = $rows[$r][$col] ?? '';
                if (preg_match('/Kelas\s*:\s*(.+)$/iu', $cellVal, $m)) {
                    $candidate = trim(preg_replace('/\.{3,}|…+/u', '', $m[1]) ?? '');
                    if ($candidate !== '') {
                        $rawClass = $candidate;
                        break 2;
                    }
                }
            }
        }
        $rawClass ??= $sheetTitle;
        $normalizedClass = $this->normalizeClassName($rawClass);
        if ($rawClass !== $normalizedClass) {
            $cleaningNotes[] = "{$origName} [{$sheetTitle}]: Penulisan kelas '{$rawClass}' dinormalisasi menjadi '{$normalizedClass}'.";
        }

        [$gradeLevel, $majorCode] = $this->parseGradeAndMajorFromClass($normalizedClass);

        // 2. Extract footer metadata (date, semester hint, subject teacher & NIP)
        $footer = $this->extractSubjectSheetFooter($rows);

        // 3. Extract academic year & semester with cross-validation against footer & filename
        $row9Text = implode(' ', $rows[9] ?? []);
        $academicYear = '2025/2026';
        if (preg_match('/(\d{4})\s*[\/\-]\s*(\d{4})/', $row9Text, $ym)) {
            $academicYear = "{$ym[1]}/{$ym[2]}";
        } elseif (preg_match('/(\d{4})\s*[\/\-]\s*(\d{4})/', $origName, $ym)) {
            $academicYear = "{$ym[1]}/{$ym[2]}";
        }

        $row9Sem = null;
        if (stripos($row9Text, 'GENAP') !== false) {
            $row9Sem = 'genap';
        } elseif (stripos($row9Text, 'GANJIL') !== false) {
            $row9Sem = 'ganjil';
        }

        $fileSem = null;
        if (stripos($origName, 'GENAP') !== false) {
            $fileSem = 'genap';
        } elseif (stripos($origName, 'GANJIL') !== false) {
            $fileSem = 'ganjil';
        }

        $footerSem = $footer['semester_hint'];
        $semester = $row9Sem ?? $footerSem ?? $fileSem ?? 'genap';

        if ($row9Sem && $footerSem && $row9Sem !== $footerSem) {
            if ($fileSem && $fileSem === $footerSem) {
                $semester = $footerSem;
                $cleaningNotes[] = "{$origName} [{$normalizedClass}]: Header R9 tertulis SEMESTER ".strtoupper($row9Sem)." namun nama berkas & tanggal tanda tangan ({$footer['raw_date']}) menunjukkan semester ".strtoupper($footerSem)."; dikoreksi otomatis ke semester {$footerSem}.";
            } else {
                $semester = $row9Sem;
                $cleaningNotes[] = "{$origName} [{$normalizedClass}]: Tanggal footer ({$footer['raw_date']}) berbeda dengan header R9 & nama berkas; dipertahankan sebagai semester {$row9Sem}.";
            }
        }

        // 4. Parse student roster & scores (rows >= 15, ignoring helper lookup tables in cols N..Q)
        $roster = [];
        $scoredCount = 0;
        $sampleNarratives = [];
        $seq = 0;

        foreach ($rows as $rIdx => $cells) {
            if ($rIdx < 15) {
                continue;
            }
            $rawNis = $this->cleanId($cells['B'] ?? null);
            $rawNisn = $this->cleanNisn($cells['C'] ?? null);
            $rawName = $this->cleanPersonName($cells['D'] ?? null);

            if (! $rawNis || ! $rawNisn || ! $rawName || ! preg_match('/^\d{6,12}$/', $rawNis)) {
                continue;
            }

            $seq++;
            $rawOrder = trim((string) ($cells['A'] ?? ''));
            if ($rawOrder !== '' && is_numeric($rawOrder) && (int) $rawOrder !== $seq) {
                $cleaningNotes[] = "{$origName} [{$normalizedClass}]: Nomor urut salah ketik A{$rIdx}='{$rawOrder}' pada {$rawName} diperbaiki menjadi {$seq}.";
            }

            $genderRaw = strtoupper(trim((string) ($cells['E'] ?? '')));
            $gender = in_array($genderRaw, ['L', 'P'], true) ? $genderRaw : null;

            $rawScore = trim((string) ($cells['F'] ?? ''));
            $score = null;
            $strength = null;
            $guidance = null;
            $combined = null;

            if ($rawScore !== '' && $rawScore !== '-' && is_numeric($rawScore)) {
                $fScore = round((float) $rawScore, 2);
                if ($fScore >= 0 && $fScore <= 100) {
                    $score = $fScore;
                    $scoredCount++;
                    $strength = $this->cleanCompetencyText($cells['G'] ?? null, $cleaningNotes, "{$origName} [{$normalizedClass}]");
                    $guidance = $this->cleanCompetencyText($cells['H'] ?? null, $cleaningNotes, "{$origName} [{$normalizedClass}]");
                    $combined = collect([$strength, $guidance])->filter()->implode(' ') ?: null;

                    if ($strength && count($sampleNarratives) < 5) {
                        $sampleNarratives[] = $strength.' '.($guidance ?? '');
                    }

                    if ($score == 0.0) {
                        $cleaningNotes[] = "{$origName} [{$normalizedClass}]: Nilai 0 pada {$rawName} dipertahankan sesuai data asli guru mapel.";
                    }
                } else {
                    $cleaningNotes[] = "{$origName} [{$normalizedClass}]: Nilai tidak wajar F{$rIdx}={$rawScore} pada {$rawName} diabaikan.";
                }
            }

            $roster[] = [
                'row' => $rIdx,
                'order_no' => $seq,
                'nis' => $rawNis,
                'nisn' => $rawNisn,
                'name' => $rawName,
                'gender' => $gender,
                'score' => $score,
                'strength' => $strength,
                'guidance' => $guidance,
                'combined_description' => $combined,
            ];
        }

        $isScored = $scoredCount > 0;
        if ($isScored) {
            foreach ($roster as $item) {
                if ($item['score'] === null) {
                    $cleaningNotes[] = "{$origName} [{$normalizedClass}]: Baris {$item['row']} ({$item['name']}) memiliki nilai kosong dan dilewati dari nilai akhir mapel.";
                }
            }
        }

        // 5. Extract & resolve canonical subject metadata
        $rawSubject = $this->extractRawSubjectFromHeader($rows, $origName, $cleaningNotes, $normalizedClass);
        $subjectMeta = $isScored
            ? $this->resolveSubjectMetadata(
                $rawSubject,
                $footer['raw_teacher_name'],
                implode(' ', $sampleNarratives),
                $gradeLevel,
                $majorCode,
                $origName,
                $normalizedClass,
                $cleaningNotes
            )
            : null;

        return [
            'source_file' => $origName,
            'sheet_title' => $sheetTitle,
            'academic_year' => $academicYear,
            'semester' => $semester,
            'class_name' => $normalizedClass,
            'grade_level' => $gradeLevel,
            'major_code' => $majorCode,
            'is_scored' => $isScored,
            'scored_count' => $scoredCount,
            'subject_code' => $subjectMeta['code'] ?? null,
            'subject_name' => $subjectMeta['name'] ?? null,
            'subject_category' => $subjectMeta['category'] ?? null,
            'teacher_name' => $footer['teacher_name'],
            'teacher_nip' => $footer['teacher_nip'],
            'issued_place' => $footer['issued_place'],
            'issued_date' => $footer['issued_date'],
            'roster' => $roster,
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @param  array<int, string>  $merges
     * @return array<string, mixed>
     */
    protected function parseExtracurricularSheet(
        array $rows,
        array $merges,
        string $sheetTitle,
        string $origName,
        array &$cleaningNotes
    ): array {
        // Expand merged cells so every row inside a merged class block (e.g. F7:F11) gets the class value
        foreach ($merges as $range) {
            if (! preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                continue;
            }
            $startCol = Coordinate::columnIndexFromString($m[1]);
            $startRow = (int) $m[2];
            $endCol = Coordinate::columnIndexFromString($m[3]);
            $endRow = (int) $m[4];

            $topVal = $rows[$startRow][$m[1]] ?? '';
            if ($topVal === '') {
                continue;
            }

            for ($r = $startRow; $r <= $endRow; $r++) {
                for ($c = $startCol; $c <= $endCol; $c++) {
                    $colStr = Coordinate::stringFromColumnIndex($c);
                    if (empty($rows[$r][$colStr])) {
                        $rows[$r][$colStr] = $topVal;
                    }
                }
            }
        }

        $ekskulName = 'Ekstrakurikuler';
        for ($r = 1; $r <= 4; $r++) {
            foreach ($rows[$r] ?? [] as $val) {
                if (preg_match('/Ekstrakurikuler\s+(.+)$/iu', trim($val), $em)) {
                    $ekskulName = trim($em[1]);
                    break 2;
                }
            }
        }
        if ($ekskulName === 'Ekstrakurikuler' && preg_match('/EKSKUL[_\s\-]+([A-Za-z0-9]+)/i', $origName, $fm)) {
            $ekskulName = strtoupper($fm[1]);
        }

        $targetEndYear = null;
        if (preg_match('/(20\d{2})/', $origName, $ym)) {
            $targetEndYear = (int) $ym[1];
        }
        $academicYearHint = $targetEndYear ? ($targetEndYear - 1)."/{$targetEndYear}" : '2025/2026';

        $records = [];
        $lastClassInSection = null;
        $maxRow = empty($rows) ? 0 : max(array_keys($rows));

        for ($r = 5; $r <= $maxRow; $r++) {
            $cells = $rows[$r] ?? [];
            if (empty($cells)) {
                continue;
            }

            $colB = trim((string) ($cells['B'] ?? ''));
            $colC = trim((string) ($cells['C'] ?? ''));
            $colD = trim((string) ($cells['D'] ?? ''));
            $colE = trim((string) ($cells['E'] ?? ''));
            $colF = trim((string) ($cells['F'] ?? ''));

            // Reset carry-over class when hitting a new table header ("NO | NAMA | NILAI | Kelas XI")
            if (strcasecmp($colB, 'NO') === 0 || strcasecmp($colD, 'PREDIKAT') === 0) {
                $lastClassInSection = null;

                continue;
            }

            if ($colC === '' || ! is_numeric($colB)) {
                continue;
            }

            if ($colF !== '' && ! preg_match('/^Kelas\s+(X|XI|XII|XIII)$/iu', $colF)) {
                $lastClassInSection = $this->normalizeClassName($colF);
            }

            $className = $lastClassInSection;
            $predicate = strtoupper($colD) ?: 'B';
            $notes = $colE !== ''
                ? mb_convert_case(mb_strtolower($colE, 'UTF-8'), MB_CASE_TITLE, 'UTF-8')
                : $this->defaultEkskulNotesFromPredicate($predicate);

            $records[] = [
                'row' => $r,
                'student_name' => $colC,
                'normalized_name' => $this->normalizeComparableName($colC),
                'class_name' => $className,
                'predicate' => $predicate,
                'notes' => $notes,
            ];
        }

        $cleaningNotes[] = "{$origName} [{$sheetTitle}]: Sel kelas tergabung (merged cells) pada daftar nilai ekskul {$ekskulName} berhasil diekspansi untuk ".count($records).' siswa.';

        return [
            'source_file' => $origName,
            'sheet_title' => $sheetTitle,
            'ekskul_name' => $ekskulName,
            'academic_year' => $academicYearHint,
            'semester' => 'genap',
            'records' => $records,
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array{
     *   raw_teacher_name: ?string,
     *   teacher_name: ?string,
     *   teacher_nip: ?string,
     *   issued_place: string,
     *   issued_date: ?string,
     *   raw_date: ?string,
     *   semester_hint: ?string
     * }
     */
    protected function extractSubjectSheetFooter(array $rows): array
    {
        $rawTeacherName = null;
        $teacherName = null;
        $teacherNip = null;
        $issuedPlace = 'Garut';
        $issuedDate = null;
        $rawDate = null;
        $semesterHint = null;

        $months = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];

        $maxRow = empty($rows) ? 0 : max(array_keys($rows));
        for ($r = 45; $r <= $maxRow; $r++) {
            $cells = $rows[$r] ?? [];
            if (isset($cells['B']) && preg_match('/^\d{6,12}$/', $cells['B'])) {
                continue;
            }

            foreach ($cells as $col => $val) {
                $trimmed = trim($val);
                if ($trimmed === '' || preg_match('/\.{4,}|…+/u', $trimmed)) {
                    continue;
                }

                // Match "Garut, 17 Juni 2026" or "Garut, Juni 2026"
                if (preg_match('/^([A-Za-z\s]+),\s*(?:(\d{1,2})\s+)?([A-Za-z]+)\s+(20\d{2})$/u', $trimmed, $dm)) {
                    $monNum = $months[strtolower($dm[3])] ?? null;
                    if ($monNum) {
                        $rawDate = trim($trimmed);
                        $issuedPlace = trim($dm[1]);
                        $day = ! empty($dm[2]) ? (int) $dm[2] : 20;
                        $year = (int) $dm[4];
                        $issuedDate = Carbon::createFromDate($year, $monNum, min(28, max(1, $day)))->format('Y-m-d');
                        if (in_array($monNum, [5, 6, 7], true)) {
                            $semesterHint = 'genap';
                        } elseif (in_array($monNum, [11, 12, 1], true)) {
                            $semesterHint = 'ganjil';
                        }
                    }
                }

                if (stripos($trimmed, 'Guru Mata Pelajaran') !== false) {
                    for ($nr = $r + 2; $nr <= min($maxRow, $r + 6); $nr++) {
                        $cand = trim((string) ($rows[$nr][$col] ?? ''));
                        if ($cand === '' || str_starts_with(strtoupper($cand), 'NIP') || preg_match('/\.{4,}|…+/u', $cand)) {
                            continue;
                        }
                        $rawTeacherName = $cand;
                        $teacherName = $this->normalizeTeacherName($cand);

                        $nipLine = trim((string) ($rows[$nr + 1][$col] ?? ''));
                        $digits = preg_replace('/\D+/', '', $nipLine) ?? '';
                        if (strlen($digits) >= 8) {
                            $teacherNip = $digits;
                        }
                        break;
                    }
                }
            }
        }

        return [
            'raw_teacher_name' => $rawTeacherName,
            'teacher_name' => $teacherName,
            'teacher_nip' => $teacherNip,
            'issued_place' => $issuedPlace,
            'issued_date' => $issuedDate,
            'raw_date' => $rawDate,
            'semester_hint' => $semesterHint,
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    protected function extractRawSubjectFromHeader(
        array $rows,
        string $origName,
        array &$cleaningNotes,
        string $className
    ): ?string {
        $row11 = $rows[11] ?? [];
        $foundInSpillCell = false;

        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
            $raw = trim((string) ($row11[$col] ?? ''));
            if ($raw === '' || stripos($raw, 'Kelas') !== false) {
                continue;
            }
            $stripped = preg_replace('/^Mata\s*Pelajaran\s*:\s*/iu', '', $raw) ?? $raw;
            $stripped = trim(preg_replace('/\.{3,}|…+/u', '', $stripped) ?? '');
            if ($stripped !== '') {
                if ($col !== 'A') {
                    $foundInSpillCell = true;
                }
                if ($foundInSpillCell) {
                    $cleaningNotes[] = "{$origName} [{$className}]: Nama mata pelajaran '{$stripped}' ditemukan pada sel {$col}11 (sel A11 masih berisi titik-titik template).";
                }

                return $stripped;
            }
        }

        return null;
    }

    /**
     * @return array{code: string, name: string, category: string}
     */
    protected function resolveSubjectMetadata(
        ?string $rawSubject,
        ?string $rawTeacherName,
        string $sampleNarratives,
        int $gradeLevel,
        string $majorCode,
        string $origName,
        string $className,
        array &$cleaningNotes
    ): array {
        $subjectCandidate = trim((string) $rawSubject);

        // Detect teacher-name swap in "Mata Pelajaran : MUSTOPA" or missing subject header
        if (
            $subjectCandidate === ''
            || ($rawTeacherName && strcasecmp($subjectCandidate, trim($rawTeacherName)) === 0)
        ) {
            $inferred = $this->inferSubjectFromCompetencyText($sampleNarratives, $origName);
            $cleaningNotes[] = "{$origName} [{$className}]: Header 'Mata Pelajaran : {$subjectCandidate}' terdeteksi sebagai nama pengampu/kosong; diidentifikasi otomatis dari deskripsi capaian kompetensi sebagai '{$inferred}'.";
            $subjectCandidate = $inferred;
        }

        $lower = mb_strtolower(preg_replace('/\s+/', ' ', $subjectCandidate) ?? '', 'UTF-8');

        if (str_contains($lower, 'agama') || str_contains($lower, 'pai') || str_contains($lower, 'budi pekerti')) {
            return ['code' => "UMM-PAI-{$gradeLevel}", 'name' => 'Pendidikan Agama dan Budi Pekerti', 'category' => 'umum'];
        }
        if (str_contains($lower, 'pancasila') || str_contains($lower, 'ppkn') || $lower === 'pkn') {
            return ['code' => "UMM-PKN-{$gradeLevel}", 'name' => 'Pendidikan Pancasila', 'category' => 'umum'];
        }
        if (str_contains($lower, 'bahasa indonesia') || str_contains($lower, 'b. indonesia')) {
            return ['code' => "UMM-BIND-{$gradeLevel}", 'name' => 'Bahasa Indonesia', 'category' => 'umum'];
        }
        if (str_contains($lower, 'penjas') || str_contains($lower, 'pjok') || str_contains($lower, 'jasmani')) {
            return ['code' => "UMM-PJOK-{$gradeLevel}", 'name' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'category' => 'umum'];
        }
        if (str_contains($lower, 'sejarah')) {
            return ['code' => "UMM-SEJ-{$gradeLevel}", 'name' => 'Sejarah', 'category' => 'umum'];
        }
        if (str_contains($lower, 'seni')) {
            return ['code' => "UMM-SBD-{$gradeLevel}", 'name' => 'Seni Budaya', 'category' => 'umum'];
        }
        if (str_contains($lower, 'jepang')) {
            return ['code' => "UMM-BJEP-{$gradeLevel}", 'name' => 'Bahasa Jepang', 'category' => 'umum'];
        }
        if (str_contains($lower, 'jerman')) {
            return ['code' => "UMM-BJER-{$gradeLevel}", 'name' => 'Bahasa Jerman', 'category' => 'umum'];
        }
        if (str_contains($lower, 'sunda')) {
            return ['code' => "UMM-BSUN-{$gradeLevel}", 'name' => 'Bahasa Sunda', 'category' => 'umum'];
        }
        if (str_contains($lower, 'matematika')) {
            return ['code' => "KEJ-MTK-{$gradeLevel}", 'name' => 'Matematika', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'inggris')) {
            return ['code' => "KEJ-BING-{$gradeLevel}", 'name' => 'Bahasa Inggris', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'informatika')) {
            return ['code' => "KEJ-INF-{$gradeLevel}", 'name' => 'Informatika', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'ipas') || str_contains($lower, 'pengetahuan alam dan sosial')) {
            return ['code' => "KEJ-IPAS-{$gradeLevel}", 'name' => 'Projek Ilmu Pengetahuan Alam dan Sosial', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'dasar-dasar') || str_contains($lower, 'ddpk')) {
            return ['code' => "{$majorCode}-DDPK-{$gradeLevel}", 'name' => 'Dasar-Dasar Program Keahlian Geologi Pertambangan', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'konsentrasi keahlian')) {
            return ['code' => "{$majorCode}-KK-{$gradeLevel}", 'name' => 'Konsentrasi Keahlian Geologi Pertambangan', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'projek kreatif') || str_contains($lower, 'kewirausahaan') || $lower === 'pkk') {
            return ['code' => "{$majorCode}-PKK-{$gradeLevel}", 'name' => 'Projek Kreatif dan Kewirausahaan', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'praktik kerja lapangan') || $lower === 'pkl') {
            return ['code' => "{$majorCode}-PKL-{$gradeLevel}", 'name' => 'Praktik Kerja Lapangan', 'category' => 'kejuruan'];
        }
        if (str_contains($lower, 'pilihan')) {
            return ['code' => "{$majorCode}-MPP-{$gradeLevel}", 'name' => 'Mata Pelajaran Pilihan (Ilmu Ukur Tanah)', 'category' => 'kejuruan'];
        }

        $shortSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $subjectCandidate) ?: 'MAPEL', 0, 6));

        return [
            'code' => "UMM-{$shortSlug}-{$gradeLevel}",
            'name' => $subjectCandidate,
            'category' => 'umum',
        ];
    }

    protected function inferSubjectFromCompetencyText(string $narratives, string $origName): string
    {
        $haystack = mb_strtolower($narratives.' '.$origName, 'UTF-8');

        if (
            str_contains($haystack, 'iman')
            || str_contains($haystack, 'islam')
            || str_contains($haystack, 'ulama')
            || str_contains($haystack, 'qur')
            || str_contains($haystack, 'q.s')
            || str_contains($haystack, 'baqarah')
            || str_contains($haystack, 'imran')
            || str_contains($haystack, 'ibrahim')
            || str_contains($haystack, 'munapik')
            || str_contains($haystack, 'munafik')
            || str_contains($haystack, 'syariah')
            || str_contains($haystack, 'akhlak')
        ) {
            return 'Pendidikan Agama dan Budi Pekerti';
        }
        if (str_contains($haystack, 'pancasila') || str_contains($haystack, 'nkri') || str_contains($haystack, 'lembaga negara')) {
            return 'Pendidikan Pancasila';
        }
        if (str_contains($haystack, 'katakana') || str_contains($haystack, 'hiragana') || str_contains($haystack, 'jepang')) {
            return 'Bahasa Jepang';
        }
        if (str_contains($haystack, 'sunda') || str_contains($haystack, 'kawih') || str_contains($haystack, 'aksara')) {
            return 'Bahasa Sunda';
        }
        if (str_contains($haystack, 'trigonometri') || str_contains($haystack, 'turunan') || str_contains($haystack, 'kuadrat')) {
            return 'Matematika';
        }
        if (str_contains($haystack, 'discussion teks') || str_contains($haystack, 'english')) {
            return 'Bahasa Inggris';
        }
        if (str_contains($haystack, 'terampil gerak') || str_contains($haystack, 'kebugaran')) {
            return 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
        }

        return 'Mata Pelajaran Umum';
    }

    protected function resolveOrCreateRosterStudent(
        School $school,
        Major $major,
        SchoolClass $schoolClass,
        array $stRow,
        array &$stats,
        ?string &$hashedDefaultPassword
    ): ?Student {
        $nisn = $stRow['nisn'];
        $nis = $stRow['nis'];

        $existing = Student::withoutGlobalScopes()
            ->where('nisn', $nisn)
            ->first();

        if ($existing && (int) $existing->school_id !== (int) $school->id) {
            $stats['cleaning_notes'][] = "Siswa NISN {$nisn} ({$stRow['name']}) dilewati karena sudah terdaftar di sekolah lain.";

            return null;
        }

        if (! $existing && $nis) {
            $existing = Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('nis', $nis)
                ->first();
        }

        $entryYear = $this->inferEntryYearFromNis($nis, (int) $schoolClass->grade_level);

        if ($existing) {
            if ($existing->user && $existing->user->name !== $stRow['name']) {
                $existing->user->update(['name' => $stRow['name']]);
            }
            $updates = [
                'major_id' => $existing->major_id ?: $major->id,
                'nis' => $nis ?: $existing->nis,
            ];
            if ($stRow['gender'] && ! $existing->gender) {
                $updates['gender'] = $stRow['gender'];
            }
            if (! $existing->entry_year && $entryYear) {
                $updates['entry_year'] = $entryYear;
            }
            $existing->update($updates);
            $stats['students_updated']++;

            return $existing;
        }

        if ($school->max_students > 0) {
            $activeCount = Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('status', 'aktif')
                ->count();
            if ($activeCount >= $school->max_students) {
                $stats['cleaning_notes'][] = "Siswa NISN {$nisn} ({$stRow['name']}) dilewati karena kuota maksimal siswa aktif sekolah ({$school->max_students}) telah penuh.";

                return null;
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
            'name' => $stRow['name'],
            'email' => $email,
            'password' => $hashedDefaultPassword,
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $student = Student::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'major_id' => $major->id,
            'current_class_id' => $schoolClass->id,
            'nis' => $nis ?: $nisn,
            'nisn' => $nisn,
            'gender' => $stRow['gender'],
            'entry_year' => $entryYear,
            'status' => 'aktif',
        ]);
        $stats['students_created']++;

        return $student;
    }

    protected function schoolEmailDomain(School $school): string
    {
        if ($school->npsn === '20209203' || $school->slug === 'smkn-2-garut') {
            return 'smkn2garut.vokalearn.id';
        }

        $slug = preg_replace('/[^a-z0-9-]+/', '', strtolower((string) ($school->slug ?: $school->npsn ?: 'sekolah')));

        return ($slug ?: 'sekolah').'.vokalearn.id';
    }

    /**
     * Carry forward homeroom teacher assignment when a cohort advances to the next grade class
     * (e.g. XI GP 1 -> XII GP 1) and the destination class does not yet have a homeroom teacher assigned.
     *
     * @param  array<int, int>  $touchedClassIds
     */
    protected function syncPromotedHomeroomTeachers(School $school, array $touchedClassIds): void
    {
        $classes = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereIn('id', $touchedClassIds)
            ->whereNull('homeroom_teacher_id')
            ->get();

        foreach ($classes as $cls) {
            if (! preg_match('/^(XI|XII|XIII)\s+(.+)$/i', $cls->name, $m)) {
                continue;
            }
            $prevRoman = match (strtoupper($m[1])) {
                'XIII' => 'XII',
                'XII' => 'XI',
                'XI' => 'X',
                default => null,
            };
            if (! $prevRoman) {
                continue;
            }

            $prevClass = SchoolClass::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('name', "{$prevRoman} {$m[2]}")
                ->whereNotNull('homeroom_teacher_id')
                ->first();

            if ($prevClass && $prevClass->homeroom_teacher_id) {
                $cls->update(['homeroom_teacher_id' => $prevClass->homeroom_teacher_id]);
            }
        }
    }

    /**
     * Update active students' current_class_id to their 2025/2026 class and mark withdrawn cohort members cleanly.
     *
     * @param  array<int, array{year_name: string, semester: string, class_id: int, grade_level: int}>  $studentLatestClassInLatestYear
     * @param  array<string, array<int, int>>  $rosterPresence
     * @param  array<string, mixed>  $stats
     */
    protected function applyCohortProgression(
        School $school,
        array $studentLatestClassInLatestYear,
        array $rosterPresence,
        array &$stats
    ): void {
        $latestGlobalYear = collect($studentLatestClassInLatestYear)->max('year_name');
        if (! $latestGlobalYear) {
            return;
        }

        // Identify classes that have BOTH ganjil and genap rosters in $latestGlobalYear
        $classesWithGenap = [];
        foreach ($rosterPresence as $key => $map) {
            [$yr, $cid, $sem] = explode('|', $key);
            if ($yr === $latestGlobalYear && $sem === 'genap' && count($map) > 0) {
                $classesWithGenap[(int) $cid] = $map;
            }
        }

        $activeStudentIdsInLatestYear = [];

        foreach ($studentLatestClassInLatestYear as $studentId => $info) {
            if ($info['year_name'] !== $latestGlobalYear) {
                continue;
            }

            $cid = $info['class_id'];
            $ganjilScores = $rosterPresence["{$latestGlobalYear}|{$cid}|ganjil"][$studentId] ?? 0;
            $inGenap = isset($classesWithGenap[$cid]) && array_key_exists($studentId, $classesWithGenap[$cid]);

            // Student appeared only in Ganjil with 0 subject scores and was removed from Genap roster -> withdrawn
            if (isset($classesWithGenap[$cid]) && ! $inGenap && $ganjilScores === 0) {
                $stModel = Student::withoutGlobalScopes()->with('user')->find($studentId);
                if ($stModel && $stModel->status !== 'keluar') {
                    $stModel->update([
                        'current_class_id' => null,
                        'status' => 'keluar',
                    ]);
                    $stModel->user?->update(['is_active' => false]);
                    $stats['students_marked_left']++;
                }

                continue;
            }

            Student::withoutGlobalScopes()->where('id', $studentId)->update([
                'current_class_id' => $cid,
                'status' => 'aktif',
            ]);
            User::whereHas('student', fn ($q) => $q->withoutGlobalScopes()->where('id', $studentId))
                ->update(['is_active' => true]);
            $activeStudentIdsInLatestYear[$studentId] = true;
        }

        // Check prior-cohort students (e.g. IHSAN MAULANA from 2023 cohort in XI GP 1) whose class is now occupied
        // by a newer cohort in $latestGlobalYear, and who have no enrollment in $latestGlobalYear
        $occupiedClassIds = collect($studentLatestClassInLatestYear)
            ->where('year_name', $latestGlobalYear)
            ->pluck('class_id')
            ->unique()
            ->values();

        if ($occupiedClassIds->isNotEmpty()) {
            $domain = $this->schoolEmailDomain($school);
            $staleStudents = Student::withoutGlobalScopes()
                ->with('user')
                ->where('school_id', $school->id)
                ->whereIn('current_class_id', $occupiedClassIds)
                ->where('status', 'aktif')
                ->whereNotIn('id', array_keys($activeStudentIdsInLatestYear))
                ->whereHas('user', fn ($u) => $u->where('email', 'like', "%@siswa.{$domain}"))
                ->get();

            foreach ($staleStudents as $stale) {
                $stale->update([
                    'current_class_id' => null,
                    'status' => 'keluar',
                ]);
                $stale->user?->update(['is_active' => false]);
                $stats['students_marked_left']++;
            }
        }

        // Purge empty 0-grade future placeholder ReportCards whose class grade_level regresses behind an earlier real ReportCard
        foreach (array_keys($activeStudentIdsInLatestYear) as $stuId) {
            $studentRcs = ReportCard::withoutGlobalScopes()
                ->with(['academicYear', 'schoolClass'])
                ->where('student_id', $stuId)
                ->get();

            $maxRealGrade = $studentRcs
                ->filter(fn (ReportCard $rc) => SubjectFinalGrade::withoutGlobalScopes()
                    ->where('student_id', $stuId)
                    ->where('academic_year_id', $rc->academic_year_id)
                    ->exists())
                ->max(fn (ReportCard $rc) => (int) ($rc->schoolClass?->grade_level ?? 0));

            if ($maxRealGrade > 0) {
                foreach ($studentRcs as $rc) {
                    $rcGrade = (int) ($rc->schoolClass?->grade_level ?? 0);
                    $rcYear = (string) ($rc->academicYear?->name ?? '');
                    if ($rcYear > $latestGlobalYear && $rcGrade < $maxRealGrade) {
                        $hasAnyGrades = SubjectFinalGrade::withoutGlobalScopes()
                            ->where('student_id', $stuId)
                            ->where('academic_year_id', $rc->academic_year_id)
                            ->exists();
                        if (! $hasAnyGrades) {
                            $rc->delete();
                        }
                    }
                }
            }
        }
    }

    protected function upsertStudentReportCard(
        School $school,
        AcademicYear $academicYear,
        SchoolClass $schoolClass,
        Student $student,
        string $issuedPlace,
        ?string $issuedDate
    ): ReportCard {
        $existing = ReportCard::withoutGlobalScopes()
            ->where('academic_year_id', $academicYear->id)
            ->where('student_id', $student->id)
            ->first();

        $schoolClass->loadMissing('major');
        $maxGrade = $schoolClass->major?->maxGradeLevel() ?? 12;
        $decision = $existing?->promotion_decision ?? (
            $academicYear->semester === 'ganjil'
                ? 'lanjut_semester'
                : ((int) $schoolClass->grade_level >= $maxGrade ? 'lulus' : 'naik_kelas')
        );

        $headmasterTitle = $existing?->headmaster_title
            ?? (stripos((string) $school->headmaster_name, 'Nur Al Purkon') !== false ? 'Plt Kepala Sekolah' : 'Kepala Sekolah');

        return ReportCard::withoutGlobalScopes()->updateOrCreate(
            [
                'academic_year_id' => $academicYear->id,
                'student_id' => $student->id,
            ],
            [
                'school_id' => $school->id,
                'class_id' => $schoolClass->id,
                'homeroom_teacher_id' => $existing?->homeroom_teacher_id ?? $schoolClass->homeroom_teacher_id,
                'headmaster_title' => $headmasterTitle,
                'headmaster_name' => $existing?->headmaster_name ?? $school->headmaster_name,
                'headmaster_nip' => $existing?->headmaster_nip ?? $school->headmaster_nip,
                'phase' => $schoolClass->phase,
                'sick_days' => $existing?->sick_days ?? 0,
                'permission_days' => $existing?->permission_days ?? 0,
                'absent_days' => $existing?->absent_days ?? 0,
                'extracurriculars' => $existing?->extracurriculars ?? [],
                'achievements' => $existing?->achievements ?? [],
                'pkl_summary' => $existing?->pkl_summary ?? null,
                'homeroom_notes' => $existing?->homeroom_notes ?? 'Terus tingkatkan kedisiplinan dan kompetensi kejuruan.',
                'promotion_decision' => $decision,
                'issued_place' => $existing?->issued_place ?: ($issuedPlace ?: 'Garut'),
                'issued_date' => $existing?->issued_date?->format('Y-m-d') ?? $issuedDate ?? $academicYear->end_date?->format('Y-m-d'),
                'verification_token' => $existing?->verification_token ?? Str::upper(Str::random(16)),
                'published_at' => $existing?->published_at ?? now(),
                'pdf_path' => null,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $exSheet
     * @param  array<string, AcademicYear>  $touchedAcademicYears
     * @param  array<string, mixed>  $stats
     */
    protected function importExtracurricularSheetToDb(
        School $school,
        array $exSheet,
        array &$touchedAcademicYears,
        array &$stats,
        ?array $normalizedAllowed = null
    ): void {
        $yearName = $exSheet['academic_year'];
        $semester = $exSheet['semester'];
        $academicYear = $this->resolveOrCreateAcademicYear($school, $yearName, $semester);
        $touchedAcademicYears["{$yearName} ({$semester})"] = $academicYear;

        $classesByName = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->get()
            ->keyBy(fn (SchoolClass $c) => strtoupper($this->normalizeClassName($c->name)));

        $allowedClassIds = null;
        if ($normalizedAllowed !== null) {
            $allowedClassIds = $classesByName
                ->filter(fn (SchoolClass $_c, string $normName) => in_array($normName, $normalizedAllowed, true))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        $studentsInSchool = Student::withoutGlobalScopes()
            ->with(['user', 'currentClass'])
            ->where('school_id', $school->id)
            ->get();

        foreach ($exSheet['records'] as $rec) {
            $stats['ekskul_rows_parsed']++;

            if ($normalizedAllowed !== null && ! empty($rec['class_name'])) {
                $normRecClass = strtoupper($this->normalizeClassName((string) $rec['class_name']));
                if (! in_array($normRecClass, $normalizedAllowed, true)) {
                    $stats['ekskul_unmatched_other_majors']++;

                    continue;
                }
            }

            $targetClass = $rec['class_name']
                ? ($classesByName->get(strtoupper($rec['class_name'])) ?? null)
                : null;

            $matchedStudent = $this->findMatchingStudentForEkskul($studentsInSchool, $rec['normalized_name'], $targetClass?->id, $academicYear->id);

            if (! $matchedStudent) {
                $stats['ekskul_unmatched_other_majors']++;

                continue;
            }

            if ($allowedClassIds !== null) {
                $inAllowedCurrent = $matchedStudent->current_class_id && in_array((int) $matchedStudent->current_class_id, $allowedClassIds, true);
                $inAllowedHistorical = ! $inAllowedCurrent && StudentEnrollment::withoutGlobalScopes()
                    ->where('student_id', $matchedStudent->id)
                    ->whereIn('class_id', $allowedClassIds)
                    ->exists();
                if (! $inAllowedCurrent && ! $inAllowedHistorical) {
                    $stats['ekskul_unmatched_other_majors']++;

                    continue;
                }
            }

            $reportCard = ReportCard::withoutGlobalScopes()
                ->where('academic_year_id', $academicYear->id)
                ->where('student_id', $matchedStudent->id)
                ->first();

            if (! $reportCard) {
                $studentClass = $targetClass ?? $matchedStudent->currentClass;
                if (! $studentClass) {
                    $stats['ekskul_unmatched_other_majors']++;

                    continue;
                }
                $reportCard = $this->upsertStudentReportCard($school, $academicYear, $studentClass, $matchedStudent, 'Garut', null);
            }

            $extras = is_array($reportCard->extracurriculars) ? array_values($reportCard->extracurriculars) : [];
            $updatedExisting = false;
            foreach ($extras as &$item) {
                if (isset($item['name']) && strcasecmp((string) $item['name'], $exSheet['ekskul_name']) === 0) {
                    $item['predicate'] = $rec['predicate'];
                    $item['notes'] = $rec['notes'];
                    $updatedExisting = true;
                    break;
                }
            }
            unset($item);

            if (! $updatedExisting) {
                $extras[] = [
                    'name' => $exSheet['ekskul_name'],
                    'predicate' => $rec['predicate'],
                    'notes' => $rec['notes'],
                ];
            }

            $reportCard->update([
                'extracurriculars' => $extras,
                'pdf_path' => null,
            ]);

            $stats['ekskul_matched']++;
        }
    }

    /**
     * @param  Collection<int, Student>  $students
     */
    protected function findMatchingStudentForEkskul(
        $students,
        string $normalizedTargetName,
        ?int $targetClassId,
        int $academicYearId
    ): ?Student {
        if ($normalizedTargetName === '') {
            return null;
        }

        $candidates = $students;
        if ($targetClassId) {
            $enrolledIds = StudentEnrollment::withoutGlobalScopes()
                ->where('academic_year_id', $academicYearId)
                ->where('class_id', $targetClassId)
                ->pluck('student_id')
                ->all();

            $classScoped = $students->filter(function (Student $s) use ($targetClassId, $enrolledIds) {
                return (int) $s->current_class_id === $targetClassId || in_array($s->id, $enrolledIds, true);
            });

            if ($classScoped->isNotEmpty()) {
                $candidates = $classScoped;
            } else {
                // Target class exists in sheet (e.g. X FARMASI 1) but has 0 students in DB: avoid false-positive match across majors
                return null;
            }
        }

        foreach ($candidates as $st) {
            $candNorm = $this->normalizeComparableName($st->user?->name ?? '');
            if ($candNorm === $normalizedTargetName) {
                return $st;
            }
        }

        return null;
    }

    protected function normalizeComparableName(string $name): string
    {
        $upper = mb_strtoupper(trim($name), 'UTF-8');
        $upper = preg_replace('/\b(MOCHAMMAD|MOCHAMAD|MUHAMMAD|MUHAMAD|MOHAMMAD|MOHAMAD|MOCH\.?|MUH\.?|M\.)\b/u', 'M', $upper) ?? $upper;
        $upper = preg_replace('/[^A-Z0-9\s]/u', ' ', $upper) ?? $upper;

        return trim(preg_replace('/\s+/', ' ', $upper) ?? '');
    }

    protected function defaultEkskulNotesFromPredicate(string $predicate): string
    {
        return match (strtoupper($predicate)) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup Baik',
            default => 'Baik',
        };
    }

    protected function normalizeClassName(string $raw): string
    {
        $clean = strtoupper(trim(preg_replace('/\s+/', ' ', $raw) ?? ''));
        $clean = preg_replace('/^(XIII|XII|XI|X)\s*([A-Z]{2,})\s*(\d+)$/', '$1 $2 $3', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * @return array{0: int, 1: string}
     */
    protected function parseGradeAndMajorFromClass(string $normalizedClass): array
    {
        if (preg_match('/^(XIII|XII|XI|X)\s+([A-Z0-9]+)(?:\s+\d+)?$/', $normalizedClass, $m)) {
            $grade = match ($m[1]) {
                'X' => 10,
                'XI' => 11,
                'XII' => 12,
                'XIII' => 13,
                default => 10,
            };

            return [$grade, $m[2]];
        }

        return [12, 'GP'];
    }

    protected function inferEntryYearFromNis(?string $nis, int $gradeLevel): int
    {
        if ($nis && preg_match('/^(\d{2})(\d{2})\d{4,}$/', $nis, $m)) {
            $y1 = (int) $m[1];
            $y2 = (int) $m[2];
            if ($y2 === $y1 + 1) {
                return 2000 + $y1;
            }
        }

        return 2025 - max(0, $gradeLevel - 10);
    }

    protected function normalizeTeacherName(string $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
        if ($clean === mb_strtoupper($clean, 'UTF-8') && ! str_contains($clean, '.')) {
            return mb_convert_case(mb_strtolower($clean, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        $clean = preg_replace('/\bS\.pd\.?\b/i', 'S.Pd.', $clean) ?? $clean;
        $clean = preg_replace('/\bM\.pd\.?\b/i', 'M.Pd.', $clean) ?? $clean;

        return $clean;
    }

    protected function cleanCompetencyText(?string $val, ?array &$cleaningNotes = null, string $contextLabel = 'Sheet Mapel'): ?string
    {
        if ($val === null) {
            return null;
        }
        $s = preg_replace('/\s+/', ' ', trim($val)) ?? '';
        if ($s === '' || $s === '-' || $s === '0' || str_starts_with($s, '#')) {
            return null;
        }
        if (preg_match('/(\.{4,}|…{2,}|…\.{2,})/u', $s)) {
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

    protected function cleanPersonName(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $s = preg_replace('/\s+/', ' ', trim($val)) ?? '';
        if ($s === '' || $s === '-' || $s === '0') {
            return null;
        }

        return mb_convert_case($s, MB_CASE_UPPER, 'UTF-8');
    }

    protected function cleanId(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $s = preg_replace('/[^0-9A-Za-z]/', '', trim($val)) ?? '';

        return $s !== '' ? $s : null;
    }

    protected function cleanNisn(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', trim($val)) ?? '';
        if ($digits === '') {
            return null;
        }

        return strlen($digits) < 10 ? str_pad($digits, 10, '0', STR_PAD_LEFT) : $digits;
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
        $endDate = $semester === 'ganjil' ? "{$y1}-12-22" : "{$y2}-06-26";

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

    protected function resolveOrCreateMajor(School $school, string $majorCode): Major
    {
        $code = strtoupper(trim($majorCode)) ?: 'GP';
        $major = Major::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('code', $code)
            ->first();

        if ($major) {
            return $major;
        }

        $names = [
            'GP' => 'Geologi Pertambangan',
        ];

        return Major::create([
            'school_id' => $school->id,
            'code' => $code,
            'name' => $names[$code] ?? "Program Keahlian {$code}",
            'program_duration_years' => $code === 'GP' ? 4 : 3,
        ]);
    }

    protected function resolveOrCreateClass(
        School $school,
        Major $major,
        int $gradeLevel,
        string $name
    ): SchoolClass {
        $cls = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('name', $name)
            ->first();

        if ($cls) {
            return $cls;
        }

        return SchoolClass::create([
            'school_id' => $school->id,
            'major_id' => $major->id,
            'homeroom_teacher_id' => null,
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

    protected function resolveOrCreateSubjectTeacher(
        School $school,
        string $name,
        ?string $nip,
        string $specialization,
        ?string &$hashedDefaultPassword
    ): Teacher {
        if ($nip) {
            $byNip = Teacher::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('nip', $nip)
                ->first();
            if ($byNip) {
                return $byNip;
            }
        }

        $baseName = trim(preg_replace('/,.*$/', '', $name) ?? $name);
        $baseName = trim(preg_replace('/\b(S\.Pd\.?|M\.Pd\.?|S\.T\.?|M\.T\.?|Drs\.?)\b/iu', '', $baseName) ?? $baseName);

        if ($baseName !== '') {
            $byName = Teacher::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$baseName}%"))
                ->first();
            if ($byName) {
                if ($nip && ! $byName->nip) {
                    $byName->update(['nip' => $nip]);
                }

                return $byName;
            }
        }

        $domain = $this->schoolEmailDomain($school);
        $slug = Str::slug($baseName ?: $name, '.') ?: 'guru';
        $email = "{$slug}@{$domain}";
        if (User::where('email', $email)->exists()) {
            $email = "{$slug}.".strtolower(Str::random(3))."@{$domain}";
        }

        $hashedDefaultPassword ??= Hash::make('password');
        $user = User::create([
            'school_id' => $school->id,
            'name' => $name,
            'email' => $email,
            'password' => $hashedDefaultPassword,
            'role' => 'guru-mapel',
            'is_active' => true,
        ]);

        return Teacher::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'nip' => $nip,
            'specialization' => $specialization,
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

    /**
     * Load all sheets (both visible & hidden) along with merged cell ranges via shared XlsxSheetReader.
     *
     * @return array<int, array{name: string, state: string, rows: array<int, array<string, string>>, merges: array<int, string>}>
     */
    protected function loadWorkbookWithMerges(string $filePath): array
    {
        return app(XlsxSheetReader::class)->loadWithMerges($filePath, trimValues: true);
    }
}
