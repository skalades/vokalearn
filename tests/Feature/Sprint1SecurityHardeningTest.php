<?php

namespace Tests\Feature;

use App\Livewire\Student\ExamRunner;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Models\CourseClass;
use App\Models\DisciplineRecord;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\P5Project;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\ReportCardService;
use App\Services\SchoolStorageService;
use App\Services\TenantContext;
use App\Services\VokaTrackIntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Sprint1SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_private_storage_enforces_auth_tenant_and_object_level_access(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa1 = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa4th = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $assignment = Assignment::whereHas('module', fn ($q) => $q->where('course_class_id', $cc->id))->firstOrFail();

        // Student 1 uploads a PDF submission -> stored on PRIVATE local disk, not public
        $this->actingAs($siswa1)
            ->post(route('student.assignments.submit', $assignment), [
                'file' => UploadedFile::fake()->create('laporan.pdf', 120, 'application/pdf'),
                'notes' => 'Tugas privat',
            ])
            ->assertSessionHas('success');

        $submission = $assignment->submissions()->where('student_id', $siswa1->student->id)->firstOrFail();
        Storage::disk('local')->assertExists($submission->file_path);
        Storage::disk('public')->assertMissing($submission->file_path);

        $fileUrl = SchoolStorageService::secureUrl($submission->file_path);

        // Guest redirected to login
        auth()->logout();
        $this->get($fileUrl)->assertRedirect(route('login'));

        // Another student cannot access student 1's submission
        $this->actingAs($siswa4th)->get($fileUrl)->assertForbidden();

        // Path traversal rejected
        $this->actingAs($siswa1)->get('/files/schools/../.env')->assertForbidden();

        // Owner student and course teacher can download with nosniff + attachment
        $res = $this->actingAs($siswa1)->get($fileUrl)->assertOk();
        $this->assertEquals('nosniff', $res->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('attachment', (string) $res->headers->get('Content-Disposition'));

        $this->actingAs($guru)->get($fileUrl)->assertOk();
    }

    public function test_unrestricted_file_uploads_reject_html_and_svg_xss_payloads(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $module = $cc->modules()->firstOrFail();
        $assignment = $module->assignments()->firstOrFail();

        // Student submission rejects .html and .svg
        $this->actingAs($siswa)
            ->post(route('student.assignments.submit', $assignment), [
                'file' => UploadedFile::fake()->createWithContent('xss.html', '<script>alert(1)</script>'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($siswa)
            ->post(route('student.assignments.submit', $assignment), [
                'file' => UploadedFile::fake()->createWithContent('xss.svg', '<svg onload="alert(1)"/>'),
            ])
            ->assertSessionHasErrors('file');

        // Student leave attachment rejects .html
        $this->actingAs($siswa)
            ->post(route('student.attendance.leave'), [
                'attendance_date' => now()->toDateString(),
                'gate_status' => 'sakit',
                'request_reason' => 'Demam',
                'attachment' => UploadedFile::fake()->createWithContent('bad.html', '<script>alert(1)</script>'),
            ])
            ->assertSessionHasErrors('attachment');

        // Teacher material & library reject .html
        $this->actingAs($guru)
            ->post(route('teacher.modules.materials.store', $module), [
                'title' => 'Materi Berbahaya',
                'content_type' => 'pdf',
                'file' => UploadedFile::fake()->createWithContent('evil.html', '<html></html>'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($guru)
            ->post(route('teacher.library.store'), [
                'title' => 'Library Berbahaya',
                'category' => 'modul_ajar',
                'file' => UploadedFile::fake()->createWithContent('evil.svg', '<svg></svg>'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_cross_class_session_attendance_idor_is_blocked(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $ccTopo = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $session = ClassSession::where('course_class_id', $ccTopo->id)->firstOrFail();

        // Student belongs to XIII GP 1, NOT X GP 1
        $foreignStudent = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail()->student;

        $this->actingAs($guru)
            ->post(route('teacher.sessions.verify', $session), [
                'statuses' => [
                    $foreignStudent->id => 'bolos_mapel',
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('class_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $foreignStudent->id,
        ]);
        $this->assertDatabaseMissing('discipline_records', [
            'student_id' => $foreignStudent->id,
            'category' => 'bolos_mapel',
        ]);
    }

    public function test_homeroom_publish_all_does_not_release_other_classes_draft_report_cards(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $year->update(['report_release_at' => null]);

        $classX = SchoolClass::where('name', 'X GP 1')->firstOrFail();
        $classXIII = SchoolClass::where('name', 'XIII GP 1')->firstOrFail();
        $service = app(ReportCardService::class);
        $service->pullGradesAndGenerateForClass($classX, $year);
        $service->pullGradesAndGenerateForClass($classXIII, $year);

        $siswa4th = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail();
        $draftRcXIII = ReportCard::where('student_id', $siswa4th->student->id)
            ->where('academic_year_id', $year->id)
            ->firstOrFail();
        $draftRcXIII->update(['published_at' => null]);

        // Wali Kelas of X GP 1 publishes their own class
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($wali)
            ->post(route('homeroom.rapor.publish-all'), ['class_id' => $classX->id])
            ->assertSessionHas('success');

        // School-wide report_release_at must remain null & XIII GP 1 draft stays unreleased
        $this->assertNull($year->fresh()->report_release_at);
        $this->assertFalse($draftRcXIII->fresh()->isReleased());

        $this->actingAs($siswa4th)
            ->get(route('student.rapor.pdf', $draftRcXIII))
            ->assertForbidden();
    }

    public function test_p5_pdf_download_enforces_homeroom_or_coordinator_authorization(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa4th = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail()->student;
        $waliX = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        // Wali Kelas X GP 1 is neither homeroom of XIII GP 1 nor coordinator of grade 13 P5 -> 403
        $this->actingAs($waliX)
            ->get(route('homeroom.p5.pdf', $siswa4th))
            ->assertForbidden();

        // Unrelated guru mapel without grade 13 P5 project -> 403
        $this->actingAs($guru)
            ->get(route('homeroom.p5.pdf', $siswa4th))
            ->assertForbidden();

        // Once guru becomes coordinator of grade 13 P5 project -> 200
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        P5Project::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'grade_level' => 13,
            'theme' => 'Kebekerjaan',
            'title' => 'Projek Akhir XIII',
            'dimensions' => ['Mandiri'],
            'coordinator_id' => $guru->teacher->id,
        ]);

        $this->actingAs($guru)
            ->get(route('homeroom.p5.pdf', $siswa4th))
            ->assertOk();
    }

    public function test_kajur_cannot_review_general_subject_question(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $kajur = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $mathSubject = Subject::where('code', 'UMM-MTK-10')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        $generalQuestion = QuestionBank::create([
            'school_id' => $school->id,
            'subject_id' => $mathSubject->id,
            'teacher_id' => $guru->teacher->id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal Umum Matematika',
            'options' => ['A' => '1', 'B' => '2'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'draft',
        ]);

        $this->actingAs($kajur)
            ->post(route('kajur.questions.review', $generalQuestion), ['review_status' => 'approved'])
            ->assertForbidden();
    }

    public function test_login_rate_limiting_sso_single_use_and_webhook_hmac(): void
    {
        // 1. Login rate limiter blocks after 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'email' => 'siswa@smkn2garut.vokalearn.id',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => 'siswa@smkn2garut.vokalearn.id',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        // 2. SSO token is single-use (replay blocked) and works over POST
        config(['vokalearn.vokatrack.sso_secret' => 'test-sso-secret-key']);
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $ssoToken = app(VokaTrackIntegrationService::class)->generateSsoToken($admin);

        $this->post(route('sso.vokatrack'), ['token' => $ssoToken])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertEquals($admin->id, auth()->id());

        $this->post('/logout');
        $this->post(route('sso.vokatrack'), ['token' => $ssoToken])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. Inbound VokaTrack webhook requires valid HMAC when webhook_secret is configured
        config(['vokalearn.vokatrack.webhook_secret' => 'test-webhook-secret']);
        $apiToken = config('vokalearn.vokatrack.api_token');
        $payload = [
            'npsn' => '20209203',
            'nisn' => '0081234561',
            'is_on_pkl' => true,
            'company_name' => 'PT Geo Nusantara',
        ];

        $this->withHeader('Authorization', "Bearer {$apiToken}")
            ->postJson('/api/vokatrack/pkl-status', $payload)
            ->assertUnauthorized();

        $sig = hash_hmac('sha256', (string) json_encode($payload), 'test-webhook-secret');
        $this->withHeaders([
            'Authorization' => "Bearer {$apiToken}",
            'X-VokaTrack-Signature' => $sig,
        ])->postJson('/api/vokatrack/pkl-status', $payload)
            ->assertOk()
            ->assertJson(['status' => 'synced', 'is_on_pkl' => true]);
    }

    public function test_leave_request_cannot_overwrite_checked_in_and_piket_get_is_readonly(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();

        // Ancient past date rejected
        $this->actingAs($siswa)
            ->post(route('student.attendance.leave'), [
                'attendance_date' => now()->subDays(30)->toDateString(),
                'gate_status' => 'sakit',
                'request_reason' => 'Tanggal lama',
            ])
            ->assertSessionHasErrors('attendance_date');

        // Checked-in attendance cannot be overwritten by leave request
        SchoolAttendance::updateOrCreate(
            ['school_id' => $school->id, 'student_id' => $siswa->student->id, 'attendance_date' => now()->toDateString()],
            ['checkin_at' => now(), 'gate_status' => 'hadir', 'final_status' => 'hadir_penuh']
        );

        $this->actingAs($siswa)
            ->post(route('student.attendance.leave'), [
                'attendance_date' => now()->toDateString(),
                'gate_status' => 'izin',
                'request_reason' => 'Coba timpa',
            ])
            ->assertSessionHas('error');

        $this->assertEquals(
            'hadir_penuh',
            SchoolAttendance::where('student_id', $siswa->student->id)
                ->whereDate('attendance_date', now()->toDateString())
                ->firstOrFail()
                ->final_status
        );

        // Piket GET summon PDF does NOT mutate DB, POST summon issue DOES
        $piket = User::where('email', 'piket@smkn2garut.vokalearn.id')->firstOrFail();
        $dr = DisciplineRecord::create([
            'school_id' => $school->id,
            'student_id' => $siswa->student->id,
            'recorded_by' => $piket->id,
            'record_date' => now()->toDateString(),
            'category' => 'terlambat',
            'points' => 10,
            'notes' => 'Terlambat 20 menit',
        ]);

        $this->actingAs($piket)
            ->get(route('piket.summon.pdf', $siswa->student))
            ->assertOk();
        $this->assertNull($dr->fresh()->parent_summon_issued_at);

        $this->actingAs($piket)
            ->post(route('piket.summon.issue', $siswa->student))
            ->assertOk();
        $this->assertNotNull($dr->fresh()->parent_summon_issued_at);
        $this->assertTrue(
            AuditLog::where('action', 'discipline.summon_issued')
                ->where('auditable_id', $siswa->student->id)
                ->exists()
        );
    }

    public function test_exam_runner_sanitizes_answers_against_question_order(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $question = QuestionBank::where('subject_id', $cc->subject_id)->firstOrFail();

        $exam = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Ujian Sanitasi',
            'exam_type' => 'kuis',
            'token' => 'SAN123',
            'duration_minutes' => 30,
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        ExamQuestion::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'question_bank_id' => $question->id,
            'order_index' => 1,
        ]);

        $attempt = ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'student_id' => $siswa->student->id,
            'attempt_number' => 1,
            'started_at' => now(),
            'question_order' => [$question->id],
            'answers' => [],
            'status' => 'in_progress',
        ]);

        $this->actingAs($siswa);
        Livewire::test(ExamRunner::class, ['attempt' => $attempt])
            ->set('answers', [
                $question->id => 'A',
                999999 => 'INJECTED',
            ])
            ->call('submitExam')
            ->assertRedirect(route('student.exams.index'));

        $savedAnswers = $attempt->fresh()->answers;
        $this->assertArrayHasKey($question->id, $savedAnswers);
        $this->assertArrayNotHasKey(999999, $savedAnswers);
    }
}
