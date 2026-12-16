<?php

namespace Tests\Feature;

use App\Models\AcademicHoliday;
use App\Models\AcademicYear;
use App\Models\ClassSession;
use App\Models\CourseClass;
use App\Models\DisciplineRecord;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\GatePass;
use App\Models\LearningMaterial;
use App\Models\LessonSlot;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\AcademicPromotionService;
use App\Services\AttendanceReconciliationService;
use App\Services\ExamGradingService;
use App\Services\GradeCalculationService;
use App\Services\ReportCardService;
use App\Services\ScheduleConflictService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VokaLearnCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_multi_tenant_isolation_and_inactive_school_login_blocked(): void
    {
        $admin1 = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin1);
        app(TenantContext::class)->setSchool($admin1->school);

        // Only SMKN 2 Garut Geologi Pertambangan major visible under global scope
        $this->assertEquals(1, Major::count());

        // Deactivate school 2 and verify login is blocked
        $school2 = School::where('npsn', '20219902')->firstOrFail();
        $school2->update(['is_active' => false]);

        $this->post('/logout');
        $response = $this->post('/login', [
            'email' => 'admin@smkmandiri.vokalearn.id',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_super_admin_can_impersonate_and_leave(): void
    {
        $super = User::where('email', 'superadmin@vokalearn.id')->firstOrFail();
        $school1 = School::where('npsn', '20209203')->firstOrFail();

        $this->actingAs($super)
            ->post(route('super-admin.schools.impersonate', $school1))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertEquals('admin@smkn2garut.vokalearn.id', auth()->user()->email);

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('super-admin.dashboard'));

        $this->assertEquals($super->id, auth()->id());
    }

    public function test_promotion_wizard_handles_3_year_and_4_year_majors(): void
    {
        $school1 = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school1);

        $service = app(AcademicPromotionService::class);
        $nextYear = AcademicYear::create([
            'school_id' => $school1->id,
            'name' => '2027/2028',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        // 1. 4-year major (Geologi Pertambangan): Grade XIII graduates to Alumni
        $xiiiGp = SchoolClass::where('name', 'XIII GP 1')->firstOrFail();
        $summary4yr = $service->processClassPromotion($nextYear, $xiiiGp, null, []);
        $this->assertEquals(1, $summary4yr['graduated']);

        $student4th = Student::where('nisn', '0071234562')->firstOrFail();
        $this->assertEquals('lulus', $student4th->status);

        // 2. Grade X -> Grade XI promotion
        $xGp = SchoolClass::where('name', 'X GP 1')->firstOrFail();
        $xiGp = SchoolClass::where('name', 'XI GP 1')->firstOrFail();
        $summary3yr = $service->processClassPromotion($nextYear, $xGp, $xiGp, []);
        $this->assertEquals(1, $summary3yr['promoted']);

        $student1 = Student::where('nisn', '0081234561')->firstOrFail();
        $this->assertEquals($xiGp->id, $student1->current_class_id);

        // 3. 3-year major terminal Grade XII graduates to Alumni
        $major3yr = Major::create(['school_id' => $school1->id, 'code' => 'TMB3', 'name' => 'Teknik Tambang (3 Tahun)', 'program_duration_years' => 3]);
        $xii3yr = SchoolClass::create(['school_id' => $school1->id, 'major_id' => $major3yr->id, 'grade_level' => 12, 'name' => 'XII TMB3 1']);
        $u3 = User::create(['school_id' => $school1->id, 'name' => 'Siswa 3 Tahun', 'email' => 'siswa3th@smkn2garut.vokalearn.id', 'password' => bcrypt('password'), 'role' => 'siswa']);
        $s3 = Student::create(['school_id' => $school1->id, 'user_id' => $u3->id, 'major_id' => $major3yr->id, 'current_class_id' => $xii3yr->id, 'nis' => '24259901', 'nisn' => '0099001122', 'status' => 'aktif']);
        $summaryTerminal3yr = $service->processClassPromotion($nextYear, $xii3yr, null, []);
        $this->assertEquals(1, $summaryTerminal3yr['graduated']);
        $this->assertEquals('lulus', $s3->fresh()->status);
    }

    public function test_schedule_conflict_service_blocks_teacher_and_room_conflicts(): void
    {
        $school1 = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school1);

        $conflictService = app(ScheduleConflictService::class);
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $xiGp = SchoolClass::where('name', 'XI GP 1')->firstOrFail();
        $subjTopo = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $guru = Teacher::whereHas('user', fn ($q) => $q->where('email', 'herdi@smkn2garut.vokalearn.id'))->firstOrFail();
        $slot1 = LessonSlot::where('slot_number', 1)->firstOrFail();
        $slot2 = LessonSlot::where('slot_number', 2)->firstOrFail();

        $otherCourse = CourseClass::create([
            'school_id' => $school1->id,
            'academic_year_id' => $year->id,
            'class_id' => $xiGp->id,
            'subject_id' => $subjTopo->id,
            'teacher_id' => $guru->id,
            'weekly_jp' => 4,
        ]);

        // Seeded schedule has Herdi teaching Day 1, Slot 1-3 -> must fail teacher conflict
        $this->expectException(ValidationException::class);
        $conflictService->validateAndBuildPayload($otherCourse, 1, $slot1->id, $slot2->id, 'Lab Survei 2', 'praktik');
    }

    public function test_cbt_auto_grading_and_kktp_remedial_detection(): void
    {
        $school1 = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school1);

        $exam = Exam::firstOrFail();
        $student = Student::where('nisn', '0081234561')->firstOrFail();
        $questions = QuestionBank::where('subject_id', $exam->courseClass->subject_id)->get();

        // Answer all wrong -> score 0 < KKTP 75 -> triggers perlu_remedial
        $wrongAnswers = [];
        foreach ($questions as $q) {
            $wrongAnswers[$q->id] = 'WRONG';
        }

        $attempt = ExamAttempt::create([
            'school_id' => $school1->id,
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'question_order' => $questions->pluck('id')->all(),
            'started_at' => now()->subMinutes(10),
            'answers' => $wrongAnswers,
            'tab_switch_count' => 2,
            'status' => 'in_progress',
        ]);

        $graded = app(ExamGradingService::class)->gradeAttempt($attempt);

        $this->assertEquals(0, $graded->score);
        $this->assertEquals('graded', $graded->status);
        $this->assertDatabaseHas('remedial_records', [
            'student_id' => $student->id,
            'source_type' => 'exam',
            'source_id' => $exam->id,
            'status' => 'perlu_remedial',
        ]);
    }

    public function test_two_layer_attendance_detects_bolos_mapel_and_respects_gate_pass_and_pkl(): void
    {
        $school1 = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school1);

        $service = app(AttendanceReconciliationService::class);
        $student = Student::where('nisn', '0081234561')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $ccWeb = CourseClass::firstOrFail();

        // Check-in at gate
        $service->checkInGate($student, $school1->latitude, $school1->longitude);

        $session = ClassSession::create([
            'school_id' => $school1->id,
            'course_class_id' => $ccWeb->id,
            'session_date' => now()->toDateString(),
            'topic' => 'Sesi Uji Bolos',
        ]);

        // Teacher marks student bolos_mapel -> gate mismatch + discipline + WA log + final_status bolos_mapel
        $service->verifySessionAttendance($session, [$student->id => 'bolos_mapel'], $guru->id);

        $this->assertDatabaseHas('class_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'bolos_mapel',
            'is_gate_mismatch' => true,
        ]);

        $att = SchoolAttendance::where('student_id', $student->id)->whereDate('attendance_date', now()->toDateString())->firstOrFail();
        $this->assertEquals('bolos_mapel', $att->final_status);
        $this->assertGreaterThan(0, DisciplineRecord::where('student_id', $student->id)->where('category', 'bolos_mapel')->count());
        $this->assertGreaterThan(0, WhatsappLog::where('category', 'bolos_mapel_alert')->count());

        // GatePass test: if student has gate pass on another session, bolos_mapel converts to dispen
        GatePass::create([
            'school_id' => $school1->id,
            'student_id' => $student->id,
            'issued_by' => $guru->id,
            'pass_date' => now()->addDay()->toDateString(),
            'leave_time' => '10:00',
            'reason' => 'Lomba LKS',
            'type' => 'izin_keluar',
            'pass_code' => 'GP-TEST01',
        ]);
        $sessionNext = ClassSession::create([
            'school_id' => $school1->id,
            'course_class_id' => $ccWeb->id,
            'session_date' => now()->addDay()->toDateString(),
            'topic' => 'Sesi Gate Pass',
        ]);
        $service->verifySessionAttendance($sessionNext, [$student->id => 'bolos_mapel'], $guru->id);

        $this->assertDatabaseHas('class_attendances', [
            'class_session_id' => $sessionNext->id,
            'student_id' => $student->id,
            'status' => 'dispen',
            'is_gate_mismatch' => false,
        ]);

        // PKL student bypasses Auto-Alfa
        $pklStudent = Student::where('nisn', '0071234563')->firstOrFail();
        $pklAtt = $service->reconcileDailyStatus($pklStudent, now());
        $this->assertEquals('sedang_pkl', $pklAtt->final_status);

        // Holiday skips daily evaluation
        AcademicHoliday::create([
            'school_id' => $school1->id,
            'holiday_date' => now()->addDays(2)->toDateString(),
            'name' => 'Libur Nasional',
            'type' => 'libur_nasional',
        ]);
        $this->assertEquals(0, $service->evaluateSchoolDaily($school1, now()->addDays(2)));
    }

    public function test_grade_lock_report_card_public_verify_and_vokatrack_api(): void
    {
        $school1 = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school1);

        $cc = CourseClass::firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $class = SchoolClass::where('name', 'X GP 1')->firstOrFail();

        app(GradeCalculationService::class)->recalculateForCourseClass($cc);
        $locked = app(GradeCalculationService::class)->lockCourseGrades($cc, $guru->id);
        $this->assertGreaterThan(0, $locked);

        $generated = app(ReportCardService::class)->pullGradesAndGenerateForClass($class, $year);
        $this->assertGreaterThan(0, $generated);

        $rc = ReportCard::firstOrFail();
        $this->get(route('public.verify.search', ['token' => 'CERT-SMKN2GRT-GP-2026']))
            ->assertOk()
            ->assertSee('DOKUMEN SERTIFIKAT VALID');

        $this->get(route('public.verify.search', ['token' => $rc->verification_token]))
            ->assertOk()
            ->assertSee('RAPOR DIGITAL VALID');

        // VokaTrack Integration API
        $token = config('vokalearn.vokatrack.api_token');
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/vokatrack/schools/{$school1->npsn}/master")
            ->assertOk()
            ->assertJsonStructure(['school' => ['npsn', 'name'], 'students']);

        $pklPayload = [
            'npsn' => $school1->npsn,
            'nisn' => '0081234561',
            'company_name' => 'PT Nusantara Digital',
            'duration_months' => 6,
            'final_score' => 94,
            'predicate' => 'Sangat Baik',
        ];
        $pklJson = json_encode($pklPayload);
        $webhookSecret = (string) config('vokalearn.vokatrack.webhook_secret', '');
        $headers = ['Authorization' => "Bearer {$token}"];
        if ($webhookSecret !== '') {
            $headers['X-VokaTrack-Signature'] = hash_hmac('sha256', (string) $pklJson, $webhookSecret);
        }

        $this->withHeaders($headers)
            ->postJson('/api/vokatrack/pkl-result', $pklPayload)
            ->assertOk()
            ->assertJson(['status' => 'updated']);
    }

    public function test_all_nine_role_dashboards_and_pdf_exports_render_successfully(): void
    {
        $roleRoutes = [
            'superadmin@vokalearn.id' => 'super-admin.dashboard',
            'admin@smkn2garut.vokalearn.id' => 'admin.dashboard',
            'kepsek@smkn2garut.vokalearn.id' => 'principal.dashboard',
            'kajur@smkn2garut.vokalearn.id' => 'kajur.dashboard',
            'walikelas@smkn2garut.vokalearn.id' => 'homeroom.dashboard',
            'piket@smkn2garut.vokalearn.id' => 'piket.dashboard',
            'herdi@smkn2garut.vokalearn.id' => 'teacher.dashboard',
            'siswa@smkn2garut.vokalearn.id' => 'student.home',
            'ortu@smkn2garut.vokalearn.id' => 'parent.dashboard',
        ];

        foreach ($roleRoutes as $email => $routeName) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }

        // Verify DomPDF executive & certificate routes render cleanly
        $kepsek = User::where('email', 'kepsek@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($kepsek)
            ->get(route('principal.export-pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_smkn2_garut_pemetaan_topografi_materials_and_10_cbt_questions_seeded(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $this->assertEquals('SMK Negeri 2 Garut', $school->name);
        app(TenantContext::class)->setSchool($school);

        $major = Major::where('code', 'GP')->firstOrFail();
        $this->assertEquals('Geologi Pertambangan', $major->name);

        $herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $this->assertEquals('Herdi Pebryana Putra, S.T.', $herdi->name);

        $subject = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $this->assertEquals('Pemetaan Topografi', $subject->name);

        $courseClass = CourseClass::where('subject_id', $subject->id)->firstOrFail();
        $this->assertEquals($herdi->teacher->id, $courseClass->teacher_id);
        $this->assertEquals(4, $courseClass->modules()->count());
        $this->assertEquals(9, LearningMaterial::whereIn('module_id', $courseClass->modules()->pluck('id'))->count());

        $exam = Exam::where('course_class_id', $courseClass->id)->firstOrFail();
        $this->assertEquals('TOPO01', $exam->token);
        $this->assertEquals(10, $exam->examQuestions()->count());
        $this->assertEquals(10, QuestionBank::where('subject_id', $subject->id)->where('review_status', 'approved')->count());
        $this->assertEquals(100.0, (float) QuestionBank::where('subject_id', $subject->id)->sum('points'));
    }
}
