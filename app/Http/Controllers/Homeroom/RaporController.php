<?php

namespace App\Http\Controllers\Homeroom;

use App\Exports\ExtracurricularGradeSheetTemplateExport;
use App\Exports\SubjectGradeSheetTemplateExport;
use App\Exports\SubjectGradeSubmissionWorkbookExport;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateClassReportCardsJob;
use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\P5Assessment;
use App\Models\P5Project;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentRevisionRequest;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Services\AuditService;
use App\Services\RaportLegerSyncService;
use App\Services\ReportCardService;
use App\Services\SchoolStorageService;
use App\Services\StudentAcademicHistoryService;
use App\Services\SubjectGradeSheetImportService;
use App\Services\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RaporController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = auth()->user()->teacher;
        $academicYears = AcademicYear::chronologicalDesc()->get();
        $activeYear = $request->filled('academic_year_id')
            ? ($academicYears->firstWhere('id', $request->integer('academic_year_id')) ?? $academicYears->firstWhere('is_active', true))
            : $academicYears->firstWhere('is_active', true);

        $homeroomClasses = auth()->user()->role === 'admin-sekolah'
            ? SchoolClass::with('major')->orderBy('grade_level')->orderBy('name')->get()
            : ($teacher ? SchoolClass::with('major')->where('homeroom_teacher_id', $teacher->id)->orderByDesc('grade_level')->orderBy('name')->get() : collect());

        $schoolClass = $request->filled('class_id')
            ? ($homeroomClasses->firstWhere('id', $request->integer('class_id')) ?? $homeroomClasses->first())
            : $homeroomClasses->first();

        $courseClasses = $schoolClass && $activeYear
            ? CourseClass::with(['subject', 'teacher.user'])
                ->where('class_id', $schoolClass->id)
                ->where('academic_year_id', $activeYear->id)
                ->get()
            : collect();

        if ($courseClasses->isNotEmpty() && $activeYear) {
            $lockedCounts = SubjectFinalGrade::whereIn('course_class_id', $courseClasses->pluck('id'))
                ->where('academic_year_id', $activeYear->id)
                ->where('status', 'locked')
                ->selectRaw('course_class_id, COUNT(*) as cnt')
                ->groupBy('course_class_id')
                ->pluck('cnt', 'course_class_id');

            $courseClasses->each(function ($cc) use ($lockedCounts) {
                $cc->locked_count = (int) ($lockedCounts->get($cc->id) ?? 0);
            });
        }

        $p5Projects = $activeYear
            ? P5Project::with(['assessments.student.user', 'coordinator.user'])
                ->where('academic_year_id', $activeYear->id)
                ->when($schoolClass, fn ($q) => $q->where('grade_level', $schoolClass->grade_level))
                ->when(! $schoolClass && $teacher, fn ($q) => $q->where('coordinator_id', $teacher->id))
                ->get()
            : collect();

        if ($schoolClass) {
            $students = Student::with('user')->where('current_class_id', $schoolClass->id)->active()->get();
        } elseif (auth()->user()->role === 'admin-sekolah') {
            $students = Student::with('user')->active()->orderBy('current_class_id')->get();
        } else {
            $coordinatedGrades = $p5Projects->pluck('grade_level')->unique()->values();
            $students = $coordinatedGrades->isNotEmpty()
                ? Student::with(['user', 'currentClass'])
                    ->active()
                    ->whereHas('currentClass', fn ($q) => $q->whereIn('grade_level', $coordinatedGrades))
                    ->orderBy('current_class_id')
                    ->get()
                : collect();
        }

        $studentIds = $students->pluck('id');

        $reportCards = collect();
        if ($schoolClass && $activeYear) {
            // Include both report cards issued directly for this class AND historical report cards
            // belonging to students currently assigned to this homeroom class (cross-grade continuity).
            $reportCards = ReportCard::withoutGlobalScopes()
                ->with(['student.user', 'student.currentClass', 'schoolClass', 'homeroomTeacher.user'])
                ->where('school_id', auth()->user()->school_id)
                ->where('academic_year_id', $activeYear->id)
                ->where(function ($q) use ($schoolClass, $studentIds) {
                    $q->where('class_id', $schoolClass->id);
                    if ($studentIds->isNotEmpty()) {
                        $q->orWhereIn('student_id', $studentIds);
                    }
                })
                ->get()
                ->sortBy(fn (ReportCard $rc) => $rc->student?->user?->name ?? '')
                ->values();
        }

        // Count report cards and capture class/semester label per academic year for clear dropdown text
        $yearReportCounts = [];
        $yearClassLabels = [];
        if ($schoolClass) {
            $yearRows = ReportCard::withoutGlobalScopes()
                ->with('schoolClass')
                ->where('school_id', auth()->user()->school_id)
                ->where(function ($q) use ($schoolClass, $studentIds) {
                    $q->where('class_id', $schoolClass->id);
                    if ($studentIds->isNotEmpty()) {
                        $q->orWhereIn('student_id', $studentIds);
                    }
                })
                ->get(['academic_year_id', 'class_id']);

            foreach ($yearRows->groupBy('academic_year_id') as $ayId => $group) {
                $yearReportCounts[$ayId] = $group->count();
                $classNames = $group->map(fn ($rc) => $rc->schoolClass?->name)->filter()->unique()->values()->all();
                if (! empty($classNames)) {
                    $yearClassLabels[$ayId] = implode(', ', $classNames);
                }
            }
        }

        $pendingRevisionCount = $studentIds->isNotEmpty()
            ? StudentRevisionRequest::whereIn('student_id', $studentIds)->where('status', 'pending')->count()
            : 0;

        $school = app(TenantContext::class)->school() ?? auth()->user()->school;

        $historicalHomeroomTeachers = $this->resolveHistoricalHomeroomTeachers($studentIds, $schoolClass?->id, $teacher?->id);

        return view('homeroom.rapor.index', compact(
            'activeYear',
            'academicYears',
            'homeroomClasses',
            'schoolClass',
            'courseClasses',
            'reportCards',
            'p5Projects',
            'students',
            'yearReportCounts',
            'yearClassLabels',
            'pendingRevisionCount',
            'school',
            'teacher',
            'historicalHomeroomTeachers'
        ));
    }

    public function updateSignatures(
        Request $request,
        SchoolStorageService $storage,
        AuditService $audit
    ): RedirectResponse {
        $user = auth()->user();
        $school = app(TenantContext::class)->school() ?? $user->school;
        $teacher = $user->teacher;

        if (! $school) {
            abort(403, 'Data sekolah tidak ditemukan.');
        }

        $request->validate([
            'homeroom_signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'headmaster_signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'headmaster_name' => ['nullable', 'string', 'max:120'],
            'headmaster_nip' => ['nullable', 'string', 'max:40'],
            'remove_homeroom_signature' => ['nullable', 'boolean'],
            'remove_headmaster_signature' => ['nullable', 'boolean'],
            'teachers' => ['nullable', 'array'],
            'teachers.*.name' => ['nullable', 'string', 'max:120'],
            'teachers.*.nip' => ['nullable', 'string', 'max:40'],
            'teacher_signatures' => ['nullable', 'array'],
            'teacher_signatures.*' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_teacher_signatures' => ['nullable', 'array'],
        ]);

        $updated = [];

        // Allowed teacher IDs: self + previous homeroom teachers of students in this teacher's active classes (or all in school for admin)
        $allowedTeacherIds = $this->allowedSignatoryTeacherIds($user, $school->id);

        // 1. Legacy single-field homeroom_signature / remove_homeroom_signature (backward compatible)
        if ($request->boolean('remove_homeroom_signature') && $teacher && $teacher->signature_path) {
            $oldPath = $teacher->signature_path;
            $storage->deleteFile($oldPath);
            $teacher->update(['signature_path' => null]);
            ReportCard::withoutGlobalScopes()
                ->where('homeroom_teacher_id', $teacher->id)
                ->whereNotNull('pdf_path')
                ->update(['pdf_path' => null]);
            $audit->record('rapor.homeroom_signature_removed', $teacher, ['signature_path' => $oldPath], ['signature_path' => null], $school->id);
            $updated[] = 'TTD Wali Kelas dihapus';
        } elseif ($request->hasFile('homeroom_signature')) {
            if (! $teacher) {
                return back()->with('error', 'Akun ini belum terhubung ke profil guru untuk menyimpan tanda tangan wali kelas.');
            }
            $oldPath = $teacher->signature_path;
            $newPath = $storage->storeFile($request->file('homeroom_signature'), $school->id, 'signatures', public: false);
            $storage->deleteFile($oldPath);
            $teacher->update(['signature_path' => $newPath]);
            ReportCard::withoutGlobalScopes()
                ->where('homeroom_teacher_id', $teacher->id)
                ->whereNotNull('pdf_path')
                ->update(['pdf_path' => null]);
            $audit->record('rapor.homeroom_signature_updated', $teacher, ['signature_path' => $oldPath], ['signature_path' => $newPath], $school->id);
            $updated[] = 'TTD Wali Kelas diperbarui';
        }

        // 2. Per-teacher updates (current homeroom + previous homeroom teachers: name, NIP, signature upload/remove)
        $teacherMetaInputs = (array) $request->input('teachers', []);
        $teacherSigFiles = (array) $request->file('teacher_signatures', []);
        $teacherRemovals = (array) $request->input('remove_teacher_signatures', []);

        $targetIds = collect(array_keys($teacherMetaInputs))
            ->merge(array_keys($teacherSigFiles))
            ->merge(array_keys($teacherRemovals))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        foreach ($targetIds as $targetId) {
            if (! in_array($targetId, $allowedTeacherIds, true)) {
                abort(403, 'Anda tidak berwenang mengubah data penandatangan guru kelas lain.');
            }

            $targetTeacher = Teacher::withoutGlobalScopes()
                ->with('user')
                ->where('school_id', $school->id)
                ->find($targetId);

            if (! $targetTeacher) {
                continue;
            }

            $changed = false;
            $oldValues = [
                'name' => $targetTeacher->user?->name,
                'nip' => $targetTeacher->nip,
                'signature_path' => $targetTeacher->signature_path,
            ];

            $meta = (array) ($teacherMetaInputs[$targetId] ?? []);
            if (array_key_exists('nip', $meta)) {
                $newNip = trim((string) ($meta['nip'] ?? '')) ?: null;
                if ($newNip !== $targetTeacher->nip) {
                    $targetTeacher->update(['nip' => $newNip]);
                    $changed = true;
                }
            }

            if (array_key_exists('name', $meta) && $targetTeacher->user) {
                $newName = trim((string) ($meta['name'] ?? ''));
                if ($newName !== '' && $newName !== $targetTeacher->user->name) {
                    $targetTeacher->user->update(['name' => $newName]);
                    $changed = true;
                }
            }

            $removeSig = ! empty($teacherRemovals[$targetId]);
            $sigFile = $teacherSigFiles[$targetId] ?? null;

            if ($removeSig && $targetTeacher->signature_path) {
                $storage->deleteFile($targetTeacher->signature_path);
                $targetTeacher->update(['signature_path' => null]);
                $changed = true;
            } elseif ($sigFile) {
                $oldPath = $targetTeacher->signature_path;
                $newPath = $storage->storeFile($sigFile, $school->id, 'signatures', public: false);
                $storage->deleteFile($oldPath);
                $targetTeacher->update(['signature_path' => $newPath]);
                $changed = true;
            }

            if ($changed) {
                ReportCard::withoutGlobalScopes()
                    ->where('homeroom_teacher_id', $targetTeacher->id)
                    ->whereNotNull('pdf_path')
                    ->update(['pdf_path' => null]);

                $freshTeacher = $targetTeacher->fresh('user');
                $audit->record(
                    'rapor.homeroom_signatory_updated',
                    $targetTeacher,
                    $oldValues,
                    [
                        'name' => $freshTeacher?->user?->name,
                        'nip' => $freshTeacher?->nip,
                        'signature_path' => $freshTeacher?->signature_path,
                    ],
                    $school->id
                );
                $updated[] = 'data '.$freshTeacher?->user?->name.' diperbarui';
            }
        }

        // 3. Headmaster metadata & signature
        $hmChanged = false;
        $hmOld = [
            'headmaster_name' => $school->headmaster_name,
            'headmaster_nip' => $school->headmaster_nip,
            'headmaster_signature_path' => $school->headmaster_signature_path,
        ];
        $hmUpdates = [];

        if ($request->has('headmaster_name')) {
            $newHmName = trim((string) $request->input('headmaster_name', ''));
            if ($newHmName !== '' && $newHmName !== $school->headmaster_name) {
                $hmUpdates['headmaster_name'] = $newHmName;
                $hmChanged = true;
            }
        }
        if ($request->has('headmaster_nip')) {
            $newHmNip = trim((string) $request->input('headmaster_nip', '')) ?: null;
            if ($newHmNip !== $school->headmaster_nip) {
                $hmUpdates['headmaster_nip'] = $newHmNip;
                $hmChanged = true;
            }
        }

        if ($request->boolean('remove_headmaster_signature') && $school->headmaster_signature_path) {
            $storage->deleteFile($school->headmaster_signature_path);
            $hmUpdates['headmaster_signature_path'] = null;
            $hmChanged = true;
            $updated[] = 'TTD Kepala Sekolah dihapus';
        } elseif ($request->hasFile('headmaster_signature')) {
            $oldPath = $school->headmaster_signature_path;
            $newPath = $storage->storeFile($request->file('headmaster_signature'), $school->id, 'branding', public: false);
            $storage->deleteFile($oldPath);
            $hmUpdates['headmaster_signature_path'] = $newPath;
            $hmChanged = true;
            $updated[] = 'TTD Kepala Sekolah diperbarui';
        }

        if ($hmChanged && ! empty($hmUpdates)) {
            $school->update($hmUpdates);
            ReportCard::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereNotNull('pdf_path')
                ->update(['pdf_path' => null]);

            $action = array_key_exists('headmaster_signature_path', $hmUpdates) && $hmUpdates['headmaster_signature_path'] === null
                ? 'rapor.headmaster_signature_removed'
                : 'rapor.headmaster_signature_updated';

            $audit->record(
                $action,
                $school,
                $hmOld,
                [
                    'headmaster_name' => $school->fresh()->headmaster_name,
                    'headmaster_nip' => $school->fresh()->headmaster_nip,
                    'headmaster_signature_path' => $school->fresh()->headmaster_signature_path,
                ],
                $school->id
            );

            if (! in_array('TTD Kepala Sekolah diperbarui', $updated, true) && ! in_array('TTD Kepala Sekolah dihapus', $updated, true)) {
                $updated[] = 'data Kepala Sekolah diperbarui';
            }
        }

        if (empty($updated)) {
            return back()->with('info', 'Tidak ada perubahan data atau tanda tangan yang disimpan.');
        }

        return back()->with('success', implode(', ', array_unique($updated)).'. Unduhan PDF rapor berikutnya langsung memakai informasi & tanda tangan terbaru.');
    }

    /**
     * Collect previous homeroom teachers recorded on report cards of the active class's students.
     */
    protected function resolveHistoricalHomeroomTeachers($studentIds, ?int $schoolClassId, ?int $currentTeacherId)
    {
        if (! $schoolClassId && collect($studentIds)->isEmpty()) {
            return collect();
        }

        $rows = ReportCard::withoutGlobalScopes()
            ->with(['schoolClass', 'academicYear'])
            ->whereNotNull('homeroom_teacher_id')
            ->when($currentTeacherId, fn ($q) => $q->where('homeroom_teacher_id', '!=', $currentTeacherId))
            ->where(function ($q) use ($studentIds, $schoolClassId) {
                if (collect($studentIds)->isNotEmpty()) {
                    $q->whereIn('student_id', $studentIds);
                }
                if ($schoolClassId) {
                    $q->orWhere('class_id', $schoolClassId);
                }
            })
            ->get()
            ->groupBy('homeroom_teacher_id');

        if ($rows->isEmpty()) {
            return collect();
        }

        $teachers = Teacher::withoutGlobalScopes()
            ->with('user')
            ->whereIn('id', $rows->keys()->all())
            ->get()
            ->keyBy('id');

        return $rows->map(function ($rcs, $tId) use ($teachers) {
            $t = $teachers->get($tId);
            if (! $t) {
                return null;
            }

            $periods = $rcs->map(function (ReportCard $rc) {
                return trim(($rc->schoolClass?->name ?? '').' '.($rc->academicYear?->name ?? ''));
            })->filter()->unique()->values()->all();

            $t->setAttribute('signed_periods_label', implode(', ', $periods));

            return $t;
        })->filter()->values();
    }

    /**
     * @return array<int, int>
     */
    protected function allowedSignatoryTeacherIds($user, int $schoolId): array
    {
        if ($user->role === 'admin-sekolah') {
            return Teacher::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return [];
        }

        $classIds = $teacher->homeroomClasses()->pluck('id');
        $studentIds = $classIds->isNotEmpty()
            ? Student::withoutGlobalScopes()->whereIn('current_class_id', $classIds)->pluck('id')
            : collect();

        $historicalIds = $this->resolveHistoricalHomeroomTeachers($studentIds, null, $teacher->id)
            ->pluck('id');

        if ($classIds->isNotEmpty()) {
            $classHistoricalIds = ReportCard::withoutGlobalScopes()
                ->whereIn('class_id', $classIds)
                ->whereNotNull('homeroom_teacher_id')
                ->pluck('homeroom_teacher_id');
            $historicalIds = $historicalIds->merge($classHistoricalIds);
        }

        return collect([$teacher->id])
            ->merge($historicalIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function studentHistory(Student $student, StudentAcademicHistoryService $historyService): View
    {
        $this->authorize('viewHistory', $student);
        $student->load(['user', 'major', 'currentClass.homeroomTeacher.user']);

        $history = $historyService->buildStudentHistory($student, false);
        $revisions = StudentRevisionRequest::with(['academicYear', 'schoolClass', 'subjectFinalGrade.courseClass.subject', 'reviewer'])
            ->where('student_id', $student->id)
            ->latest('id')
            ->get();

        $canReview = auth()->user()->can('reviewRevisions', $student);

        return view('homeroom.rapor.student-history', compact(
            'student',
            'history',
            'revisions',
            'canReview'
        ));
    }

    public function correctGrade(
        Request $request,
        SubjectFinalGrade $finalGrade,
        AuditService $audit
    ): RedirectResponse {
        $finalGrade->loadMissing(['student.user', 'student.currentClass', 'courseClass.subject', 'courseClass.schoolClass', 'academicYear']);
        $student = $finalGrade->student;

        if (! $student) {
            abort(404);
        }

        $this->authorize('reviewRevisions', $student);

        $data = $request->validate([
            'numeric_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'competency_strength' => ['nullable', 'string', 'max:600'],
            'competency_guidance' => ['nullable', 'string', 'max:600'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $oldValues = [
            'subject' => $finalGrade->courseClass?->subject?->name,
            'academic_year' => $finalGrade->academicYear?->label,
            'historical_class' => $finalGrade->courseClass?->schoolClass?->name,
            'numeric_score' => $finalGrade->numeric_score,
            'competency_strength' => $finalGrade->competency_strength,
            'competency_guidance' => $finalGrade->competency_guidance,
        ];

        $newScore = round((float) $data['numeric_score'], 2);
        $updates = ['numeric_score' => $newScore];

        if (array_key_exists('competency_strength', $data)) {
            $updates['competency_strength'] = trim((string) ($data['competency_strength'] ?? '')) ?: null;
        }
        if (array_key_exists('competency_guidance', $data)) {
            $updates['competency_guidance'] = trim((string) ($data['competency_guidance'] ?? '')) ?: null;
        }
        if (array_key_exists('competency_strength', $updates) || array_key_exists('competency_guidance', $updates)) {
            $strength = $updates['competency_strength'] ?? (string) $finalGrade->competency_strength;
            $guidance = $updates['competency_guidance'] ?? (string) $finalGrade->competency_guidance;
            $updates['competency_description'] = trim($strength.' '.$guidance) ?: $finalGrade->competency_description;
        }

        $finalGrade->update($updates);

        // Invalidate cached PDF for that historical semester without altering original signatories
        ReportCard::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $finalGrade->academic_year_id)
            ->whereNotNull('pdf_path')
            ->update(['pdf_path' => null]);

        $audit->record(
            action: 'homeroom.grade_corrected',
            model: $finalGrade,
            oldValues: $oldValues,
            newValues: [
                'numeric_score' => $newScore,
                'competency_strength' => $finalGrade->competency_strength,
                'competency_guidance' => $finalGrade->competency_guidance,
                'reason' => trim($data['reason']),
            ],
            schoolId: $finalGrade->school_id
        );

        app(RaportLegerSyncService::class)->syncMasterWorkbookIfApplicable((int) $finalGrade->school_id);

        return back()->with('success', "Nilai {$finalGrade->courseClass?->subject?->name} ({$finalGrade->academicYear?->label}) untuk {$student->user->name} diperbarui ke {$newScore} dan dicatat di Audit Log.");
    }

    public function generateLeger(Request $request, ReportCardService $service): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'academic_year_id' => ['nullable', $this->tenantExists('academic_years')],
        ]);

        $schoolClass = SchoolClass::with('major')->findOrFail($data['class_id']);
        $this->authorize('manageHomeroom', $schoolClass);
        $activeYear = ! empty($data['academic_year_id'])
            ? AcademicYear::findOrFail($data['academic_year_id'])
            : AcademicYear::where('is_active', true)->firstOrFail();

        $activeCount = Student::where('current_class_id', $schoolClass->id)->active()->count();
        if ($activeCount > 50) {
            GenerateClassReportCardsJob::dispatch($schoolClass->id, $activeYear->id, $schoolClass->school_id);

            return back()->with('success', "Penarikan leger & rapor {$activeCount} siswa dijadwalkan di antrean latar belakang.");
        }

        $count = $service->pullGradesAndGenerateForClass($schoolClass, $activeYear);

        if ($count === 0 && ! $activeYear->is_active) {
            return back()->with('info', "Tahun ajaran {$activeYear->label} adalah arsip historis dan kelas {$schoolClass->name} tidak memiliki data penempatan siswa pada periode tersebut. Data rapor kelas sebelumnya tetap aman.");
        }

        return back()->with('success', "Leger & Rapor berhasil ditarik untuk {$count} siswa.");
    }

    public function update(Request $request, ReportCard $reportCard): RedirectResponse
    {
        $this->authorize('manage', $reportCard);
        $data = $request->validate([
            'extracurriculars' => ['nullable', 'array'],
            'extracurriculars.*.name' => ['nullable', 'string', 'max:120'],
            'extracurriculars.*.predicate' => ['nullable', 'string', 'max:40'],
            'extracurriculars.*.notes' => ['nullable', 'string', 'max:255'],
            'achievements' => ['nullable', 'array'],
            'achievements.*.title' => ['nullable', 'string', 'max:180'],
            'achievements.*.level' => ['nullable', 'string', 'max:80'],
            'extracurricular_name' => ['nullable', 'string', 'max:120'],
            'extracurricular_predicate' => ['nullable', 'string', 'max:40'],
            'extracurricular_notes' => ['nullable', 'string', 'max:255'],
            'achievement_title' => ['nullable', 'string', 'max:180'],
            'achievement_level' => ['nullable', 'string', 'max:80'],
            'homeroom_notes' => ['nullable', 'string'],
            'promotion_decision' => ['required', 'in:naik_kelas,tinggal_kelas,lulus,lanjut_semester'],
        ]);

        if (array_key_exists('extracurriculars', $data)) {
            $extras = collect($data['extracurriculars'] ?? [])
                ->filter(fn ($row) => ! empty(trim((string) ($row['name'] ?? ''))))
                ->map(fn ($row) => [
                    'name' => trim((string) $row['name']),
                    'predicate' => trim((string) ($row['predicate'] ?? '')) ?: 'Baik',
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: '-',
                ])
                ->values()
                ->all();
        } else {
            $extras = $reportCard->extracurriculars ?? [];
            if (! empty($data['extracurricular_name'])) {
                $extras = [[
                    'name' => $data['extracurricular_name'],
                    'predicate' => $data['extracurricular_predicate'] ?: 'Baik',
                    'notes' => $data['extracurricular_notes'] ?: '-',
                ]];
            }
        }

        if (array_key_exists('achievements', $data)) {
            $achievements = collect($data['achievements'] ?? [])
                ->filter(fn ($row) => ! empty(trim((string) ($row['title'] ?? ''))))
                ->map(fn ($row) => [
                    'title' => trim((string) $row['title']),
                    'level' => trim((string) ($row['level'] ?? '')) ?: 'Sekolah',
                ])
                ->values()
                ->all();
        } else {
            $achievements = $reportCard->achievements ?? [];
            if (! empty($data['achievement_title'])) {
                $achievements = [[
                    'title' => $data['achievement_title'],
                    'level' => $data['achievement_level'] ?: 'Sekolah',
                ]];
            }
        }

        $reportCard->update([
            'extracurriculars' => $extras,
            'achievements' => $achievements,
            'homeroom_notes' => $data['homeroom_notes'],
            'promotion_decision' => $data['promotion_decision'],
            'pdf_path' => null,
        ]);

        return back()->with('success', "Data rapor {$reportCard->student->user->name} diperbarui.");
    }

    public function publish(ReportCard $reportCard): RedirectResponse
    {
        $this->authorize('manage', $reportCard);
        $reportCard->update(['published_at' => now()]);

        return back()->with('success', "Rapor {$reportCard->student->user->name} dirilis ke siswa & orang tua.");
    }

    public function publishAll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'academic_year_id' => ['nullable', $this->tenantExists('academic_years')],
        ]);
        $schoolClass = SchoolClass::findOrFail($data['class_id']);
        $this->authorize('manageHomeroom', $schoolClass);
        $activeYear = ! empty($data['academic_year_id'])
            ? AcademicYear::findOrFail($data['academic_year_id'])
            : AcademicYear::where('is_active', true)->firstOrFail();

        $updated = ReportCard::where('class_id', $data['class_id'])
            ->where('academic_year_id', $activeYear->id)
            ->whereNull('published_at')
            ->update(['published_at' => now()]);

        return back()->with('success', "{$updated} rapor kelas berhasil dirilis serentak ke siswa & orang tua.");
    }

    public function downloadPdf(ReportCard $reportCard, ReportCardService $service)
    {
        $this->authorize('viewPdf', $reportCard);

        return $service->renderPdfResponse($reportCard);
    }

    public function storeP5Project(Request $request): RedirectResponse
    {
        $user = auth()->user();
        if ($user->role !== 'admin-sekolah' && ! $user->teacher) {
            abort(403, 'Anda tidak berwenang membuat projek P5.');
        }

        $activeYear = AcademicYear::where('is_active', true)->firstOrFail();
        $data = $request->validate([
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'theme' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'dimensions' => ['required', 'string'],
            'elements' => ['nullable', 'string'],
        ]);

        if ($user->role !== 'admin-sekolah' && $user->teacher) {
            $grade = (int) $data['grade_level'];
            $teachesGrade = CourseClass::where(fn ($q) => $q->where('teacher_id', $user->teacher->id)->orWhere('co_teacher_id', $user->teacher->id))
                ->whereHas('schoolClass', fn ($q) => $q->where('grade_level', $grade))
                ->exists();
            $homeroomsGrade = $user->teacher->homeroomClasses()->where('grade_level', $grade)->exists();
            if (! $teachesGrade && ! $homeroomsGrade && $user->role !== 'kepala-jurusan') {
                abort(403, 'Anda hanya dapat membuat projek P5 pada tingkat kelas yang Anda ampu.');
            }
        }

        $dims = array_values(array_filter(array_map('trim', explode(',', $data['dimensions']))));
        $elements = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) ($data['elements'] ?? '')) ?: [])));

        P5Project::create([
            'academic_year_id' => $activeYear->id,
            'grade_level' => $data['grade_level'],
            'theme' => $data['theme'],
            'title' => $data['title'],
            'dimensions' => $dims,
            'elements' => $elements ?: null,
            'coordinator_id' => auth()->user()->teacher?->id,
        ]);

        return back()->with('success', 'Projek P5 berhasil dibuat.');
    }

    public function updateP5Project(Request $request, P5Project $project): RedirectResponse
    {
        $this->authorizeP5Manage($project);
        $data = $request->validate([
            'theme' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'dimensions' => ['required', 'string'],
            'elements' => ['nullable', 'string'],
        ]);

        $dims = array_values(array_filter(array_map('trim', explode(',', $data['dimensions']))));
        $elements = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) ($data['elements'] ?? '')) ?: [])));

        $project->update([
            'theme' => $data['theme'],
            'title' => $data['title'],
            'dimensions' => $dims,
            'elements' => $elements ?: null,
        ]);

        return back()->with('success', 'Projek P5 berhasil diperbarui.');
    }

    public function destroyP5Project(P5Project $project): RedirectResponse
    {
        $user = auth()->user();
        if ((int) $project->school_id !== (int) $user->school_id) {
            abort(403);
        }

        $isCoordinator = $user->teacher && (int) $project->coordinator_id === (int) $user->teacher->id;
        if (! $isCoordinator && $user->role !== 'admin-sekolah') {
            abort(403, 'Hanya koordinator pembuat projek atau admin sekolah yang dapat menghapus projek P5.');
        }

        $project->delete();

        return back()->with('success', 'Projek P5 berhasil dihapus.');
    }

    public function storeP5Assessment(Request $request, P5Project $project): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', $this->tenantExists('students')],
            'predicate' => ['nullable', 'in:MB,SB,BSH,SAB'],
            'dimension_scores' => ['nullable', 'array'],
            'dimension_scores.*' => ['required', 'in:MB,SB,BSH,SAB'],
            'notes' => ['nullable', 'string'],
        ]);

        $student = Student::with('currentClass')->findOrFail($data['student_id']);
        if (! $student->currentClass || (int) $student->currentClass->grade_level !== (int) $project->grade_level) {
            abort(403, 'Tingkat kelas siswa tidak sesuai dengan tingkat projek P5.');
        }

        $isCoordinator = auth()->user()->teacher && (int) $project->coordinator_id === (int) auth()->user()->teacher->id;
        if (! $isCoordinator && auth()->user()->role !== 'admin-sekolah') {
            $this->authorize('manageHomeroom', $student->currentClass);
        }

        $dimScores = [];
        $rankMap = ['MB' => 1, 'SB' => 2, 'BSH' => 3, 'SAB' => 4];
        $reverseRank = [1 => 'MB', 2 => 'SB', 3 => 'BSH', 4 => 'SAB'];

        if (! empty($data['dimension_scores'])) {
            foreach ($project->dimensions as $dim) {
                $dimScores[$dim] = $data['dimension_scores'][$dim] ?? ($data['predicate'] ?? 'BSH');
            }
            $avgRank = (int) round(collect($dimScores)->map(fn ($p) => $rankMap[$p] ?? 3)->avg());
            $overallPredicate = $reverseRank[max(1, min(4, $avgRank))] ?? 'BSH';
        } else {
            $overallPredicate = $data['predicate'] ?? 'BSH';
            foreach ($project->dimensions as $dim) {
                $dimScores[$dim] = $overallPredicate;
            }
        }

        P5Assessment::updateOrCreate(
            ['p5_project_id' => $project->id, 'student_id' => $data['student_id']],
            [
                'school_id' => $project->school_id,
                'dimension_scores' => $dimScores,
                'predicate' => $overallPredicate,
                'notes' => $data['notes'] ?? null,
            ]
        );

        return back()->with('success', 'Capaian P5 per dimensi siswa tersimpan.');
    }

    public function downloadP5Pdf(Request $request, Student $student)
    {
        $user = auth()->user();
        if ((int) $student->school_id !== (int) $user->school_id) {
            abort(403);
        }

        $activeYear = $request->filled('academic_year_id')
            ? (AcademicYear::find($request->integer('academic_year_id')) ?? AcademicYear::where('is_active', true)->firstOrFail())
            : AcademicYear::where('is_active', true)->firstOrFail();

        if ($user->role !== 'admin-sekolah') {
            $student->loadMissing('currentClass');
            $isHomeroom = $student->currentClass && $user->can('manageHomeroom', $student->currentClass);
            $isCoordinator = $user->teacher && $student->currentClass && P5Project::where('coordinator_id', $user->teacher->id)
                ->where('academic_year_id', $activeYear->id)
                ->where('grade_level', $student->currentClass->grade_level)
                ->exists();

            if (! $isHomeroom && ! $isCoordinator) {
                abort(403, 'Anda tidak berwenang mengunduh Rapor P5 siswa ini.');
            }
        }
        $student->load(['school', 'user', 'major', 'currentClass']);
        $assessments = P5Assessment::with('project')
            ->where('student_id', $student->id)
            ->whereHas('project', fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();

        $pdf = Pdf::loadView('pdf.rapor-p5', compact('student', 'activeYear', 'assessments'));

        return $pdf->download("Rapor-P5-{$student->nisn}.pdf");
    }

    public function importSubjectGrades(
        Request $request,
        SubjectGradeSheetImportService $importer
    ): RedirectResponse {
        $request->validate([
            'grade_files' => ['required', 'array', 'min:1', 'max:30'],
            'grade_files.*' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ]);

        $school = app(TenantContext::class)->school() ?? auth()->user()->school;
        if (! $school) {
            abort(403, 'Data sekolah tidak ditemukan.');
        }

        $fileSpecs = [];
        foreach ($request->file('grade_files', []) as $uploaded) {
            $fileSpecs[] = [
                'path' => $uploaded->getRealPath(),
                'original_name' => $uploaded->getClientOriginalName(),
            ];
        }

        $allowedClassNames = null;
        $user = auth()->user();
        if ($user->role !== 'admin-sekolah') {
            $teacher = $user->teacher;
            $managedClasses = $teacher
                ? SchoolClass::where('homeroom_teacher_id', $teacher->id)->get(['id', 'name'])
                : collect();
            if ($managedClasses->isEmpty()) {
                abort(403, 'Anda belum memiliki kelas perwalian aktif.');
            }

            $studentIds = Student::whereIn('current_class_id', $managedClasses->pluck('id'))->pluck('id');
            $historicalClassNames = $studentIds->isNotEmpty()
                ? SchoolClass::whereHas('enrollments', fn ($q) => $q->whereIn('student_id', $studentIds))->pluck('name')->all()
                : [];

            $unassignedStreamNames = [];
            foreach ($managedClasses as $mc) {
                if (preg_match('/^(?:XIII|XII|XI|X|13|12|11|10)\s+(.+)$/i', trim((string) $mc->name), $m)) {
                    $suffix = strtoupper(preg_replace('/\s+/', ' ', trim($m[1])) ?? '');
                    foreach (['X', 'XI', 'XII', 'XIII'] as $roman) {
                        $candidate = "{$roman} {$suffix}";
                        $otherAssigned = SchoolClass::whereRaw('UPPER(name) = ?', [$candidate])
                            ->whereNotNull('homeroom_teacher_id')
                            ->where('homeroom_teacher_id', '!=', $teacher->id)
                            ->exists();
                        if (! $otherAssigned) {
                            $unassignedStreamNames[] = $candidate;
                        }
                    }
                }
            }

            $allowedClassNames = array_values(array_unique(array_merge(
                $managedClasses->pluck('name')->all(),
                $historicalClassNames,
                $unassignedStreamNames
            )));
        }

        $stats = $importer->importFilesToDatabase(
            fileSpecs: $fileSpecs,
            school: $school,
            actorId: auth()->id(),
            allowedClassNames: $allowedClassNames
        );

        app(RaportLegerSyncService::class)->syncMasterWorkbookIfApplicable((int) $school->id);

        $targets = collect($stats['imported_targets'] ?? []);
        $message = "Impor {$stats['files_processed']} berkas selesai: {$stats['grades_imported']} nilai mapel terkunci, {$stats['report_cards_synced']} rapor tersinkronisasi, dan {$stats['ekskul_matched']} nilai ekskul diperbarui.";

        if (! empty($stats['academic_years_touched'])) {
            $yearsText = implode(', ', array_map(fn ($y) => ucfirst($y), $stats['academic_years_touched']));
            $message .= " Periode terdeteksi: {$yearsText}.";
        }

        if ($targets->isNotEmpty()) {
            $preview = $targets->take(3)
                ->map(fn (array $t) => "{$t['subject']} ({$t['class']})")
                ->implode(', ');
            $extra = $targets->count() > 3 ? ' (+'.($targets->count() - 3).' lainnya)' : '';
            $message .= " Mapel: {$preview}{$extra}.";

            $firstTarget = $targets->first();

            return redirect()
                ->route('homeroom.rapor.index', [
                    'class_id' => $firstTarget['class_id'],
                    'academic_year_id' => $firstTarget['academic_year_id'],
                ])
                ->with('success', $message);
        }

        return back()->with('success', $message);
    }

    public function migrateCourseClassPeriod(
        Request $request,
        CourseClass $courseClass,
        SubjectGradeSheetImportService $importer
    ): RedirectResponse {
        $user = auth()->user();
        $courseClass->loadMissing(['schoolClass', 'academicYear', 'subject']);

        abort_unless((int) $courseClass->school_id === (int) $user->school_id, 403);
        if ($user->role !== 'admin-sekolah') {
            $teacher = $user->teacher;
            abort_unless(
                $teacher && $courseClass->schoolClass && (int) $courseClass->schoolClass->homeroom_teacher_id === (int) $teacher->id,
                403,
                'Anda hanya berwenang memindahkan nilai kelas perwalian Anda.'
            );
        }

        $validated = $request->validate([
            'target_academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $targetYear = AcademicYear::withoutGlobalScopes()
            ->where('school_id', $user->school_id)
            ->findOrFail((int) $validated['target_academic_year_id']);

        if ((int) $targetYear->id === (int) $courseClass->academic_year_id) {
            return back()->with('error', 'Tahun ajaran tujuan sama dengan periode asal.');
        }

        $res = $importer->migrateCourseClassToAcademicYear(
            source: $courseClass,
            targetYear: $targetYear,
            actorId: $user->id
        );

        app(RaportLegerSyncService::class)->syncMasterWorkbookIfApplicable((int) $user->school_id);

        $mergeNote = $res['merged_existing'] ? ' (digabung ke mapel yang sudah ada di periode tujuan)' : '';

        return redirect()
            ->route('homeroom.rapor.index', [
                'class_id' => $courseClass->class_id,
                'academic_year_id' => $targetYear->id,
            ])
            ->with(
                'success',
                "Migrasi berhasil: {$res['subject_name']} kelas {$res['class_name']} dipindahkan dari {$res['source_label']} ke {$res['target_label']} ({$res['grades_moved']} nilai dipindahkan, {$res['report_cards_synced']} rapor disinkronkan){$mergeNote}."
            );
    }

    public function downloadImportTemplate(Request $request, string $type): BinaryFileResponse
    {
        abort_unless(in_array($type, ['mapel', 'ekskul'], true), 404);

        $user = auth()->user();
        $school = app(TenantContext::class)->school() ?? $user->school;
        $teacher = $user->teacher;

        $academicYears = AcademicYear::chronologicalDesc()->get();
        $activeYear = $request->filled('academic_year_id')
            ? ($academicYears->firstWhere('id', $request->integer('academic_year_id')) ?? $academicYears->firstWhere('is_active', true))
            : $academicYears->firstWhere('is_active', true);

        $homeroomClasses = $user->role === 'admin-sekolah'
            ? SchoolClass::orderBy('grade_level')->orderBy('name')->get()
            : ($teacher ? SchoolClass::where('homeroom_teacher_id', $teacher->id)->orderByDesc('grade_level')->orderBy('name')->get() : collect());

        $schoolClass = $request->filled('class_id')
            ? ($homeroomClasses->firstWhere('id', $request->integer('class_id')) ?? $homeroomClasses->first())
            : $homeroomClasses->first();

        $className = $schoolClass?->name ?? 'X Contoh 1';
        $yearName = $activeYear?->name ?? '2025/2026';
        $semester = strtolower((string) ($activeYear?->semester ?? 'genap'));
        $safeClass = preg_replace('/[^A-Za-z0-9]+/', '_', strtoupper($className)) ?: 'KELAS';
        $yearParts = explode('/', $yearName);
        $endYear = isset($yearParts[1]) && is_numeric($yearParts[1]) ? $yearParts[1] : date('Y');

        $students = $schoolClass
            ? Student::with('user')
                ->where('current_class_id', $schoolClass->id)
                ->active()
                ->get()
                ->sortBy(fn (Student $st) => $st->user?->name ?? '')
                ->values()
            : collect();

        if ($type === 'ekskul') {
            $ekskulRows = $students->map(fn (Student $st) => [
                'name' => (string) ($st->user?->name ?? ''),
                'class_name' => $className,
            ]);

            $fileName = "TEMPLATE_NILAI_EKSKUL_{$endYear}_{$safeClass}.xlsx";

            return Excel::download(
                new ExtracurricularGradeSheetTemplateExport(
                    className: $className,
                    academicYearName: $yearName,
                    students: $ekskulRows,
                ),
                $fileName
            );
        }

        $mapelRows = $students->map(fn (Student $st) => [
            'nis' => (string) ($st->nis ?? ''),
            'nisn' => (string) ($st->nisn ?? ''),
            'name' => (string) ($st->user?->name ?? ''),
            'gender' => strtoupper((string) ($st->gender ?? '')),
        ]);

        $semesterSlug = strtoupper($semester === 'ganjil' ? 'GANJIL' : 'GENAP');
        $fileName = "TEMPLATE_NILAI_MAPEL_{$semesterSlug}_{$endYear}_{$safeClass}.xlsx";

        return Excel::download(
            new SubjectGradeSheetTemplateExport(
                className: $className,
                academicYearName: $yearName,
                semester: $semester,
                students: $mapelRows,
                schoolName: $school?->name ?? 'SMK',
            ),
            $fileName
        );
    }

    public function exportGradeSubmissions(Request $request): BinaryFileResponse
    {
        $user = auth()->user();
        $school = app(TenantContext::class)->school() ?? $user->school;
        $teacher = $user->teacher;

        $academicYears = AcademicYear::chronologicalDesc()->get();
        $activeYear = $request->filled('academic_year_id')
            ? ($academicYears->firstWhere('id', $request->integer('academic_year_id')) ?? $academicYears->firstWhere('is_active', true))
            : $academicYears->firstWhere('is_active', true);

        $homeroomClasses = $user->role === 'admin-sekolah'
            ? SchoolClass::orderBy('grade_level')->orderBy('name')->get()
            : ($teacher ? SchoolClass::where('homeroom_teacher_id', $teacher->id)->orderByDesc('grade_level')->orderBy('name')->get() : collect());

        $schoolClass = $request->filled('class_id')
            ? ($homeroomClasses->firstWhere('id', $request->integer('class_id')) ?? $homeroomClasses->first())
            : $homeroomClasses->first();

        abort_unless($schoolClass && $activeYear, 404, 'Kelas atau tahun ajaran tidak ditemukan.');

        $courseClasses = CourseClass::with(['subject', 'teacher.user'])
            ->where('class_id', $schoolClass->id)
            ->where('academic_year_id', $activeYear->id)
            ->get()
            ->sortBy(fn (CourseClass $cc) => $cc->subject?->name ?? '')
            ->values();

        $activeStudents = Student::with('user')
            ->where('current_class_id', $schoolClass->id)
            ->active()
            ->get()
            ->sortBy(fn (Student $st) => $st->user?->name ?? '')
            ->values();

        $gradesByCourseClass = $courseClasses->isNotEmpty()
            ? SubjectFinalGrade::whereIn('course_class_id', $courseClasses->pluck('id'))
                ->where('academic_year_id', $activeYear->id)
                ->get()
                ->groupBy('course_class_id')
            : collect();

        $allGradeStudentIds = $gradesByCourseClass->flatten(1)->pluck('student_id')->unique()->values();
        $activeStudentIds = $activeStudents->pluck('id');
        $missingGradeStudentIds = $allGradeStudentIds->diff($activeStudentIds)->values();
        $preloadedHistoricalStudents = $missingGradeStudentIds->isNotEmpty()
            ? Student::with('user')->whereIn('id', $missingGradeStudentIds)->get()->keyBy('id')
            : collect();

        $summaryRows = collect();
        $subjectSheets = [];
        $usedSheetTitles = ['status setoran'];
        $semester = strtolower((string) ($activeYear->semester ?? 'genap'));

        foreach ($courseClasses as $cc) {
            $grades = ($gradesByCourseClass->get($cc->id) ?? collect())->keyBy('student_id');
            $sheetStudents = $this->resolveExportStudentsForCourseClass($activeStudents, $grades, $preloadedHistoricalStudents);
            $lockedGrades = $grades->where('status', 'locked');
            $lockedCount = $lockedGrades->count();
            $numericScores = $grades->pluck('numeric_score')->filter(fn ($v) => $v !== null && is_numeric($v));
            $avg = $numericScores->isNotEmpty() ? (float) $numericScores->avg() : null;

            $summaryRows->push([
                'subject' => (string) ($cc->subject?->name ?? '-'),
                'teacher' => (string) ($cc->teacher?->user?->name ?? '-'),
                'total_students' => $sheetStudents->count(),
                'locked_count' => $lockedCount,
                'average' => $avg,
                'status' => $lockedCount > 0 ? "Terkunci ({$lockedCount} siswa)" : 'Belum Setor',
            ]);

            $subjectSheets[] = new SubjectGradeSheetTemplateExport(
                className: $schoolClass->name,
                academicYearName: $activeYear->name,
                semester: $semester,
                students: $this->buildSubjectStudentExportRows($sheetStudents, $grades),
                schoolName: $school?->name ?? 'SMK',
                subjectName: $cc->subject?->name,
                teacherName: $cc->teacher?->user?->name,
                teacherNip: $cc->teacher?->nip,
                sheetTitleOverride: $this->resolveUniqueSheetTitle((string) ($cc->subject?->name ?? 'Mapel'), $usedSheetTitles),
            );
        }

        $safeClass = preg_replace('/[^A-Za-z0-9]+/', '_', strtoupper($schoolClass->name)) ?: 'KELAS';
        $semesterSlug = strtoupper($semester === 'ganjil' ? 'GANJIL' : 'GENAP');
        $yearParts = explode('/', $activeYear->name);
        $endYear = isset($yearParts[1]) && is_numeric($yearParts[1]) ? $yearParts[1] : date('Y');
        $fileName = "SETORAN_NILAI_MAPEL_{$semesterSlug}_{$endYear}_{$safeClass}.xlsx";

        return Excel::download(
            new SubjectGradeSubmissionWorkbookExport(
                className: $schoolClass->name,
                academicYearName: $activeYear->name,
                semester: $semester,
                summaryRows: $summaryRows,
                subjectSheets: $subjectSheets,
                schoolName: $school?->name ?? 'SMK',
            ),
            $fileName
        );
    }

    public function exportCourseClassGrades(Request $request, CourseClass $courseClass): BinaryFileResponse
    {
        $user = auth()->user();
        $school = app(TenantContext::class)->school() ?? $user->school;
        $courseClass->loadMissing(['schoolClass', 'academicYear', 'subject', 'teacher.user']);

        abort_unless((int) $courseClass->school_id === (int) $user->school_id, 403);
        if ($user->role !== 'admin-sekolah') {
            $teacher = $user->teacher;
            abort_unless(
                $teacher && $courseClass->schoolClass && (int) $courseClass->schoolClass->homeroom_teacher_id === (int) $teacher->id,
                403,
                'Anda hanya berwenang mengekspor nilai kelas perwalian Anda.'
            );
        }

        $schoolClass = $courseClass->schoolClass;
        $academicYear = $courseClass->academicYear;
        abort_unless($schoolClass && $academicYear, 404);

        $activeStudents = Student::with('user')
            ->where('current_class_id', $schoolClass->id)
            ->active()
            ->get()
            ->sortBy(fn (Student $st) => $st->user?->name ?? '')
            ->values();

        $gradesByStudent = SubjectFinalGrade::where('course_class_id', $courseClass->id)
            ->where('academic_year_id', $academicYear->id)
            ->get()
            ->keyBy('student_id');

        $students = $this->resolveExportStudentsForCourseClass($activeStudents, $gradesByStudent);

        $semester = strtolower((string) ($academicYear->semester ?? 'genap'));
        $safeClass = preg_replace('/[^A-Za-z0-9]+/', '_', strtoupper($schoolClass->name)) ?: 'KELAS';
        $safeSubject = preg_replace('/[^A-Za-z0-9]+/', '_', strtoupper((string) ($courseClass->subject?->name ?? 'MAPEL'))) ?: 'MAPEL';
        $semesterSlug = strtoupper($semester === 'ganjil' ? 'GANJIL' : 'GENAP');
        $yearParts = explode('/', $academicYear->name);
        $endYear = isset($yearParts[1]) && is_numeric($yearParts[1]) ? $yearParts[1] : date('Y');
        $fileName = "NILAI_{$safeSubject}_{$semesterSlug}_{$endYear}_{$safeClass}.xlsx";

        return Excel::download(
            new SubjectGradeSheetTemplateExport(
                className: $schoolClass->name,
                academicYearName: $academicYear->name,
                semester: $semester,
                students: $this->buildSubjectStudentExportRows($students, $gradesByStudent),
                schoolName: $school?->name ?? 'SMK',
                subjectName: $courseClass->subject?->name,
                teacherName: $courseClass->teacher?->user?->name,
                teacherNip: $courseClass->teacher?->nip,
            ),
            $fileName
        );
    }

    /**
     * Merge currently active class students with any students who already have grade records
     * (e.g. graduated, transferred, or promoted students in historical semesters).
     *
     * @param  \Illuminate\Support\Collection<int, Student>  $activeClassStudents
     * @param  \Illuminate\Support\Collection<int, SubjectFinalGrade>  $gradesByStudent
     * @param  \Illuminate\Support\Collection<int, Student>|null  $preloadedStudentsById
     * @return \Illuminate\Support\Collection<int, Student>
     */
    protected function resolveExportStudentsForCourseClass(
        $activeClassStudents,
        $gradesByStudent,
        $preloadedStudentsById = null,
    ) {
        $studentsById = $activeClassStudents->keyBy('id');
        $missingIds = $gradesByStudent->keys()
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $studentsById->has($id))
            ->values();

        if ($missingIds->isNotEmpty()) {
            $missingStudents = $preloadedStudentsById
                ? $preloadedStudentsById->only($missingIds->all())
                : Student::with('user')->whereIn('id', $missingIds)->get();

            foreach ($missingStudents as $student) {
                $studentsById->put($student->id, $student);
            }
        }

        return $studentsById
            ->sortBy(fn (Student $st) => mb_strtolower((string) ($st->user?->name ?? '')))
            ->values();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Student>  $students
     * @param  \Illuminate\Support\Collection<int, SubjectFinalGrade>  $gradesByStudent
     * @return \Illuminate\Support\Collection<int, array{nis: string, nisn: string, name: string, gender: string, score: mixed, strength: ?string, guidance: ?string}>
     */
    protected function buildSubjectStudentExportRows($students, $gradesByStudent)
    {
        return $students->map(function (Student $st) use ($gradesByStudent) {
            /** @var SubjectFinalGrade|null $grade */
            $grade = $gradesByStudent->get($st->id);

            return [
                'nis' => (string) ($st->nis ?? ''),
                'nisn' => (string) ($st->nisn ?? ''),
                'name' => (string) ($st->user?->name ?? ''),
                'gender' => strtoupper((string) ($st->gender ?? '')),
                'score' => $grade && $grade->numeric_score !== null ? (float) $grade->numeric_score : '',
                'strength' => $grade?->competency_strength,
                'guidance' => $grade?->competency_guidance,
            ];
        });
    }

    /**
     * @param  array<int, string>  $usedTitles
     */
    protected function resolveUniqueSheetTitle(string $rawTitle, array &$usedTitles): string
    {
        $clean = trim(preg_replace('/[:\\\\\/?*\[\]]+/', ' ', $rawTitle) ?? '') ?: 'Mapel';
        $base = mb_substr($clean, 0, 31);
        $candidate = $base;
        $counter = 2;

        while (in_array(mb_strtolower($candidate), $usedTitles, true)) {
            $suffix = " {$counter}";
            $candidate = mb_substr($clean, 0, 31 - mb_strlen($suffix)).$suffix;
            $counter++;
        }

        $usedTitles[] = mb_strtolower($candidate);

        return $candidate;
    }

    protected function authorizeP5Manage(P5Project $project): void
    {
        $user = auth()->user();
        if ((int) $project->school_id !== (int) $user->school_id) {
            abort(403);
        }

        $isCoordinator = $user->teacher && (int) $project->coordinator_id === (int) $user->teacher->id;
        $isHomeroom = $user->teacher && $user->teacher->homeroomClasses()->where('grade_level', $project->grade_level)->exists();
        if (! $isCoordinator && ! $isHomeroom && $user->role !== 'admin-sekolah') {
            abort(403, 'Hanya koordinator projek, wali kelas tingkat terkait, atau admin sekolah yang dapat mengubah projek P5.');
        }
    }
}
