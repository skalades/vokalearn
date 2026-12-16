<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\LearningModule;
use App\Models\LearningObjective;
use App\Models\P5Assessment;
use App\Models\P5Project;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\AcademicPromotionService;
use App\Services\AttendanceReconciliationService;
use App\Services\ExamGradingService;
use App\Services\GradeCalculationService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Sprint2FunctionalGapsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_exam_crud_module_prerequisite_remedial_scoping_and_auto_close(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $question = QuestionBank::where('subject_id', $cc->subject_id)->where('review_status', 'approved')->firstOrFail();

        $mod1 = $cc->modules()->orderBy('order_index')->firstOrFail();
        $mod2 = LearningModule::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Bab 2 Prasyarat',
            'order_index' => $mod1->order_index + 1,
            'is_sequential' => true,
            'is_published' => true,
        ]);

        // Create exam linked to mod2, edit it, and delete another exam
        $this->actingAs($guru)
            ->post(route('teacher.courses.exams.store', $cc), [
                'title' => 'Kuis Bab 2',
                'module_id' => $mod2->id,
                'exam_type' => 'kuis',
                'duration_minutes' => 30,
                'max_attempts' => 1,
                'token' => 'MOD222',
                'question_ids' => [$question->id],
            ])
            ->assertSessionHas('success');

        $examMod2 = Exam::where('title', 'Kuis Bab 2')->firstOrFail();
        $this->assertEquals($mod2->id, $examMod2->module_id);

        $this->actingAs($guru)
            ->put(route('teacher.exams.update', $examMod2), [
                'title' => 'Kuis Bab 2 Revisi',
                'module_id' => $mod2->id,
                'exam_type' => 'kuis',
                'duration_minutes' => 40,
                'max_attempts' => 2,
                'is_makeup' => '1',
            ])
            ->assertSessionHas('success');

        $this->assertEquals('Kuis Bab 2 Revisi', $examMod2->fresh()->title);
        $this->assertTrue($examMod2->fresh()->is_makeup);

        // Student cannot start examMod2 while mod1 materials aren't completed
        $this->actingAs($siswa)
            ->post(route('student.exams.start', $examMod2), ['token' => 'MOD222'])
            ->assertSessionHas('error');

        // Delete exam works
        $this->actingAs($guru)
            ->delete(route('teacher.exams.destroy', $examMod2))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('exams', ['id' => $examMod2->id]);

        // Remedial exam scoping: blocked when student has no active RemedialRecord
        $remedialExam = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Remedial Topografi',
            'exam_type' => 'remedial',
            'token' => 'REM123',
            'duration_minutes' => 30,
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        ExamQuestion::create([
            'school_id' => $school->id,
            'exam_id' => $remedialExam->id,
            'question_bank_id' => $question->id,
            'order_index' => 1,
        ]);

        RemedialRecord::where('student_id', $siswa->student->id)->delete();
        $this->actingAs($siswa)
            ->post(route('student.exams.start', $remedialExam), ['token' => 'REM123'])
            ->assertSessionHas('error');

        // Unlinked active RemedialRecord grants access AND auto-closes to tuntas on passing score
        $remRecord = RemedialRecord::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'student_id' => $siswa->student->id,
            'source_type' => 'exam',
            'source_id' => $remedialExam->id,
            'initial_score' => 50,
            'kktp' => 75,
            'status' => 'perlu_remedial',
        ]);

        app(ExamGradingService::class)->evaluateRemedial($remedialExam, $siswa->student->id, 88.0);
        $this->assertEquals('tuntas', $remRecord->fresh()->status);
        $this->assertEquals($remedialExam->id, $remRecord->fresh()->remedial_exam_id);
    }

    public function test_assignment_allow_late_false_is_persisted_and_enforced(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $mod = $cc->modules()->firstOrFail();

        $this->actingAs($guru)
            ->post(route('teacher.modules.assignments.store', $mod), [
                'title' => 'Tugas Ketat Deadline',
                'type' => 'teori',
                'due_at' => now()->subHour()->format('Y-m-d H:i:s'),
                'allow_late' => '0',
                'late_penalty_percent' => 0,
            ])
            ->assertSessionHas('success');

        $assign = Assignment::where('title', 'Tugas Ketat Deadline')->firstOrFail();
        $this->assertFalse($assign->allow_late);

        $this->actingAs($siswa)
            ->post(route('student.assignments.submit', $assign), ['submission_text' => 'Telat'])
            ->assertSessionHas('error');
    }

    public function test_vokatrack_pkl_result_persists_before_report_card_and_outbound_sso(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $student = Student::where('nisn', '0081234561')->firstOrFail();
        ReportCard::where('student_id', $student->id)->delete();

        config([
            'vokalearn.vokatrack.webhook_secret' => 'sprint2-webhook-secret',
            'vokalearn.vokatrack.sso_secret' => 'sprint2-sso-secret',
            'vokalearn.vokatrack.api_url' => 'https://vokatrack.example.test',
        ]);

        $payload = [
            'npsn' => $school->npsn,
            'nisn' => $student->nisn,
            'company_name' => 'PT Tambang Mandiri',
            'location' => 'Bandung',
            'duration_months' => 6,
            'final_score' => 92,
            'predicate' => 'Sangat Baik',
            'description' => 'Menguasai survei topografi lapangan.',
            'certificate_url' => 'https://vokatrack.example.test/cert/ABC',
        ];
        $sig = hash_hmac('sha256', (string) json_encode($payload), 'sprint2-webhook-secret');

        $this->withHeaders([
            'Authorization' => 'Bearer '.config('vokalearn.vokatrack.api_token'),
            'X-VokaTrack-Signature' => $sig,
        ])->postJson('/api/vokatrack/pkl-result', $payload)
            ->assertOk()
            ->assertJson(['stored_on_student' => true]);

        $this->assertEquals('PT Tambang Mandiri', $student->fresh()->pkl_result_summary['company']);

        // Generating report card later automatically pulls stored PKL summary
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $class = SchoolClass::findOrFail($student->current_class_id);
        app(ReportCardService::class)->pullGradesAndGenerateForClass($class, $year);

        $rc = ReportCard::where('student_id', $student->id)->where('academic_year_id', $year->id)->firstOrFail();
        $this->assertEquals('PT Tambang Mandiri', $rc->pkl_summary['company']);
        $this->assertEquals(92, $rc->pkl_summary['score']);

        // Outbound SSO launch redirects to VokaTrack with token
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $resp = $this->actingAs($admin)->get(route('sso.vokatrack.launch'));
        $resp->assertRedirect();
        $this->assertStringStartsWith('https://vokatrack.example.test/sso/vokalearn?token=', (string) $resp->headers->get('Location'));
    }

    public function test_admin_users_crud_sibling_parent_link_quota_and_academic_year_edit(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $kepsek = User::where('email', 'kepsek@smkn2garut.vokalearn.id')->firstOrFail();
        $class = SchoolClass::where('name', 'X GP 1')->firstOrFail();

        // Kepala Sekolah is visible in Admin Users index
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($kepsek->email);

        // Staff edit & password reset
        $this->actingAs($admin)
            ->put(route('admin.users.staff.update', $kepsek), [
                'name' => 'Kepala Sekolah Updated',
                'role' => 'kepala-sekolah',
                'phone_wa' => '628111222333',
            ])
            ->assertSessionHas('success');
        $this->assertEquals('Kepala Sekolah Updated', $kepsek->fresh()->name);

        $this->actingAs($admin)
            ->post(route('admin.users.reset-password', $kepsek), ['new_password' => 'NewSecurePass123'])
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewSecurePass123', $kepsek->fresh()->password));
        $this->assertTrue(AuditLog::where('action', 'user.password_reset')->where('auditable_id', $kepsek->id)->exists());

        // Linking existing parent email to a second sibling student succeeds
        $existingParent = User::where('email', 'ortu@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.users.students.store'), [
                'name' => 'Adik Kandung Siswa',
                'email' => 'adik@smkn2garut.vokalearn.id',
                'password' => 'password123',
                'nis' => '25269901',
                'nisn' => '0099112233',
                'class_id' => $class->id,
                'entry_year' => 2026,
                'parent_email' => $existingParent->email,
                'parent_phone_wa' => '6281234567890',
            ])
            ->assertSessionHas('success');

        $sibling = Student::where('nisn', '0099112233')->firstOrFail();
        $this->assertEquals($existingParent->id, $sibling->parent_user_id);

        // Quota enforced when reactivating a graduated student
        $sibling->update(['status' => 'lulus', 'current_class_id' => null]);
        $activeCount = Student::where('status', 'aktif')->count();
        $school->update(['max_students' => $activeCount]);

        $this->actingAs($admin)
            ->put(route('admin.users.students.update', $sibling), [
                'name' => 'Adik Kandung Siswa',
                'class_id' => $class->id,
                'status' => 'aktif',
            ])
            ->assertSessionHas('error');
        $this->assertEquals('lulus', $sibling->fresh()->status);

        // Academic Year update (including report_release_at)
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.academic.years.update', $year), [
                'name' => $year->name,
                'semester' => $year->semester,
                'report_release_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHas('success');
        $this->assertNotNull($year->fresh()->report_release_at);
    }

    public function test_graduation_clears_class_and_enforces_alumni_readonly_mode(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $classXIII = SchoolClass::where('name', 'XIII GP 1')->firstOrFail();
        $siswa4th = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail();
        $nextYear = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2027/2028',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        app(AcademicPromotionService::class)->processClassPromotion($nextYear, $classXIII, null, [
            $siswa4th->student->id => 'lulus',
        ]);

        $freshStudent = $siswa4th->student->fresh();
        $this->assertEquals('lulus', $freshStudent->status);
        $this->assertNull($freshStudent->current_class_id);

        $this->actingAs($siswa4th)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Mode Alumni');

        $this->actingAs($siswa4th)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertSee('Mode Alumni (Read-Only)');
    }

    public function test_p5_non_homeroom_access_student_parent_p5_pdf_and_portfolio_toggle(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $ortu = User::where('email', 'ortu@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa4th = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail();

        // Non-homeroom roles access /wali-kelas/p5 cleanly without rapor-only buttons
        $this->actingAs($admin)
            ->get(route('homeroom.p5.index'))
            ->assertOk()
            ->assertDontSee('Tarik Nilai &amp; Bentuk Leger');

        $this->actingAs($guru)
            ->get(route('homeroom.p5.index'))
            ->assertOk()
            ->assertSee('Pengelolaan Projek & Rapor P5');

        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $proj = P5Project::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'grade_level' => 10,
            'theme' => 'Kebekerjaan',
            'title' => 'Projek SMK Hebat',
            'dimensions' => ['Mandiri'],
            'coordinator_id' => $guru->teacher->id,
        ]);
        P5Assessment::create([
            'school_id' => $school->id,
            'p5_project_id' => $proj->id,
            'student_id' => $siswa->student->id,
            'dimension_scores' => ['Mandiri' => 'SAB'],
            'predicate' => 'SAB',
        ]);

        // Student & Parent can download P5 PDF; Parent cannot download another child's P5 PDF
        $this->actingAs($siswa)->get(route('student.p5.pdf'))->assertOk();
        $this->actingAs($ortu)->get(route('parent.p5.pdf', $siswa->student))->assertOk();
        $this->actingAs($ortu)->get(route('parent.p5.pdf', $siswa4th->student))->assertForbidden();

        // Student self-curates graded practice submission to portfolio
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $mod = $cc->modules()->firstOrFail();
        $practiceAssign = Assignment::create([
            'school_id' => $school->id,
            'module_id' => $mod->id,
            'title' => 'Praktik Pengukuran Poligon',
            'type' => 'praktik',
        ]);
        $sub = AssignmentSubmission::create([
            'school_id' => $school->id,
            'assignment_id' => $practiceAssign->id,
            'student_id' => $siswa->student->id,
            'final_score' => 91,
            'is_portfolio' => false,
            'submitted_at' => now(),
            'graded_at' => now(),
        ]);

        $this->actingAs($siswa)
            ->post(route('student.portfolio.toggle', $sub))
            ->assertSessionHas('success');
        $this->assertTrue($sub->fresh()->is_portfolio);

        $this->get(route('public.portfolio', $siswa->student->nisn))
            ->assertOk()
            ->assertSee('QR Portofolio')
            ->assertSee('Praktik Pengukuran Poligon');
    }

    public function test_piket_late_arrival_kajur_notes_cp_tp_and_per_tp_competency_description(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $piket = User::where('email', 'piket@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();

        // Piket records late gate arrival
        $this->actingAs($piket)
            ->post(route('piket.late-arrival.store'), [
                'student_id' => $siswa->student->id,
                'arrival_time' => '07:45',
                'points' => 5,
                'notes' => 'Ban bocor di perjalanan',
            ])
            ->assertSessionHas('success');

        $att = SchoolAttendance::where('student_id', $siswa->student->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->firstOrFail();
        $this->assertEquals('terlambat', $att->gate_status);
        $this->assertTrue(AuditLog::where('action', 'attendance.piket_late_recorded')->exists());

        // Kajur review notes + vocational CP/TP creation
        $kajur = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $topoSubject = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $mathSubject = Subject::where('code', 'UMM-MTK-10')->firstOrFail();
        $question = QuestionBank::where('subject_id', $topoSubject->id)->firstOrFail();

        $this->actingAs($kajur)
            ->post(route('kajur.questions.review', $question), [
                'review_status' => 'revision',
                'review_notes' => 'Perjelas skala kontur pada gambar.',
            ])
            ->assertSessionHas('success');
        $this->assertEquals('Perjelas skala kontur pada gambar.', $question->fresh()->review_notes);

        $this->actingAs($kajur)
            ->post(route('kajur.objectives.store'), [
                'subject_id' => $topoSubject->id,
                'grade_level' => 10,
                'code' => 'TP-GP-99',
                'title' => 'Pengukuran GPS Geodetik',
                'type' => 'TP',
            ])
            ->assertSessionHas('success');

        $this->actingAs($kajur)
            ->post(route('kajur.objectives.store'), [
                'subject_id' => $mathSubject->id,
                'grade_level' => 10,
                'code' => 'TP-MTK-99',
                'title' => 'Tidak Berhak',
                'type' => 'TP',
            ])
            ->assertForbidden();

        // GradeCalculationService generates description based on actual highest & lowest TP scores
        $cc = CourseClass::where('subject_id', $topoSubject->id)->firstOrFail();
        $tpLow = LearningObjective::create([
            'school_id' => $school->id,
            'subject_id' => $topoSubject->id,
            'grade_level' => 10,
            'code' => 'TP-LOW',
            'title' => 'Kompetensi Terendah Siswa',
            'type' => 'TP',
        ]);
        $tpHigh = LearningObjective::create([
            'school_id' => $school->id,
            'subject_id' => $topoSubject->id,
            'grade_level' => 10,
            'code' => 'TP-HIGH',
            'title' => 'Kompetensi Tertinggi Siswa',
            'type' => 'TP',
        ]);
        $mod = $cc->modules()->firstOrFail();
        $aLow = Assignment::create(['school_id' => $school->id, 'module_id' => $mod->id, 'learning_objective_id' => $tpLow->id, 'title' => 'Tugas Rendah', 'type' => 'teori']);
        $aHigh = Assignment::create(['school_id' => $school->id, 'module_id' => $mod->id, 'learning_objective_id' => $tpHigh->id, 'title' => 'Tugas Tinggi', 'type' => 'praktik']);
        AssignmentSubmission::create(['school_id' => $school->id, 'assignment_id' => $aLow->id, 'student_id' => $siswa->student->id, 'final_score' => 55, 'submitted_at' => now()]);
        AssignmentSubmission::create(['school_id' => $school->id, 'assignment_id' => $aHigh->id, 'student_id' => $siswa->student->id, 'final_score' => 98, 'submitted_at' => now()]);

        SubjectFinalGrade::where('course_class_id', $cc->id)->update(['status' => 'draft']);
        app(GradeCalculationService::class)->recalculateForCourseClass($cc);

        $grade = SubjectFinalGrade::where('course_class_id', $cc->id)->where('student_id', $siswa->student->id)->firstOrFail();
        $this->assertStringContainsString('Kompetensi Tertinggi Siswa', $grade->competency_description);
        $this->assertStringContainsString('Kompetensi Terendah Siswa', $grade->competency_description);
    }

    public function test_multi_timezone_labels_attendance_window_and_homeroom_bolos_wa(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $school->update(['timezone' => 'Asia/Makassar']);
        $this->assertEquals('WITA', $school->timezoneAbbreviation());

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('WITA');

        // Strict attendance window check
        app(TenantContext::class)->setSchool($school);
        SchoolSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'enforce_attendance_window'], ['value' => '1']);
        SchoolSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'checkin_start'], ['value' => '23:59']);
        SchoolSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'geofence_enabled'], ['value' => '0']);

        Carbon::setTestNow(Carbon::create(2026, 12, 16, 6, 0, 0, 'Asia/Makassar'));
        try {
            $this->expectException(ValidationException::class);
            app(AttendanceReconciliationService::class)->checkInGate($siswa->student);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_bolos_mismatch_queues_wa_to_both_parent_and_homeroom_teacher(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $wali->update(['phone_wa' => '628999888777']);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $session = ClassSession::where('course_class_id', $cc->id)->firstOrFail();

        SchoolAttendance::updateOrCreate(
            ['school_id' => $school->id, 'student_id' => $siswa->student->id, 'attendance_date' => $session->session_date->toDateString()],
            ['checkin_at' => now(), 'gate_status' => 'hadir', 'final_status' => 'hadir_penuh']
        );

        app(AttendanceReconciliationService::class)->verifySessionAttendance(
            $session,
            [$siswa->student->id => 'bolos_mapel'],
            $wali->id
        );

        $this->assertTrue(WhatsappLog::where('category', 'bolos_mapel_alert')->exists());
        $this->assertTrue(WhatsappLog::where('category', 'bolos_mapel_homeroom_alert')->where('recipient_phone', '628999888777')->exists());
    }
}
