<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class HomeroomLegerService
{
    /**
     * Canonical ordering prefixes for SMK Umum & Kejuruan subjects.
     *
     * @var array<int, string>
     */
    protected const SUBJECT_ORDER_PREFIXES = [
        'UMM-PAI',
        'UMM-PKN',
        'UMM-BIND',
        'UMM-PJOK',
        'UMM-SEJ',
        'UMM-SBD',
        'UMM-BASING',
        'UMM-BJER',
        'UMM-BJEP',
        'UMM-BSUN',
        'UMM-MULOK',
        'KEJ-MTK',
        'KEJ-BING',
        'KEJ-INF',
        'KEJ-IPAS',
        '-DDPK',
        '-KK',
        '-PKK',
        '-PKL',
        '-MPP',
    ];

    public function __construct(
        protected AuditService $audit,
        protected RaportLegerSyncService $masterSync
    ) {}

    /**
     * @return Collection<int, SchoolClass>
     */
    public function resolveAccessibleClasses(User $user): Collection
    {
        if ($user->role === 'admin-sekolah') {
            return SchoolClass::with(['major', 'homeroomTeacher.user'])
                ->where('school_id', $user->school_id)
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get();
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return collect();
        }

        return SchoolClass::with(['major', 'homeroomTeacher.user'])
            ->where('school_id', $user->school_id)
            ->where('homeroom_teacher_id', $teacher->id)
            ->orderByDesc('grade_level')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Student>
     */
    public function resolveCohortStudents(SchoolClass $selectedClass): Collection
    {
        $active = Student::with(['user', 'currentClass', 'major'])
            ->where('school_id', $selectedClass->school_id)
            ->where('current_class_id', $selectedClass->id)
            ->active()
            ->get();

        if ($active->isEmpty()) {
            $latestRcYearId = ReportCard::withoutGlobalScopes()
                ->where('school_id', $selectedClass->school_id)
                ->where('class_id', $selectedClass->id)
                ->latest('academic_year_id')
                ->value('academic_year_id');

            if ($latestRcYearId) {
                $rcStudentIds = ReportCard::withoutGlobalScopes()
                    ->where('school_id', $selectedClass->school_id)
                    ->where('class_id', $selectedClass->id)
                    ->where('academic_year_id', $latestRcYearId)
                    ->pluck('student_id');

                $active = Student::with(['user', 'currentClass', 'major'])
                    ->where('school_id', $selectedClass->school_id)
                    ->whereIn('id', $rcStudentIds)
                    ->whereIn('status', ['aktif', 'lulus'])
                    ->whereHas('user', fn ($u) => $u->where('is_active', true))
                    ->get();
            }
        }

        return $active
            ->sortBy(fn (Student $s) => sprintf('%s-%s', str_pad((string) ($s->nis ?? ''), 20, '0', STR_PAD_LEFT), mb_strtolower((string) ($s->user?->name ?? ''))))
            ->values();
    }

    /**
     * Build complete multi-sheet workbook payload for a homeroom class across grade levels X..XII/XIII.
     *
     * @param  Collection<int, SchoolClass>  $accessibleClasses
     * @return array<string, mixed>
     */
    public function buildWorkbookData(
        User $user,
        ?SchoolClass $selectedClass,
        Collection $accessibleClasses,
        ?string $requestedSheet = null,
        ?string $requestedSemester = null,
        ?int $requestedYearId = null
    ): array {
        if (! $selectedClass) {
            return [
                'selectedClass' => null,
                'students' => collect(),
                'sheetTabs' => [],
                'activeSheet' => '10',
                'semesterTabs' => [],
                'selectedYear' => null,
                'targetClass' => null,
                'targetHomeroomName' => null,
                'columns' => [],
                'rows' => [],
                'availableCurriculumSubjects' => collect(),
                'rekapData' => null,
                'alternateClassForGrade' => null,
            ];
        }

        $schoolId = (int) $selectedClass->school_id;
        $students = $this->resolveCohortStudents($selectedClass);
        $studentIds = $students->pluck('id')->all();

        $allYears = AcademicYear::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->chronologicalAsc()
            ->get();
        $yearsById = $allYears->keyBy('id');

        $allGrades = ! empty($studentIds)
            ? SubjectFinalGrade::withoutGlobalScopes()
                ->with(['academicYear', 'courseClass.subject', 'courseClass.schoolClass', 'courseClass.teacher.user'])
                ->where('school_id', $schoolId)
                ->whereIn('student_id', $studentIds)
                ->get()
            : collect();

        $allReportCards = ! empty($studentIds)
            ? ReportCard::withoutGlobalScopes()
                ->with(['academicYear', 'schoolClass.homeroomTeacher.user', 'homeroomTeacher.user'])
                ->where('school_id', $schoolId)
                ->whereIn('student_id', $studentIds)
                ->get()
            : collect();

        $allEnrollments = ! empty($studentIds)
            ? StudentEnrollment::withoutGlobalScopes()
                ->with(['academicYear', 'schoolClass'])
                ->where('school_id', $schoolId)
                ->whereIn('student_id', $studentIds)
                ->get()
            : collect();

        $hasGrade13History = $allGrades->contains(fn (SubjectFinalGrade $g) => $this->gradeLevelOfGrade($g) === 13)
            || $allReportCards->contains(fn (ReportCard $rc) => (int) ($rc->schoolClass?->grade_level ?? 0) === 13);

        $maxGrade = max(
            (int) ($selectedClass->major?->maxGradeLevel() ?? 12),
            (int) $selectedClass->grade_level,
            $hasGrade13History ? 13 : 12
        );
        $gradeLevels = range(10, $maxGrade);

        $sheetTabs = [];
        foreach ($gradeLevels as $gl) {
            $semTabsForGl = $this->resolveSemesterTabsForGrade(
                $schoolId,
                $selectedClass,
                $gl,
                $allYears,
                $allGrades,
                $allReportCards,
                $allEnrollments
            );

            $gradeScoresCount = $allGrades
                ->filter(fn (SubjectFinalGrade $g) => $this->gradeLevelOfGrade($g) === $gl && $g->numeric_score !== null)
                ->count();

            $semStart = (($gl - 10) * 2) + 1;
            $semEnd = $semStart + 1;
            $roman = $this->romanGrade($gl);

            $sheetTabs[] = [
                'key' => (string) $gl,
                'grade_level' => $gl,
                'roman' => $roman,
                'label' => "Kelas {$roman}",
                'phase' => $gl === 10 ? 'E' : 'F',
                'sem_range_label' => "Smt {$semStart}-{$semEnd}",
                'is_current_grade' => $gl === (int) $selectedClass->grade_level,
                'has_data' => ! empty($semTabsForGl) || $gl === (int) $selectedClass->grade_level,
                'scored_cells_count' => $gradeScoresCount,
                'semester_tabs' => $semTabsForGl,
            ];
        }

        $maxSemNum = (($maxGrade - 10) * 2) + 2;
        $sheetTabs[] = [
            'key' => 'rekap',
            'grade_level' => null,
            'roman' => 'Σ',
            'label' => 'Rekap Lintas Tingkat',
            'phase' => null,
            'sem_range_label' => "Smt 1-{$maxSemNum}",
            'is_current_grade' => false,
            'has_data' => $allGrades->isNotEmpty(),
            'scored_cells_count' => $allGrades->count(),
            'semester_tabs' => [],
        ];

        $validSheetKeys = array_column($sheetTabs, 'key');
        $activeSheet = in_array((string) $requestedSheet, $validSheetKeys, true)
            ? (string) $requestedSheet
            : (string) $selectedClass->grade_level;

        if ($activeSheet === 'rekap') {
            $rekapData = $this->buildCrossGradeRekap(
                $students,
                $gradeLevels,
                $sheetTabs,
                $allGrades,
                $allReportCards
            );

            return [
                'selectedClass' => $selectedClass,
                'students' => $students,
                'sheetTabs' => $sheetTabs,
                'activeSheet' => 'rekap',
                'semesterTabs' => [],
                'selectedYear' => null,
                'targetClass' => $selectedClass,
                'targetHomeroomName' => $selectedClass->homeroomTeacher?->user?->name,
                'columns' => [],
                'rows' => [],
                'availableCurriculumSubjects' => collect(),
                'rekapData' => $rekapData,
                'alternateClassForGrade' => null,
            ];
        }

        $targetGradeLevel = (int) $activeSheet;
        $currentTabMeta = collect($sheetTabs)->firstWhere('key', $activeSheet);
        $semesterTabs = $currentTabMeta['semester_tabs'] ?? [];

        $selectedSemTab = $this->pickSelectedSemesterTab($semesterTabs, $requestedYearId, $requestedSemester);
        $selectedYear = $selectedSemTab ? $yearsById->get($selectedSemTab['academic_year_id']) : null;

        $alternateClassForGrade = null;
        if ((int) $selectedClass->grade_level !== $targetGradeLevel) {
            $alternateClassForGrade = $accessibleClasses
                ->first(fn (SchoolClass $c) => (int) $c->grade_level === $targetGradeLevel && (int) $c->id !== (int) $selectedClass->id);
        }

        if (! $selectedYear) {
            return [
                'selectedClass' => $selectedClass,
                'students' => $students,
                'sheetTabs' => $sheetTabs,
                'activeSheet' => $activeSheet,
                'semesterTabs' => $semesterTabs,
                'selectedYear' => null,
                'targetClass' => null,
                'targetHomeroomName' => null,
                'columns' => [],
                'rows' => [],
                'availableCurriculumSubjects' => collect(),
                'rekapData' => null,
                'alternateClassForGrade' => $alternateClassForGrade,
            ];
        }

        $targetClass = $this->resolveCohortClassForGradeAndYear(
            $selectedClass,
            $targetGradeLevel,
            $selectedYear,
            $allReportCards,
            $allEnrollments,
            $allGrades
        );

        $targetHomeroomName = $this->resolvePeriodHomeroomName(
            $selectedYear,
            $targetGradeLevel,
            $targetClass,
            $allReportCards
        );

        $yearGrades = $allGrades->filter(function (SubjectFinalGrade $g) use ($selectedYear, $targetGradeLevel) {
            return (int) $g->academic_year_id === (int) $selectedYear->id
                && $this->gradeLevelOfGrade($g) === $targetGradeLevel;
        })->values();

        $yearReportCards = $allReportCards
            ->filter(fn (ReportCard $rc) => (int) $rc->academic_year_id === (int) $selectedYear->id)
            ->keyBy('student_id');

        $columns = $this->resolveSheetColumns($schoolId, $selectedYear, $targetGradeLevel, $targetClass, $yearGrades);
        $rows = $this->buildSpreadsheetRows($students, $columns, $yearGrades, $yearReportCards, $selectedYear, $targetGradeLevel);

        $existingSubjectIds = array_map(fn ($col) => (int) $col['subject_id'], $columns);
        $availableCurriculumSubjects = Subject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('grade_level', $targetGradeLevel)
            ->where(function ($q) use ($selectedClass) {
                $q->whereNull('major_id');
                if ($selectedClass->major_id) {
                    $q->orWhere('major_id', $selectedClass->major_id);
                }
            })
            ->when(! empty($existingSubjectIds), fn ($q) => $q->whereNotIn('id', $existingSubjectIds))
            ->get()
            ->sortBy(fn (Subject $s) => $this->subjectSortKey($s))
            ->values();

        return [
            'selectedClass' => $selectedClass,
            'students' => $students,
            'sheetTabs' => $sheetTabs,
            'activeSheet' => $activeSheet,
            'semesterTabs' => $semesterTabs,
            'selectedYear' => $selectedYear,
            'targetClass' => $targetClass,
            'targetHomeroomName' => $targetHomeroomName,
            'columns' => $columns,
            'rows' => $rows,
            'availableCurriculumSubjects' => $availableCurriculumSubjects,
            'rekapData' => null,
            'alternateClassForGrade' => $alternateClassForGrade,
        ];
    }

    /**
     * Add a curriculum subject column (CourseClass) to the cohort's class for the selected semester.
     */
    public function addCurriculumSubjectColumn(
        SchoolClass $selectedClass,
        AcademicYear $academicYear,
        int $targetGradeLevel,
        Subject $subject,
        User $actor
    ): CourseClass {
        $schoolId = (int) $selectedClass->school_id;
        if ((int) $subject->school_id !== $schoolId || (int) $subject->grade_level !== $targetGradeLevel) {
            throw ValidationException::withMessages([
                'subject_id' => 'Mata pelajaran tidak sesuai dengan sekolah atau tingkat kelas yang dipilih.',
            ]);
        }

        $students = $this->resolveCohortStudents($selectedClass);
        $studentIds = $students->pluck('id')->all();

        $allReportCards = ! empty($studentIds)
            ? ReportCard::withoutGlobalScopes()->with('schoolClass')->where('school_id', $schoolId)->whereIn('student_id', $studentIds)->get()
            : collect();
        $allEnrollments = ! empty($studentIds)
            ? StudentEnrollment::withoutGlobalScopes()->with('schoolClass')->where('school_id', $schoolId)->whereIn('student_id', $studentIds)->get()
            : collect();
        $allGrades = ! empty($studentIds)
            ? SubjectFinalGrade::withoutGlobalScopes()->with('courseClass.schoolClass')->where('school_id', $schoolId)->whereIn('student_id', $studentIds)->get()
            : collect();

        $targetClass = $this->resolveCohortClassForGradeAndYear(
            $selectedClass,
            $targetGradeLevel,
            $academicYear,
            $allReportCards,
            $allEnrollments,
            $allGrades
        ) ?? $selectedClass;

        $fallbackTeacherId = $targetClass->homeroom_teacher_id
            ?? $selectedClass->homeroom_teacher_id
            ?? $actor->teacher?->id
            ?? Teacher::withoutGlobalScopes()->where('school_id', $schoolId)->value('id');

        if (! $fallbackTeacherId) {
            throw ValidationException::withMessages([
                'subject_id' => 'Belum ada data guru terdaftar di sekolah ini untuk mengampu mata pelajaran.',
            ]);
        }

        $courseClass = CourseClass::withoutGlobalScopes()->firstOrCreate(
            [
                'academic_year_id' => $academicYear->id,
                'class_id' => $targetClass->id,
                'subject_id' => $subject->id,
            ],
            [
                'school_id' => $schoolId,
                'teacher_id' => (int) $fallbackTeacherId,
                'weekly_jp' => max(1, (int) ($subject->default_weekly_jp ?: 2)),
                'is_active' => true,
            ]
        );

        $this->audit->record(
            action: 'homeroom.leger_subject_column_added',
            model: $courseClass,
            newValues: [
                'class_name' => $targetClass->name,
                'academic_year' => $academicYear->label,
                'subject_code' => $subject->code,
                'subject_name' => $subject->name,
            ],
            schoolId: $schoolId
        );

        return $courseClass;
    }

    /**
     * Save batch inline edits from the Homeroom Leger spreadsheet inside a single DB transaction.
     *
     * @param  array<string, mixed>  $payload
     * @return array{grades_updated: int, grades_created: int, descriptions_updated: int, report_cards_updated: int}
     */
    public function saveBatchLegerUpdates(
        SchoolClass $selectedClass,
        AcademicYear $academicYear,
        int $targetGradeLevel,
        array $payload,
        User $actor
    ): array {
        $schoolId = (int) $selectedClass->school_id;
        $reason = trim((string) ($payload['reason'] ?? 'Penyesuaian buku leger wali kelas'));

        $cohortStudents = $this->resolveCohortStudents($selectedClass)->keyBy('id');
        if ($cohortStudents->isEmpty()) {
            return [
                'grades_updated' => 0,
                'grades_created' => 0,
                'descriptions_updated' => 0,
                'report_cards_updated' => 0,
            ];
        }

        $gradeInputs = is_array($payload['grades'] ?? null) ? $payload['grades'] : [];
        $descInputs = is_array($payload['descriptions'] ?? null) ? $payload['descriptions'] : [];
        $attInputs = is_array($payload['attendance'] ?? null) ? $payload['attendance'] : [];
        $decisionInputs = is_array($payload['decisions'] ?? null) ? $payload['decisions'] : [];

        // Validate every referenced course_class_id belongs to this school, academic year, and grade level
        $referencedCcIds = collect($gradeInputs)
            ->merge(collect($descInputs))
            ->flatMap(fn ($row) => is_array($row) ? array_keys($row) : [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $validCourseClasses = ! empty($referencedCcIds)
            ? CourseClass::withoutGlobalScopes()
                ->with(['subject', 'schoolClass'])
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $academicYear->id)
                ->whereIn('id', $referencedCcIds)
                ->get()
                ->filter(function (CourseClass $cc) use ($targetGradeLevel) {
                    $gl = (int) ($cc->schoolClass?->grade_level ?? $cc->subject?->grade_level ?? 0);

                    return $gl === $targetGradeLevel;
                })
                ->keyBy('id')
            : collect();

        $stats = [
            'grades_updated' => 0,
            'grades_created' => 0,
            'descriptions_updated' => 0,
            'report_cards_updated' => 0,
        ];

        $touchedStudentIds = [];

        DB::transaction(function () use (
            $schoolId,
            $selectedClass,
            $academicYear,
            $targetGradeLevel,
            $cohortStudents,
            $validCourseClasses,
            $gradeInputs,
            $descInputs,
            $attInputs,
            $decisionInputs,
            $reason,
            $actor,
            &$stats,
            &$touchedStudentIds
        ) {
            $studentIdsToLoad = collect(array_keys($gradeInputs))
                ->merge(array_keys($descInputs))
                ->merge(array_keys($attInputs))
                ->merge(array_keys($decisionInputs))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $cohortStudents->has($id))
                ->unique()
                ->values()
                ->all();

            if (empty($studentIdsToLoad)) {
                return;
            }

            foreach ($studentIdsToLoad as $stuId) {
                $stu = $cohortStudents->get($stuId);
                if (! $actor->can('reviewRevisions', $stu) && ! $actor->can('manageHomeroom', $selectedClass)) {
                    abort(403, 'Anda tidak berwenang mengubah data leger siswa ini.');
                }
            }

            $existingGrades = SubjectFinalGrade::withoutGlobalScopes()
                ->with('courseClass.subject')
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $academicYear->id)
                ->whereIn('student_id', $studentIdsToLoad)
                ->get();

            $gradesByStuAndCc = [];
            $gradesByStuAndSubj = [];
            foreach ($existingGrades as $eg) {
                $gradesByStuAndCc[$eg->student_id][$eg->course_class_id] = $eg;
                if ($eg->courseClass?->subject_id) {
                    $gradesByStuAndSubj[$eg->student_id][$eg->courseClass->subject_id] = $eg;
                }
            }

            // 1. Score & Competency Narrative Updates
            $allGradeStudents = array_unique(array_merge(array_keys($gradeInputs), array_keys($descInputs)));
            foreach ($allGradeStudents as $rawStuId) {
                $stuId = (int) $rawStuId;
                if (! $cohortStudents->has($stuId)) {
                    continue;
                }

                $stuScores = is_array($gradeInputs[$rawStuId] ?? null) ? $gradeInputs[$rawStuId] : [];
                $stuDescs = is_array($descInputs[$rawStuId] ?? null) ? $descInputs[$rawStuId] : [];
                $ccKeys = array_unique(array_merge(array_keys($stuScores), array_keys($stuDescs)));

                foreach ($ccKeys as $rawCcId) {
                    $ccId = (int) $rawCcId;
                    /** @var CourseClass|null $cc */
                    $cc = $validCourseClasses->get($ccId);
                    if (! $cc) {
                        continue;
                    }

                    /** @var SubjectFinalGrade|null $existing */
                    $existing = $gradesByStuAndCc[$stuId][$ccId]
                        ?? ($cc->subject_id ? ($gradesByStuAndSubj[$stuId][$cc->subject_id] ?? null) : null);

                    $hasScoreKey = array_key_exists($rawCcId, $stuScores);
                    $rawScoreVal = $hasScoreKey ? trim(str_replace(',', '.', (string) ($stuScores[$rawCcId] ?? ''))) : null;

                    if ($hasScoreKey && $rawScoreVal !== '') {
                        if (! is_numeric($rawScoreVal)) {
                            throw ValidationException::withMessages([
                                'grades' => "Nilai untuk {$cohortStudents[$stuId]->user->name} ({$cc->subject->name}) harus berupa angka 0-100.",
                            ]);
                        }
                        $parsedScore = round((float) $rawScoreVal, 2);
                        if ($parsedScore < 0 || $parsedScore > 100) {
                            throw ValidationException::withMessages([
                                'grades' => "Nilai {$cc->subject->name} untuk {$cohortStudents[$stuId]->user->name} harus berada di rentang 0 sampai 100.",
                            ]);
                        }
                    } else {
                        $parsedScore = null;
                    }

                    $descPayload = is_array($stuDescs[$rawCcId] ?? null) ? $stuDescs[$rawCcId] : null;

                    if (! $existing) {
                        if ($parsedScore === null && $descPayload === null) {
                            continue;
                        }

                        $strength = $descPayload !== null && array_key_exists('strength', $descPayload)
                            ? (trim((string) ($descPayload['strength'] ?? '')) ?: null)
                            : null;
                        $guidance = $descPayload !== null && array_key_exists('guidance', $descPayload)
                            ? (trim((string) ($descPayload['guidance'] ?? '')) ?: null)
                            : null;
                        $combinedDesc = trim(($strength ?? '').' '.($guidance ?? '')) ?: null;

                        $created = SubjectFinalGrade::create([
                            'school_id' => $schoolId,
                            'academic_year_id' => $academicYear->id,
                            'course_class_id' => $cc->id,
                            'student_id' => $stuId,
                            'numeric_score' => $parsedScore ?? 0,
                            'competency_strength' => $strength,
                            'competency_guidance' => $guidance,
                            'competency_description' => $combinedDesc,
                            'status' => 'locked',
                            'submitted_at' => now(),
                            'locked_by' => $actor->id,
                            'locked_at' => now(),
                        ]);

                        $this->audit->record(
                            action: 'homeroom.leger_grade_created',
                            model: $created,
                            newValues: [
                                'subject' => $cc->subject?->name,
                                'academic_year' => $academicYear->label,
                                'numeric_score' => $created->numeric_score,
                                'competency_strength' => $strength,
                                'competency_guidance' => $guidance,
                                'reason' => $reason,
                            ],
                            schoolId: $schoolId
                        );

                        $stats['grades_created']++;
                        $touchedStudentIds[$stuId] = true;

                        continue;
                    }

                    $updates = [];
                    $oldValues = [
                        'subject' => $cc->subject?->name,
                        'academic_year' => $academicYear->label,
                    ];

                    $scoreChanged = false;
                    if ($parsedScore !== null) {
                        $oldScore = $existing->numeric_score !== null ? round((float) $existing->numeric_score, 2) : null;
                        if ($oldScore === null || abs($parsedScore - $oldScore) >= 0.001 || $existing->status !== 'locked') {
                            $oldValues['numeric_score'] = $existing->numeric_score;
                            $oldValues['status'] = $existing->status;
                            $updates['numeric_score'] = $parsedScore;
                            $updates['status'] = 'locked';
                            $updates['submitted_at'] = $existing->submitted_at ?? now();
                            $updates['locked_by'] = $actor->id;
                            $updates['locked_at'] = now();
                            $scoreChanged = true;
                        }
                    }

                    $descChanged = false;
                    if ($descPayload !== null) {
                        $newStrength = array_key_exists('strength', $descPayload)
                            ? (trim((string) ($descPayload['strength'] ?? '')) ?: null)
                            : $existing->competency_strength;
                        $newGuidance = array_key_exists('guidance', $descPayload)
                            ? (trim((string) ($descPayload['guidance'] ?? '')) ?: null)
                            : $existing->competency_guidance;

                        if ($newStrength !== $existing->competency_strength || $newGuidance !== $existing->competency_guidance) {
                            $oldValues['competency_strength'] = $existing->competency_strength;
                            $oldValues['competency_guidance'] = $existing->competency_guidance;
                            $updates['competency_strength'] = $newStrength;
                            $updates['competency_guidance'] = $newGuidance;
                            $updates['competency_description'] = trim(($newStrength ?? '').' '.($newGuidance ?? '')) ?: $existing->competency_description;
                            $descChanged = true;
                        }
                    }

                    if (! empty($updates)) {
                        $existing->update($updates);
                        $this->audit->record(
                            action: 'homeroom.grade_corrected',
                            model: $existing,
                            oldValues: $oldValues,
                            newValues: array_merge($updates, ['reason' => $reason]),
                            schoolId: $schoolId
                        );

                        if ($scoreChanged) {
                            $stats['grades_updated']++;
                        }
                        if ($descChanged) {
                            $stats['descriptions_updated']++;
                        }
                        $touchedStudentIds[$stuId] = true;
                    }
                }
            }

            // 2. Attendance (S/I/A) & Promotion Decision Updates on ReportCard
            $rcStudentIds = array_unique(array_merge(array_keys($attInputs), array_keys($decisionInputs)));
            if (! empty($rcStudentIds)) {
                $existingRcs = ReportCard::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $academicYear->id)
                    ->whereIn('student_id', array_map('intval', $rcStudentIds))
                    ->get()
                    ->keyBy('student_id');

                $inferredClass = $targetGradeLevel === (int) $selectedClass->grade_level
                    ? $selectedClass
                    : ($existingRcs->first()?->schoolClass ?? $selectedClass);

                foreach ($rcStudentIds as $rawStuId) {
                    $stuId = (int) $rawStuId;
                    if (! $cohortStudents->has($stuId)) {
                        continue;
                    }

                    $attRow = is_array($attInputs[$rawStuId] ?? null) ? $attInputs[$rawStuId] : null;
                    $decVal = array_key_exists($rawStuId, $decisionInputs) ? trim((string) $decisionInputs[$rawStuId]) : null;
                    if ($decVal !== null && ! in_array($decVal, ['lanjut_semester', 'naik_kelas', 'tinggal_kelas', 'lulus'], true)) {
                        $decVal = null;
                    }

                    /** @var ReportCard|null $rc */
                    $rc = $existingRcs->get($stuId);

                    if (! $rc) {
                        if ($attRow === null && $decVal === null) {
                            continue;
                        }

                        $sick = isset($attRow['sick_days']) && is_numeric($attRow['sick_days']) ? max(0, min(365, (int) $attRow['sick_days'])) : 0;
                        $perm = isset($attRow['permission_days']) && is_numeric($attRow['permission_days']) ? max(0, min(365, (int) $attRow['permission_days'])) : 0;
                        $abs = isset($attRow['absent_days']) && is_numeric($attRow['absent_days']) ? max(0, min(365, (int) $attRow['absent_days'])) : 0;

                        $rc = ReportCard::create([
                            'school_id' => $schoolId,
                            'academic_year_id' => $academicYear->id,
                            'student_id' => $stuId,
                            'class_id' => $inferredClass->id,
                            'homeroom_teacher_id' => $inferredClass->homeroom_teacher_id,
                            'phase' => $targetGradeLevel === 10 ? 'E' : 'F',
                            'sick_days' => $sick,
                            'permission_days' => $perm,
                            'absent_days' => $abs,
                            'promotion_decision' => $decVal ?: ($academicYear->semester === 'ganjil' ? 'lanjut_semester' : 'naik_kelas'),
                            'verification_token' => Str::upper(Str::random(16)),
                        ]);

                        $this->audit->record(
                            action: 'homeroom.leger_rapor_updated',
                            model: $rc,
                            newValues: [
                                'sick_days' => $sick,
                                'permission_days' => $perm,
                                'absent_days' => $abs,
                                'promotion_decision' => $rc->promotion_decision,
                                'reason' => $reason,
                            ],
                            schoolId: $schoolId
                        );

                        $stats['report_cards_updated']++;
                        $touchedStudentIds[$stuId] = true;

                        continue;
                    }

                    // Preserve historical class_id, phase, and homeroom_teacher_id on existing ReportCard
                    $rcUpdates = [];
                    $rcOld = [];

                    if ($attRow !== null) {
                        foreach (['sick_days', 'permission_days', 'absent_days'] as $attField) {
                            if (array_key_exists($attField, $attRow) && $attRow[$attField] !== '' && is_numeric($attRow[$attField])) {
                                $val = max(0, min(365, (int) $attRow[$attField]));
                                if ($val !== (int) $rc->{$attField}) {
                                    $rcOld[$attField] = (int) $rc->{$attField};
                                    $rcUpdates[$attField] = $val;
                                }
                            }
                        }
                    }

                    if ($decVal !== null && $decVal !== (string) $rc->promotion_decision) {
                        $rcOld['promotion_decision'] = $rc->promotion_decision;
                        $rcUpdates['promotion_decision'] = $decVal;
                    }

                    if (! empty($rcUpdates)) {
                        $rcUpdates['pdf_path'] = null;
                        $rc->update($rcUpdates);

                        $this->audit->record(
                            action: 'homeroom.leger_rapor_updated',
                            model: $rc,
                            oldValues: $rcOld,
                            newValues: array_merge($rcUpdates, ['reason' => $reason]),
                            schoolId: $schoolId
                        );

                        $stats['report_cards_updated']++;
                        $touchedStudentIds[$stuId] = true;
                    }
                }
            }

            if (! empty($touchedStudentIds)) {
                ReportCard::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $academicYear->id)
                    ->whereIn('student_id', array_keys($touchedStudentIds))
                    ->whereNotNull('pdf_path')
                    ->update(['pdf_path' => null]);
            }
        });

        if (! empty($touchedStudentIds)) {
            $this->masterSync->syncMasterWorkbookIfApplicable($schoolId);
        }

        return $stats;
    }

    /**
     * @param  Collection<int, AcademicYear>  $allYears
     * @param  Collection<int, SubjectFinalGrade>  $allGrades
     * @param  Collection<int, ReportCard>  $allReportCards
     * @param  Collection<int, StudentEnrollment>  $allEnrollments
     * @return array<int, array<string, mixed>>
     */
    protected function resolveSemesterTabsForGrade(
        int $schoolId,
        SchoolClass $selectedClass,
        int $gradeLevel,
        Collection $allYears,
        Collection $allGrades,
        Collection $allReportCards,
        Collection $allEnrollments
    ): array {
        $matchedYearIds = collect();

        foreach ($allGrades as $g) {
            if ($this->gradeLevelOfGrade($g) === $gradeLevel) {
                $matchedYearIds->push((int) $g->academic_year_id);
            }
        }
        foreach ($allReportCards as $rc) {
            if ((int) ($rc->schoolClass?->grade_level ?? 0) === $gradeLevel) {
                $matchedYearIds->push((int) $rc->academic_year_id);
            }
        }
        foreach ($allEnrollments as $enr) {
            if ((int) ($enr->schoolClass?->grade_level ?? 0) === $gradeLevel) {
                $matchedYearIds->push((int) $enr->academic_year_id);
            }
        }

        if ($gradeLevel === (int) $selectedClass->grade_level) {
            $directCourseYearIds = CourseClass::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('class_id', $selectedClass->id)
                ->pluck('academic_year_id')
                ->map(fn ($id) => (int) $id);
            $matchedYearIds = $matchedYearIds->merge($directCourseYearIds);

            $activeYear = $allYears->firstWhere('is_active', true);
            if ($activeYear && $matchedYearIds->isEmpty()) {
                $matchedYearIds->push((int) $activeYear->id);
            }
        }

        $matchedYearIds = $matchedYearIds->filter()->unique()->values();
        if ($matchedYearIds->isEmpty()) {
            return [];
        }

        // Pair Ganjil & Genap of the same academic year name so both semester tabs appear on the grade sheet
        $matchedYearNames = $allYears
            ->whereIn('id', $matchedYearIds->all())
            ->pluck('name')
            ->unique()
            ->values()
            ->all();

        $candidateYears = $allYears
            ->filter(fn (AcademicYear $ay) => in_array($ay->name, $matchedYearNames, true) || $matchedYearIds->contains((int) $ay->id))
            ->values();

        $tabs = [];
        foreach ($candidateYears as $ay) {
            $isEven = $ay->semester === 'genap';
            $semNumber = (($gradeLevel - 10) * 2) + ($isEven ? 2 : 1);

            $semGradesCount = $allGrades->filter(function (SubjectFinalGrade $g) use ($ay, $gradeLevel) {
                return (int) $g->academic_year_id === (int) $ay->id
                    && $this->gradeLevelOfGrade($g) === $gradeLevel
                    && $g->numeric_score !== null;
            })->count();

            $targetCls = $this->resolveCohortClassForGradeAndYear(
                $selectedClass,
                $gradeLevel,
                $ay,
                $allReportCards,
                $allEnrollments,
                $allGrades
            );

            $tabs[] = [
                'academic_year_id' => (int) $ay->id,
                'year_name' => $ay->name,
                'semester' => $ay->semester,
                'semester_label' => ucfirst($ay->semester),
                'semester_number' => $semNumber,
                'short_label' => "Smt {$semNumber} · ".ucfirst($ay->semester),
                'full_label' => "Semester {$semNumber} · {$ay->label}",
                'class_name' => $targetCls?->name ?? ($gradeLevel === (int) $selectedClass->grade_level ? $selectedClass->name : 'Kelas '.$this->romanGrade($gradeLevel)),
                'grades_count' => $semGradesCount,
                'is_active_year' => (bool) $ay->is_active,
            ];
        }

        // Drop empty duplicate semester tabs (e.g. stray 2026/2027 Ganjil seeder tab with 0 grades)
        // when a real scored tab already exists for the same semester (ganjil/genap).
        $scoredSemesters = collect($tabs)
            ->filter(fn (array $t) => ($t['grades_count'] ?? 0) > 0)
            ->pluck('semester')
            ->unique()
            ->all();

        if (! empty($scoredSemesters)) {
            $tabs = array_values(array_filter(
                $tabs,
                fn (array $t) => ($t['grades_count'] ?? 0) > 0 || ! in_array($t['semester'], $scoredSemesters, true)
            ));
        }

        return $tabs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $semesterTabs
     * @return array<string, mixed>|null
     */
    protected function pickSelectedSemesterTab(array $semesterTabs, ?int $requestedYearId, ?string $requestedSemester): ?array
    {
        if (empty($semesterTabs)) {
            return null;
        }

        if ($requestedYearId) {
            foreach ($semesterTabs as $tab) {
                if ((int) $tab['academic_year_id'] === (int) $requestedYearId) {
                    return $tab;
                }
            }
        }

        if ($requestedSemester && in_array($requestedSemester, ['ganjil', 'genap'], true)) {
            $bySem = collect($semesterTabs)->where('semester', $requestedSemester);
            $withGrades = $bySem->first(fn ($t) => $t['grades_count'] > 0);
            if ($withGrades) {
                return $withGrades;
            }
            if ($bySem->isNotEmpty()) {
                return $bySem->last();
            }
        }

        $activeWithData = collect($semesterTabs)->first(fn ($t) => $t['is_active_year'] && $t['grades_count'] > 0);
        if ($activeWithData) {
            return $activeWithData;
        }

        $latestWithData = collect($semesterTabs)->filter(fn ($t) => $t['grades_count'] > 0)->last();
        if ($latestWithData) {
            return $latestWithData;
        }

        $activeTab = collect($semesterTabs)->firstWhere('is_active_year', true);

        return $activeTab ?? $semesterTabs[count($semesterTabs) - 1];
    }

    protected function resolveCohortClassForGradeAndYear(
        SchoolClass $selectedClass,
        int $targetGradeLevel,
        AcademicYear $year,
        Collection $allReportCards,
        Collection $allEnrollments,
        Collection $allGrades
    ): ?SchoolClass {
        if ($targetGradeLevel === (int) $selectedClass->grade_level) {
            return $selectedClass;
        }

        $rcMatch = $allReportCards->first(fn (ReportCard $rc) => (int) $rc->academic_year_id === (int) $year->id && (int) ($rc->schoolClass?->grade_level ?? 0) === $targetGradeLevel);
        if ($rcMatch?->schoolClass) {
            return $rcMatch->schoolClass;
        }

        $enrMatch = $allEnrollments->first(fn (StudentEnrollment $e) => (int) $e->academic_year_id === (int) $year->id && (int) ($e->schoolClass?->grade_level ?? 0) === $targetGradeLevel);
        if ($enrMatch?->schoolClass) {
            return $enrMatch->schoolClass;
        }

        $gradeMatch = $allGrades->first(fn (SubjectFinalGrade $g) => (int) $g->academic_year_id === (int) $year->id && (int) ($g->courseClass?->schoolClass?->grade_level ?? 0) === $targetGradeLevel);
        if ($gradeMatch?->courseClass?->schoolClass) {
            return $gradeMatch->courseClass->schoolClass;
        }

        // Check sibling semester in the same academic year (e.g. Genap when Ganjil had ReportCard)
        $sameYearRc = $allReportCards->first(fn (ReportCard $rc) => $rc->academicYear?->name === $year->name && (int) ($rc->schoolClass?->grade_level ?? 0) === $targetGradeLevel);
        if ($sameYearRc?->schoolClass) {
            return $sameYearRc->schoolClass;
        }

        return null;
    }

    protected function resolvePeriodHomeroomName(
        AcademicYear $year,
        int $targetGradeLevel,
        ?SchoolClass $targetClass,
        Collection $allReportCards
    ): string {
        $rcWithHomeroom = $allReportCards->first(function (ReportCard $rc) use ($year, $targetGradeLevel) {
            return (int) $rc->academic_year_id === (int) $year->id
                && (int) ($rc->schoolClass?->grade_level ?? 0) === $targetGradeLevel
                && $rc->homeroomTeacher?->user?->name;
        });

        if ($rcWithHomeroom?->homeroomTeacher?->user?->name) {
            return $rcWithHomeroom->homeroomTeacher->user->name;
        }

        return $targetClass?->homeroomTeacher?->user?->name ?? '-';
    }

    /**
     * @param  Collection<int, SubjectFinalGrade>  $yearGrades
     * @return array<int, array<string, mixed>>
     */
    protected function resolveSheetColumns(
        int $schoolId,
        AcademicYear $year,
        int $targetGradeLevel,
        ?SchoolClass $targetClass,
        Collection $yearGrades
    ): array {
        $courseClassesBySubject = [];
        $gradeCountsByCc = $yearGrades->groupBy('course_class_id')->map->count();

        foreach ($yearGrades as $g) {
            $cc = $g->courseClass;
            $subj = $cc?->subject;
            if (! $cc || ! $subj) {
                continue;
            }
            $sid = (int) $subj->id;
            if (! isset($courseClassesBySubject[$sid])) {
                $courseClassesBySubject[$sid] = $cc;
            } else {
                $currCnt = (int) ($gradeCountsByCc->get($courseClassesBySubject[$sid]->id) ?? 0);
                $newCnt = (int) ($gradeCountsByCc->get($cc->id) ?? 0);
                if ($newCnt > $currCnt) {
                    $courseClassesBySubject[$sid] = $cc;
                }
            }
        }

        if ($targetClass) {
            $directCourses = CourseClass::withoutGlobalScopes()
                ->with(['subject', 'teacher.user', 'schoolClass'])
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $year->id)
                ->where('class_id', $targetClass->id)
                ->get();

            foreach ($directCourses as $cc) {
                if (! $cc->subject) {
                    continue;
                }
                $sid = (int) $cc->subject->id;
                if (! isset($courseClassesBySubject[$sid])) {
                    $courseClassesBySubject[$sid] = $cc;
                }
            }
        }

        $sorted = collect($courseClassesBySubject)
            ->sortBy(fn (CourseClass $cc) => $this->subjectSortKey($cc->subject))
            ->values();

        $columns = [];
        foreach ($sorted as $idx => $cc) {
            /** @var Subject $subj */
            $subj = $cc->subject;
            $excelCol = Coordinate::stringFromColumnIndex($idx + 4); // A=No, B=NISN, C=Nama, D..=Subjects

            $columns[] = [
                'index' => $idx,
                'excel_col' => $excelCol,
                'course_class_id' => (int) $cc->id,
                'subject_id' => (int) $subj->id,
                'code' => (string) $subj->code,
                'short_label' => $this->shortSubjectLabel($subj),
                'name' => $this->cleanSubjectDisplayName($subj),
                'category' => $subj->category === 'kejuruan' ? 'kejuruan' : 'umum',
                'kktp' => (float) ($subj->kktp ?? 75),
                'teacher_name' => $cc->teacher?->user?->name ?? '-',
                'locked_count' => (int) ($gradeCountsByCc->get($cc->id) ?? 0),
            ];
        }

        return $columns;
    }

    /**
     * @param  Collection<int, Student>  $students
     * @param  array<int, array<string, mixed>>  $columns
     * @param  Collection<int, SubjectFinalGrade>  $yearGrades
     * @param  Collection<int, ReportCard>  $yearReportCards
     * @return array<int, array<string, mixed>>
     */
    protected function buildSpreadsheetRows(
        Collection $students,
        array $columns,
        Collection $yearGrades,
        Collection $yearReportCards,
        AcademicYear $selectedYear,
        int $targetGradeLevel
    ): array {
        $gradesByStudent = $yearGrades->groupBy('student_id');
        $rows = [];
        $totalsMap = [];

        foreach ($students as $idx => $student) {
            $stuGrades = $gradesByStudent->get($student->id) ?? collect();
            $byCc = $stuGrades->keyBy('course_class_id');
            $bySubj = $stuGrades->keyBy(fn (SubjectFinalGrade $g) => (int) ($g->courseClass?->subject_id ?? 0));

            $cells = [];
            $sum = 0.0;
            $scoredCount = 0;
            $belowKktpCount = 0;

            foreach ($columns as $col) {
                $ccId = $col['course_class_id'];
                $subjId = $col['subject_id'];
                /** @var SubjectFinalGrade|null $g */
                $g = $byCc->get($ccId) ?? $bySubj->get($subjId);

                $score = ($g && $g->numeric_score !== null) ? round((float) $g->numeric_score, 2) : null;
                $strength = $g?->competency_strength ?? ($g?->competency_description ?: '');
                $guidance = $g?->competency_guidance ?? '';

                if ($score !== null) {
                    $sum += $score;
                    $scoredCount++;
                    if ($score < $col['kktp']) {
                        $belowKktpCount++;
                    }
                }

                $cells[$ccId] = [
                    'grade_id' => $g?->id,
                    'course_class_id' => $ccId,
                    'score' => $score,
                    'formatted_score' => $score !== null ? $this->formatCompactScore($score) : '',
                    'status' => $g?->status ?? 'empty',
                    'strength' => (string) $strength,
                    'guidance' => (string) $guidance,
                    'below_kktp' => $score !== null && $score < $col['kktp'],
                ];
            }

            /** @var ReportCard|null $rc */
            $rc = $yearReportCards->get($student->id);
            $defaultDecision = $selectedYear->semester === 'ganjil'
                ? 'lanjut_semester'
                : ($targetGradeLevel >= ($student->major?->maxGradeLevel() ?? 12) ? 'lulus' : 'naik_kelas');

            $totalRounded = round($sum, 2);
            if ($scoredCount > 0) {
                $totalsMap[$student->id] = $totalRounded;
            }

            $rows[] = [
                'row_number' => $idx + 1,
                'excel_row' => $idx + 4,
                'student_id' => (int) $student->id,
                'name' => $student->user?->name ?? '-',
                'nis' => $student->nis ?: '-',
                'nisn' => $student->nisn ?: '-',
                'history_url' => route('homeroom.students.history', $student),
                'cells' => $cells,
                'scored_count' => $scoredCount,
                'sum' => $scoredCount > 0 ? $totalRounded : null,
                'avg' => $scoredCount > 0 ? round($sum / $scoredCount, 2) : null,
                'rank' => null,
                'below_kktp_count' => $belowKktpCount,
                'report_card_id' => $rc?->id,
                'sick_days' => (int) ($rc?->sick_days ?? 0),
                'permission_days' => (int) ($rc?->permission_days ?? 0),
                'absent_days' => (int) ($rc?->absent_days ?? 0),
                'promotion_decision' => $rc?->promotion_decision ?: $defaultDecision,
            ];
        }

        $ranks = $this->computeCompetitionRanks($totalsMap);
        foreach ($rows as &$row) {
            $row['rank'] = $ranks[$row['student_id']] ?? null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Build cross-grade longitudinal summary matrix (Kelas X .. XII/XIII) for the Rekap Lintas Tingkat sheet.
     *
     * @param  Collection<int, Student>  $students
     * @param  array<int, int>  $gradeLevels
     * @param  array<int, array<string, mixed>>  $sheetTabs
     * @param  Collection<int, SubjectFinalGrade>  $allGrades
     * @param  Collection<int, ReportCard>  $allReportCards
     * @return array<string, mixed>
     */
    protected function buildCrossGradeRekap(
        Collection $students,
        array $gradeLevels,
        array $sheetTabs,
        Collection $allGrades,
        Collection $allReportCards
    ): array {
        $periodColumns = [];
        foreach ($sheetTabs as $tab) {
            if ($tab['key'] === 'rekap') {
                continue;
            }
            $gl = (int) $tab['grade_level'];
            $semTabs = $tab['semester_tabs'] ?? [];

            foreach (['ganjil', 'genap'] as $idx => $semCode) {
                $semNum = (($gl - 10) * 2) + ($idx + 1);
                // Prefer the academic year that actually holds the most recorded grades for this grade level
                // (prevents an empty/stray active year like 2026/2027 from shadowing real historical Smt 1 data).
                $matchedSem = collect($semTabs)
                    ->where('semester', $semCode)
                    ->sortByDesc(fn (array $t) => [(int) ($t['grades_count'] ?? 0), (string) ($t['year_name'] ?? '')])
                    ->first();

                $periodColumns[] = [
                    'key' => "g{$gl}_{$semCode}",
                    'grade_level' => $gl,
                    'roman' => $tab['roman'],
                    'semester' => $semCode,
                    'semester_number' => $semNum,
                    'short_label' => "Smt {$semNum}",
                    'grade_label' => "Kelas {$tab['roman']}",
                    'academic_year_id' => $matchedSem['academic_year_id'] ?? null,
                    'year_name' => $matchedSem['year_name'] ?? null,
                    'has_data' => $matchedSem !== null && ($matchedSem['grades_count'] ?? 0) > 0,
                ];
            }
        }

        $gradesByStudent = $allGrades->groupBy('student_id');
        $rekapRows = [];
        $cumulMap = [];

        foreach ($students as $idx => $student) {
            $stuGrades = $gradesByStudent->get($student->id) ?? collect();
            $semCells = [];
            $semAverages = [];

            foreach ($periodColumns as $pCol) {
                $gl = $pCol['grade_level'];
                $ayId = $pCol['academic_year_id'];

                $matching = $stuGrades->filter(function (SubjectFinalGrade $g) use ($gl, $ayId, $pCol) {
                    if ($this->gradeLevelOfGrade($g) !== $gl || $g->numeric_score === null) {
                        return false;
                    }
                    if ($ayId) {
                        return (int) $g->academic_year_id === (int) $ayId;
                    }

                    return $g->academicYear?->semester === $pCol['semester'];
                });

                $avg = $matching->isNotEmpty()
                    ? round((float) $matching->avg(fn (SubjectFinalGrade $g) => (float) $g->numeric_score), 2)
                    : null;

                if ($avg !== null) {
                    $semAverages[] = $avg;
                }

                $semCells[$pCol['key']] = [
                    'avg' => $avg,
                    'subject_count' => $matching->count(),
                ];
            }

            $overallAvg = ! empty($semAverages) ? round(array_sum($semAverages) / count($semAverages), 2) : null;
            $delta = count($semAverages) >= 2
                ? round($semAverages[count($semAverages) - 1] - $semAverages[0], 2)
                : null;

            if ($overallAvg !== null) {
                $cumulMap[$student->id] = $overallAvg;
            }

            $rekapRows[] = [
                'row_number' => $idx + 1,
                'student_id' => (int) $student->id,
                'name' => $student->user?->name ?? '-',
                'nis' => $student->nis ?: '-',
                'nisn' => $student->nisn ?: '-',
                'history_url' => route('homeroom.students.history', $student),
                'semesters' => $semCells,
                'overall_avg' => $overallAvg,
                'delta' => $delta,
                'rank' => null,
            ];
        }

        $ranks = $this->computeCompetitionRanks($cumulMap);
        foreach ($rekapRows as &$r) {
            $r['rank'] = $ranks[$r['student_id']] ?? null;
        }
        unset($r);

        return [
            'period_columns' => $periodColumns,
            'rows' => $rekapRows,
        ];
    }

    public function gradeLevelOfGrade(SubjectFinalGrade $grade): int
    {
        return (int) ($grade->courseClass?->schoolClass?->grade_level
            ?? $grade->courseClass?->subject?->grade_level
            ?? 10);
    }

    public function romanGrade(int $gradeLevel): string
    {
        return match ($gradeLevel) {
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            13 => 'XIII',
            default => (string) $gradeLevel,
        };
    }

    public function shortSubjectLabel(Subject $subject): string
    {
        $code = strtoupper((string) $subject->code);
        $stripped = preg_replace('/-(10|11|12|13)$/', '', $code) ?: $code;

        $map = [
            'UMM-PAI' => 'PAI',
            'UMM-PKN' => 'PKN',
            'UMM-BIND' => 'B.IND',
            'UMM-PJOK' => 'PJOK',
            'UMM-SEJ' => 'SEJ',
            'UMM-SBD' => 'SBD',
            'UMM-BASING' => 'B.ASING',
            'UMM-BJER' => 'B.JER',
            'UMM-BJEP' => 'B.JPG',
            'UMM-BSUN' => 'B.SUN',
            'UMM-MULOK2' => 'MULOK',
            'UMM-MULOK' => 'MULOK',
            'KEJ-MTK' => 'MTK',
            'KEJ-BING' => 'B.ING',
            'KEJ-INF' => 'INF',
            'KEJ-IPAS' => 'IPAS',
        ];

        if (isset($map[$stripped])) {
            return $map[$stripped];
        }

        foreach (['DDPK', 'KK', 'PKK', 'PKL', 'MPP'] as $vocSuffix) {
            if (str_ends_with($stripped, '-'.$vocSuffix) || $stripped === $vocSuffix) {
                return $vocSuffix;
            }
        }

        $parts = explode('-', $stripped);
        $last = end($parts) ?: $stripped;

        return mb_substr($last, 0, 8);
    }

    public function cleanSubjectDisplayName(Subject $subject): string
    {
        $code = strtoupper((string) $subject->code);
        if (str_starts_with($code, 'UMM-PKN')) {
            return 'Pendidikan Pancasila';
        }
        if (str_starts_with($code, 'UMM-PJOK')) {
            return 'Pendidikan Jasmani, Olahraga dan Kesehatan';
        }

        return $subject->name;
    }

    protected function subjectSortKey(Subject $subject): string
    {
        $catPrefix = $subject->category === 'kejuruan' ? '1' : '0';
        $code = strtoupper((string) $subject->code);

        $weight = 99;
        foreach (self::SUBJECT_ORDER_PREFIXES as $idx => $prefix) {
            if (str_starts_with($prefix, '-')) {
                if (str_contains($code, $prefix.'-') || str_ends_with($code, $prefix)) {
                    $weight = $idx;
                    break;
                }
            } elseif (str_starts_with($code, $prefix.'-') || $code === $prefix) {
                $weight = $idx;
                break;
            }
        }

        return sprintf('%s-%02d-%s', $catPrefix, $weight, $subject->name);
    }

    protected function formatCompactScore(float $score): string
    {
        if (abs($score - round($score)) < 0.001) {
            return (string) (int) round($score);
        }

        return rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.');
    }

    /**
     * @param  array<int, float>  $totalsByStudentId
     * @return array<int, int>
     */
    protected function computeCompetitionRanks(array $totalsByStudentId): array
    {
        if (empty($totalsByStudentId)) {
            return [];
        }

        arsort($totalsByStudentId, SORT_NUMERIC);
        $ranks = [];
        $pos = 0;
        $prevVal = null;
        $prevRank = 0;

        foreach ($totalsByStudentId as $stuId => $val) {
            $pos++;
            $rank = ($prevVal !== null && abs($val - $prevVal) < 0.0001) ? $prevRank : $pos;
            $ranks[$stuId] = $rank;
            $prevVal = $val;
            $prevRank = $rank;
        }

        return $ranks;
    }
}
