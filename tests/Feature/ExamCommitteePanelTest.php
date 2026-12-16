<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamCommitteePanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_sekolah_can_view_committee_panel_and_non_admin_is_forbidden(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('school_id', $school->id)->where('role', 'admin-sekolah')->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.exams.committee'))
            ->assertOk()
            ->assertSee('Panel Panitia Ujian ASAS');

        $this->actingAs($guru)
            ->get(route('admin.exams.committee'))
            ->assertForbidden();

        $this->actingAs($siswa)
            ->get(route('admin.exams.committee'))
            ->assertForbidden();
    }

    public function test_committee_panel_tracks_readiness_participants_and_filters_accurately(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('school_id', $school->id)->where('role', 'admin-sekolah')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $student = Student::where('current_class_id', $cc->class_id)->where('status', 'aktif')->firstOrFail();

        $approvedQuestion = QuestionBank::where('subject_id', $cc->subject_id)
            ->where('review_status', 'approved')
            ->firstOrFail();

        $draftQuestion = QuestionBank::create([
            'school_id' => $school->id,
            'subject_id' => $cc->subject_id,
            'teacher_id' => $cc->teacher_id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal Draft ASAS',
            'options' => ['A' => 'Ya', 'B' => 'Tidak'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'draft',
        ]);

        $readyAsas = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'ASAS Topografi Siap',
            'exam_type' => 'asas',
            'token' => 'SIAP01',
            'duration_minutes' => 90,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        ExamQuestion::create([
            'exam_id' => $readyAsas->id,
            'question_bank_id' => $approvedQuestion->id,
            'order_index' => 1,
        ]);

        ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $readyAsas->id,
            'student_id' => $student->id,
            'started_at' => now()->subMinutes(10),
            'status' => 'in_progress',
            'tab_switch_count' => 2,
        ]);

        $unreadyAsts = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'ASTS Topografi Draft',
            'exam_type' => 'asts',
            'token' => 'DRFT02',
            'duration_minutes' => 60,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        ExamQuestion::create([
            'exam_id' => $unreadyAsts->id,
            'question_bank_id' => $draftQuestion->id,
            'order_index' => 1,
        ]);

        $quizOnly = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Kuis Harian Non-Panitia',
            'exam_type' => 'kuis',
            'token' => 'KUIS99',
            'duration_minutes' => 30,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        // Default filter shows ASTS & ASAS but excludes Kuis
        $this->actingAs($admin)
            ->get(route('admin.exams.committee'))
            ->assertOk()
            ->assertSee('ASAS Topografi Siap')
            ->assertSee('ASTS Topografi Draft')
            ->assertSee('1 soal (1 draft)')
            ->assertDontSee('Kuis Harian Non-Panitia');

        // Filter unready only
        $this->actingAs($admin)
            ->get(route('admin.exams.committee', ['status' => 'unready']))
            ->assertOk()
            ->assertSee('ASTS Topografi Draft')
            ->assertDontSee('ASAS Topografi Siap');

        // Search by token
        $this->actingAs($admin)
            ->get(route('admin.exams.committee', ['search' => 'SIAP01']))
            ->assertOk()
            ->assertSee('ASAS Topografi Siap')
            ->assertDontSee('ASTS Topografi Draft');

        // Explicitly filter all types includes kuis
        $this->actingAs($admin)
            ->get(route('admin.exams.committee', ['exam_type' => 'all']))
            ->assertOk()
            ->assertSee($quizOnly->title);
    }

    public function test_admin_can_toggle_update_token_bulk_manage_monitor_export_and_is_tenant_isolated(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $admin = User::where('school_id', $school->id)->where('role', 'admin-sekolah')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();

        $examA = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'ASAS Paket A',
            'exam_type' => 'asas',
            'token' => 'AAAA11',
            'duration_minutes' => 60,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        $examB = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'ASAS Paket B',
            'exam_type' => 'asas',
            'token' => 'BBBB22',
            'duration_minutes' => 60,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'max_attempts' => 1,
            'is_published' => false,
        ]);

        // Single toggle publish + audit
        $this->actingAs($admin)
            ->post(route('admin.exams.toggle', $examA))
            ->assertRedirect();
        $this->assertFalse($examA->fresh()->is_published);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id,
            'action' => 'committee_exam_publish_toggled',
            'auditable_id' => $examA->id,
        ]);

        // Single custom token update + regenerate
        $this->actingAs($admin)
            ->post(route('admin.exams.token.update', $examA), ['token' => 'asas99'])
            ->assertRedirect();
        $this->assertSame('ASAS99', $examA->fresh()->token);

        $this->actingAs($admin)
            ->post(route('admin.exams.token.update', $examA), ['regenerate' => 1])
            ->assertRedirect();
        $this->assertNotSame('ASAS99', $examA->fresh()->token);

        // Bulk publish & sync token
        $this->actingAs($admin)
            ->post(route('admin.exams.committee.bulk'), [
                'exam_ids' => [$examA->id, $examB->id],
                'action' => 'publish',
            ])
            ->assertRedirect();
        $this->assertTrue($examA->fresh()->is_published);
        $this->assertTrue($examB->fresh()->is_published);

        $this->actingAs($admin)
            ->post(route('admin.exams.committee.bulk'), [
                'exam_ids' => [$examA->id, $examB->id],
                'action' => 'sync_token',
                'shared_token' => 'smk26',
            ])
            ->assertRedirect();
        $this->assertSame('SMK26', $examA->fresh()->token);
        $this->assertSame('SMK26', $examB->fresh()->token);
        $this->assertSame(2, AuditLog::where('action', 'committee_exam_bulk_action')->count());

        // Admin monitor & export
        $this->actingAs($admin)
            ->get(route('admin.exams.monitor', $examA))
            ->assertOk()
            ->assertSee('Monitoring Pengawas CBT (Panitia)')
            ->assertSee($examA->title);

        $xlsx = $this->actingAs($admin)
            ->get(route('admin.exams.export', ['exam' => $examA, 'format' => 'xlsx']))
            ->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsx->headers->get('content-disposition'));

        // Cross-tenant isolation check
        $otherSchool = School::create([
            'npsn' => '99887766',
            'name' => 'SMK Lain',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
            'max_students' => 100,
            'storage_quota_mb' => 500,
        ]);
        $otherMajor = Major::create([
            'school_id' => $otherSchool->id,
            'code' => 'RPL',
            'name' => 'Rekayasa Perangkat Lunak',
            'program_duration_years' => 3,
        ]);
        $otherClass = SchoolClass::create([
            'school_id' => $otherSchool->id,
            'major_id' => $otherMajor->id,
            'grade_level' => 10,
            'name' => 'X RPL 1',
        ]);
        $otherSubject = Subject::create([
            'school_id' => $otherSchool->id,
            'major_id' => $otherMajor->id,
            'code' => 'RPL-10',
            'name' => 'Pemrograman',
            'grade_level' => 10,
            'category' => 'kejuruan',
            'default_weekly_jp' => 4,
            'kktp' => 75,
        ]);
        $otherCc = CourseClass::create([
            'school_id' => $otherSchool->id,
            'academic_year_id' => $cc->academic_year_id,
            'class_id' => $otherClass->id,
            'subject_id' => $otherSubject->id,
            'teacher_id' => $cc->teacher_id,
            'weekly_jp' => 4,
            'is_active' => true,
        ]);
        $foreignExam = Exam::withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'course_class_id' => $otherCc->id,
            'title' => 'ASAS Sekolah Lain',
            'exam_type' => 'asas',
            'token' => 'FORG99',
            'duration_minutes' => 60,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        // Note: BelongsToSchool global scope causes 404 on route model binding for foreign tenant
        $this->actingAs($admin)
            ->post(route('admin.exams.toggle', $foreignExam))
            ->assertNotFound();
    }
}
