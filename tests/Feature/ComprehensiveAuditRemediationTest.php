<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\GatePass;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\Major;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentRevisionRequest;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use App\Services\AcademicPromotionService;
use App\Services\AttendanceReconciliationService;
use App\Services\GradeCalculationService;
use App\Services\Spreadsheet\XlsxSheetReader;
use App\Services\StudentAcademicHistoryService;
use App\Services\SubjectGradeSheetImportService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use LogicException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ComprehensiveAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cross_tenant_nisn_hijacking_and_cross_class_homeroom_grade_import_are_blocked(): void
    {
        $schoolA = School::where('npsn', '20209203')->firstOrFail();
        $studentA = Student::withoutGlobalScopes()->where('nisn', '0081234561')->firstOrFail();
        $originalClassId = $studentA->current_class_id;

        $schoolB = School::create([
            'npsn' => '20288888',
            'name' => 'SMK Negeri Tenant Lain',
            'slug' => 'smkn-tenant-lain',
            'is_active' => true,
        ]);
        Major::withoutGlobalScopes()->create([
            'school_id' => $schoolB->id,
            'code' => 'GP',
            'name' => 'Geologi Pertambangan',
            'program_duration_years' => 4,
        ]);

        // Build synthetic grade sheet containing School A's student NISN ('0081234561')
        $tmpFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cross_tenant_grade_test.xlsx';
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('X GP 2');
        $sheet->setCellValue('A8', 'DAFTAR NILAI AKHIR MATA PELAJARAN');
        $sheet->setCellValue('A9', 'TAHUN PELAJARAN 2025/2026 SEMESTER GANJIL');
        $sheet->setCellValue('C11', 'Mata Pelajaran : Matematika');
        $sheet->setCellValue('H11', 'Kelas : X GP 2');
        $sheet->setCellValue('A13', 'NO');
        $sheet->setCellValue('B13', 'NIS');
        $sheet->setCellValue('C13', 'NISN');
        $sheet->setCellValue('D13', 'NAMA SISWA');
        $sheet->setCellValue('E13', 'L/P');
        $sheet->setCellValue('F13', 'NILAI RAPOR');
        $sheet->setCellValue('A16', '1');
        $sheet->setCellValue('B16', '25261001');
        $sheet->setCellValue('C16', '0081234561');
        $sheet->setCellValue('D16', 'SISWA BAJAKAN');
        $sheet->setCellValue('E16', 'L');
        $sheet->setCellValue('F16', '88');
        $sheet->setCellValue('G16', 'Menguasai operasi aljabar');
        (new Xlsx($spreadsheet))->save($tmpFile);

        try {
            app(TenantContext::class)->setSchool($schoolB);
            app(SubjectGradeSheetImportService::class)->importFilesToDatabase([$tmpFile], $schoolB);

            // Student A must remain strictly inside School A
            $studentAFresh = Student::withoutGlobalScopes()->findOrFail($studentA->id);
            $this->assertSame($schoolA->id, $studentAFresh->school_id);
            $this->assertSame($originalClassId, $studentAFresh->current_class_id);

            // Homeroom teacher of X GP 1 in School A cannot upload workbook targeting X GP 2 -> 403
            app(TenantContext::class)->setSchool($schoolA);
            $waliXGp1 = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
            $upload = new UploadedFile(
                $tmpFile,
                'NILAI_X_GP_2.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($waliXGp1)
                ->post(route('homeroom.rapor.import-grades'), ['grade_files' => [$upload]])
                ->assertForbidden();
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_vokatrack_sso_blocks_super_admin_and_audit_log_is_immutable(): void
    {
        config([
            'vokalearn.vokatrack.sso_secret' => 'audit-sso-secret-key',
            'vokalearn.vokatrack.api_url' => 'https://vokatrack.example.test',
        ]);

        $superAdmin = User::where('email', 'superadmin@vokalearn.id')->firstOrFail();

        // Outbound SSO launch blocked for Super Admin
        $this->actingAs($superAdmin)
            ->get(route('sso.vokatrack.launch'))
            ->assertForbidden();

        auth()->logout();

        // Crafted valid HMAC SSO token for super-admin without school/npsn must be rejected
        $payload = [
            'jti' => bin2hex(random_bytes(16)),
            'email' => $superAdmin->email,
            'npsn' => null,
            'exp' => now()->addMinute()->timestamp,
        ];
        $encoded = rtrim(strtr(base64_encode((string) json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, 'audit-sso-secret-key');

        $this->post(route('sso.vokatrack'), ['token' => "{$encoded}.{$sig}"])
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // AuditLog immutability guard
        $log = AuditLog::create([
            'action' => 'security.immutable_check',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_anti_cascade_delete_guards_preserve_academic_history(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $subject = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $courseClass = CourseClass::where('subject_id', $subject->id)->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        // Deleting a subject that has course classes / question banks is blocked safely
        $this->actingAs($admin)
            ->delete(route('admin.academic.subjects.destroy', $subject))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('subjects', ['id' => $subject->id]);

        // Deleting a course class with modules/exams/sessions is blocked safely
        $this->actingAs($admin)
            ->delete(route('admin.schedules.courses.destroy', $courseClass))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('course_classes', ['id' => $courseClass->id]);

        // Deleting a teacher account tied to courses is blocked safely (no 500 QueryException)
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $guru))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $guru->id]);
    }

    public function test_graded_submission_protection_weighted_rubric_sequential_modules_and_exam_end_at_cap(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $mod1 = $cc->modules()->orderBy('order_index')->firstOrFail();

        // 1. Weighted rubric math (K3 weight 20 -> 70, Hasil Akhir weight 80 -> 95 => weighted = 90.0, NOT unweighted 82.5)
        $assign = Assignment::create([
            'school_id' => $school->id,
            'module_id' => $mod1->id,
            'title' => 'Praktik Rubrik Berbobot',
            'type' => 'praktik',
            'rubric_schema' => [
                ['aspect' => 'K3', 'weight' => 20],
                ['aspect' => 'Hasil Akhir', 'weight' => 80],
            ],
            'allow_late' => true,
        ]);

        $this->actingAs($siswa)
            ->post(route('student.assignments.submit', $assign), ['submission_text' => 'Karya asli'])
            ->assertSessionHas('success');

        $sub = AssignmentSubmission::where('assignment_id', $assign->id)->where('student_id', $siswa->student->id)->firstOrFail();

        $this->actingAs($guru)
            ->post(route('teacher.submissions.grade', $sub), [
                'rubric_scores' => ['K3' => 70, 'Hasil Akhir' => 95],
                'is_portfolio' => '1',
            ])
            ->assertSessionHas('success');

        $this->assertSame(90.0, (float) $sub->fresh()->final_score);
        $this->assertTrue($sub->fresh()->is_portfolio);

        // 2. Re-submitting after grading resets final_score, graded_at, and public portfolio curation until re-graded
        $this->actingAs($siswa)
            ->post(route('student.assignments.submit', $assign), ['submission_text' => 'Revisi karya perlu dinilai ulang'])
            ->assertSessionHas('success');
        $subFresh = $sub->fresh();
        $this->assertNull($subFresh->final_score);
        $this->assertNull($subFresh->graded_at);
        $this->assertFalse($subFresh->is_portfolio);

        // 3. Recursive sequential module check: Mod 1 (incomplete material) -> Mod 2 (no materials/quizzes) -> Mod 3 (sequential)
        LearningMaterial::create([
            'school_id' => $school->id,
            'module_id' => $mod1->id,
            'title' => 'Materi Wajib Bab 1',
            'content_type' => 'text',
            'body' => 'Isi materi',
            'order_index' => 99,
        ]);
        $mod2 = LearningModule::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Bab 2 Hanya Tugas',
            'order_index' => 50,
            'is_sequential' => true,
            'is_published' => true,
        ]);
        $mod3 = LearningModule::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Bab 3 Lanjutan',
            'order_index' => 51,
            'is_sequential' => true,
            'is_published' => true,
        ]);
        $modDraft = LearningModule::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Bab Draft',
            'order_index' => 1,
            'is_sequential' => false,
            'is_published' => false,
        ]);

        $this->assertFalse($mod2->isUnlockedFor($siswa->student));
        $this->assertFalse($mod3->isUnlockedFor($siswa->student));
        $this->assertFalse($modDraft->isUnlockedFor($siswa->student));

        // 4. ExamAttempt::expiresAt() caps at Exam.end_at
        $endAt = now()->addMinutes(5);
        $exam = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'ASAS Window Ketat',
            'exam_type' => 'asas',
            'token' => 'WIN123',
            'duration_minutes' => 90,
            'end_at' => $endAt,
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        $attempt = ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'student_id' => $siswa->student->id,
            'started_at' => now(),
            'question_order' => [],
            'answers' => [],
            'status' => 'in_progress',
        ]);

        $this->assertEquals($endAt->timestamp, $attempt->fresh(['exam'])->expiresAt()->timestamp);
    }

    public function test_ontime_checkin_is_not_overwritten_by_late_duplicate_and_pwa_start_url_is_multi_role_safe(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $school->update(['latitude' => -7.21, 'longitude' => 107.90]);
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail()->student;
        $service = app(AttendanceReconciliationService::class);

        Carbon::setTestNow(Carbon::today('Asia/Jakarta')->setTime(6, 45));
        $first = $service->checkInGate($siswa, -7.21, 107.90);
        $this->assertSame('hadir', $first->gate_status);

        // Accidental second check-in at 07:45 must NOT downgrade gate_status to terlambat or add discipline points
        Carbon::setTestNow(Carbon::today('Asia/Jakarta')->setTime(7, 45));
        $second = $service->checkInGate($siswa, -7.21, 107.90);
        $this->assertSame('hadir', $second->gate_status);
        $this->assertSame(1, SchoolAttendance::where('student_id', $siswa->id)->count());
        Carbon::setTestNow();

        // PWA manifest start_url is multi-role safe (/login)
        $manifest = json_decode(File::get(public_path('manifest.webmanifest')), true);
        $this->assertSame('/login', $manifest['start_url']);
    }

    public function test_multi_attempt_quiz_takes_max_score_and_ignores_pending_manual_grading_attempts(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail()->student;
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();

        // Isolate formative calculation to quizzes only for this assertion
        AssignmentSubmission::where('student_id', $siswa->id)->delete();
        ExamAttempt::where('student_id', $siswa->id)->delete();
        SubjectFinalGrade::where('student_id', $siswa->id)->where('course_class_id', $cc->id)->delete();

        $quiz1 = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Kuis Multi Percobaan',
            'exam_type' => 'kuis',
            'token' => 'QMAX01',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'is_published' => true,
        ]);

        // Attempt 1 = 40, Attempt 2 = 90 -> Quiz 1 score must be max(40, 90) = 90, NOT avg = 65
        ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $quiz1->id,
            'student_id' => $siswa->id,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(45),
            'question_order' => [],
            'answers' => [],
            'score' => 40,
            'needs_manual_grading' => false,
            'status' => 'graded',
        ]);
        ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $quiz1->id,
            'student_id' => $siswa->id,
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now()->subMinutes(10),
            'question_order' => [],
            'answers' => [],
            'score' => 90,
            'needs_manual_grading' => false,
            'status' => 'graded',
        ]);

        // Quiz 2 still awaits teacher essay grading -> must NOT drag formative average down prematurely
        $quizPendingEssay = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Kuis Esai Belum Dinilai',
            'exam_type' => 'kuis',
            'token' => 'QESS02',
            'duration_minutes' => 30,
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $quizPendingEssay->id,
            'student_id' => $siswa->id,
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(5),
            'question_order' => [],
            'answers' => [],
            'score' => 20,
            'needs_manual_grading' => true,
            'status' => 'submitted',
        ]);

        app(GradeCalculationService::class)->recalculateForCourseClass($cc);

        $grade = SubjectFinalGrade::where('course_class_id', $cc->id)
            ->where('student_id', $siswa->id)
            ->firstOrFail();

        $this->assertSame(90.0, (float) $grade->formative_score);
    }

    public function test_homeroom_extracurricular_import_respects_allowed_classes_and_xxe_xlsx_is_rejected(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $studentXGp1 = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail()->student;
        $majorGp = Major::where('code', 'GP')->firstOrFail();
        $classXGp2 = SchoolClass::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'X GP 2'],
            ['major_id' => $majorGp->id, 'grade_level' => 10, 'is_active' => true]
        );
        $otherUser = User::create([
            'school_id' => $school->id,
            'name' => 'Budi Santoso Kelas Sebelah',
            'email' => 'budi.xgp2@smkn2garut.vokalearn.id',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $studentXGp2 = Student::create([
            'school_id' => $school->id,
            'user_id' => $otherUser->id,
            'major_id' => $majorGp->id,
            'current_class_id' => $classXGp2->id,
            'nis' => '25269991',
            'nisn' => '0089999991',
            'gender' => 'L',
            'status' => 'aktif',
        ]);

        $tmpEkskul = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ekskul_homeroom_scope_2026.xlsx';
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PRAMUKA');
        $sheet->setCellValue('B2', 'Daftar Nilai Ekstrakurikuler Pramuka');
        $sheet->setCellValue('B5', 'NO');
        $sheet->setCellValue('C5', 'NAMA');
        $sheet->setCellValue('D5', 'PREDIKAT');
        $sheet->setCellValue('E5', 'KETERANGAN');
        $sheet->setCellValue('F5', 'KELAS');
        $sheet->setCellValue('B6', '1');
        $sheet->setCellValue('C6', $studentXGp1->user->name);
        $sheet->setCellValue('D6', 'A');
        $sheet->setCellValue('E6', 'Sangat Aktif');
        $sheet->setCellValue('F6', 'X GP 1');
        $sheet->setCellValue('B7', '2');
        $sheet->setCellValue('C7', $otherUser->name);
        $sheet->setCellValue('D7', 'A');
        $sheet->setCellValue('E7', 'Sangat Aktif');
        $sheet->setCellValue('F7', 'X GP 2');
        (new Xlsx($spreadsheet))->save($tmpEkskul);

        $tmpXxe = sys_get_temp_dir().DIRECTORY_SEPARATOR.'malicious_xxe.xlsx';
        copy($tmpEkskul, $tmpXxe);
        $zip = new ZipArchive;
        $zip->open($tmpXxe);
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe "bar">]><workbook/>');
        $zip->close();

        try {
            $stats = app(SubjectGradeSheetImportService::class)->importFilesToDatabase(
                [$tmpEkskul],
                $school,
                actorId: null,
                syncActiveClassProgression: false,
                activateLatestAcademicYear: false,
                allowedClassNames: ['X GP 1']
            );

            $this->assertSame(1, $stats['ekskul_matched']);
            $this->assertTrue(ReportCard::where('student_id', $studentXGp1->id)->exists());
            $this->assertFalse(ReportCard::where('student_id', $studentXGp2->id)->exists());

            $this->expectException(RuntimeException::class);
            app(XlsxSheetReader::class)->loadWithMerges($tmpXxe);
        } finally {
            @unlink($tmpEkskul);
            @unlink($tmpXxe);
        }
    }

    public function test_draft_grades_are_hidden_from_student_history_and_student_revision_requests(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswaUser = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = $siswaUser->student;
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();

        $draftGrade = SubjectFinalGrade::updateOrCreate(
            [
                'school_id' => $school->id,
                'academic_year_id' => $cc->academic_year_id,
                'course_class_id' => $cc->id,
                'student_id' => $siswa->id,
            ],
            [
                'formative_score' => 84,
                'summative_score' => 86,
                'pts_score' => 80,
                'pas_score' => 85,
                'numeric_score' => 85,
                'status' => 'draft',
            ]
        );

        // Student/Parent view (onlyReleasedReportCards = true) must NOT expose draft SubjectFinalGrade
        $studentHistory = app(StudentAcademicHistoryService::class)->buildStudentHistory($siswa, true);
        $visibleScores = collect($studentHistory['semesters'])->flatMap(fn ($s) => $s['grades']);
        $this->assertCount(0, $visibleScores->where('id', $draftGrade->id));

        // Staff view (onlyReleasedReportCards = false) still sees draft grade
        $staffHistory = app(StudentAcademicHistoryService::class)->buildStudentHistory($siswa, false);
        $staffScores = collect($staffHistory['semesters'])->flatMap(fn ($s) => $s['grades']);
        $this->assertCount(1, $staffScores->where('id', $draftGrade->id));

        // Student cannot submit a formal revision dispute against an unreleased draft grade
        $this->actingAs($siswaUser)
            ->post(route('student.revisions.grade'), [
                'subject_final_grade_id' => $draftGrade->id,
                'proposed_value' => '92',
                'reason' => 'Mohon cek ulang nilai praktik sebelum terkunci.',
            ])
            ->assertNotFound();
        $this->assertSame(0, StudentRevisionRequest::where('subject_final_grade_id', $draftGrade->id)->count());
    }

    public function test_manual_attendance_override_and_pulang_awal_gate_pass_survive_end_of_day_reconciliation(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $school->update(['latitude' => -7.21, 'longitude' => 107.90]);
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail()->student;
        $service = app(AttendanceReconciliationService::class);
        $today = Carbon::parse('2026-12-22', 'Asia/Jakarta')->startOfDay();

        // 1. Check-in then manual override to 'alfa' must clear checkin_at and NOT revert to hadir_penuh on reconciliation
        Carbon::setTestNow($today->copy()->setTime(6, 50));
        $service->checkInGate($siswa, -7.21, 107.90);
        $overridden = $service->overrideManualAttendance($siswa, $today, 'alfa', 'Koreksi piket salah akun', $admin->id);
        $this->assertNull($overridden->checkin_at);

        $reconciled = $service->reconcileDailyStatus($siswa, $today);
        $this->assertSame('alfa', $reconciled->final_status);

        // 2. Check-in + official 'pulang_awal' GatePass must NOT become 'tidak_checkout' at end-of-day evaluation
        SchoolAttendance::where('student_id', $siswa->id)->delete();
        Carbon::setTestNow($today->copy()->setTime(6, 55));
        $service->checkInGate($siswa, -7.21, 107.90);

        GatePass::create([
            'school_id' => $school->id,
            'student_id' => $siswa->id,
            'issued_by' => $admin->id,
            'pass_date' => $today->toDateString(),
            'type' => 'pulang_awal',
            'reason' => 'Kontrol kesehatan terjadwal',
            'leave_time' => '11:30',
            'pass_code' => 'GP-PULANG-01',
        ]);

        Carbon::setTestNow($today->copy()->setTime(17, 0));
        $service->evaluateSchoolDaily($school, $today, endOfDay: true);
        Carbon::setTestNow();

        $afterEod = SchoolAttendance::where('student_id', $siswa->id)->firstOrFail();
        $this->assertNotSame('tidak_checkout', $afterEod->final_status);
        $this->assertSame('hadir_penuh', $afterEod->final_status);
    }

    public function test_alumni_graduation_without_prior_enrollment_retains_historical_course_access_and_empty_submission_is_rejected(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswaUser = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = $siswaUser->student;
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $mod = $cc->modules()->where('is_published', true)->firstOrFail();

        // 1. Empty assignment submission (neither text nor file) is rejected
        $assign = Assignment::create([
            'school_id' => $school->id,
            'module_id' => $mod->id,
            'title' => 'Tugas Uji Validasi Kosong',
            'type' => 'pengetahuan',
            'allow_late' => true,
        ]);

        $this->actingAs($siswaUser)
            ->post(route('student.assignments.submit', $assign), [])
            ->assertSessionHasErrors('submission_text');

        // 2. Graduating a student who had no prior StudentEnrollment row still records historical enrollment so Alumni Mode works
        $sourceClass = $siswa->currentClass;
        StudentEnrollment::where('student_id', $siswa->id)->delete();

        app(AcademicPromotionService::class)->processClassPromotion(
            $cc->academicYear,
            $sourceClass,
            null,
            [$siswa->id => 'lulus']
        );

        $siswaFresh = $siswa->fresh();
        $this->assertSame('lulus', $siswaFresh->status);
        $this->assertNull($siswaFresh->current_class_id);
        $this->assertTrue(
            StudentEnrollment::where('student_id', $siswa->id)
                ->where('class_id', $sourceClass->id)
                ->where('status', 'lulus')
                ->exists()
        );
        $this->assertTrue(Gate::forUser($siswaUser->fresh())->allows('viewAsStudent', $cc));
    }
}
