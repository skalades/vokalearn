<?php

namespace Tests\Feature;

use App\Exports\ExamResultsExport;
use App\Livewire\Student\ExamRunner;
use App\Livewire\Teacher\ExamMonitor;
use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ExamProctorMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_access_exam_monitor_and_other_teacher_is_forbidden(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $owner = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $otherTeacher = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();

        $exam = Exam::where('school_id', $school->id)->firstOrFail();

        $this->actingAs($owner)
            ->get(route('teacher.exams.monitor', $exam))
            ->assertOk()
            ->assertSee('Monitoring Pengawas CBT')
            ->assertSee($exam->title);

        $this->actingAs($otherTeacher)
            ->get(route('teacher.exams.monitor', $exam))
            ->assertForbidden();

        $this->actingAs($siswa)
            ->get(route('teacher.exams.monitor', $exam))
            ->assertForbidden();
    }

    public function test_proctor_can_filter_force_submit_and_reset_attempt_with_audit_and_remedial_sync(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswaUser = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $student = $siswaUser->student;

        $courseClass = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $question = QuestionBank::where('subject_id', $courseClass->subject_id)
            ->where('question_type', 'pg')
            ->where('review_status', 'approved')
            ->firstOrFail();

        $exam = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $courseClass->id,
            'title' => 'ASAS Monitoring Test',
            'exam_type' => 'asas',
            'token' => 'MON123',
            'duration_minutes' => 60,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_bank_id' => $question->id,
            'order_index' => 1,
        ]);

        // Siswa mulai ujian dengan jawaban salah & tercatat tab switch 2x
        $wrongChoice = collect(['A', 'B', 'C', 'D', 'E'])
            ->first(fn ($opt) => $opt !== strtoupper((string) ($question->correct_answer['value'] ?? 'A')));

        $attempt = ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'question_order' => [$question->id],
            'started_at' => now()->subMinutes(5),
            'answers' => [$question->id => $wrongChoice],
            'tab_switch_count' => 2,
            'status' => 'in_progress',
        ]);

        // Monitor menampilkan status Sedang Mengerjakan dan tab switch 2x
        $monitor = Livewire::actingAs($guru)
            ->test(ExamMonitor::class, ['exam' => $exam])
            ->assertSee($siswaUser->name)
            ->assertSee('Sedang Mengerjakan')
            ->assertSee('2x')
            ->call('setStatusFilter', 'flagged')
            ->assertSee($siswaUser->name);

        // Force Submit attempt
        $monitor->call('setStatusFilter', 'all')
            ->call('forceSubmit', $attempt->id)
            ->assertSee('Selesai');

        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertSame(0.0, $attempt->score);
        $this->assertNotNull($attempt->submitted_at);

        // AuditLog force submit tercatat dan RemedialRecord terbentuk karena skor < KKTP
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exam_attempt_force_submitted',
            'auditable_id' => $attempt->id,
            'actor_id' => $guru->id,
        ]);
        $this->assertDatabaseHas('remedial_records', [
            'course_class_id' => $courseClass->id,
            'student_id' => $student->id,
            'source_type' => 'exam',
            'source_id' => $exam->id,
            'status' => 'perlu_remedial',
        ]);

        // Jika siswa masih membuka tab ExamRunner setelah di-force-submit, saveAnswer redirect aman
        Livewire::actingAs($siswaUser)
            ->test(ExamRunner::class, ['attempt' => $attempt])
            ->call('saveAnswer', $question->id, $question->correct_answer['value'] ?? 'A')
            ->assertRedirect(route('student.exams.index'));

        // Reset Attempt -> menghapus attempt, membersihkan remedial, mencatat AuditLog, siswa bisa ujian ulang
        $this->actingAs($guru);
        $monitor->call('resetAttempt', $attempt->id)
            ->assertSee('Belum Mulai');

        $this->assertDatabaseMissing('exam_attempts', ['id' => $attempt->id]);
        $this->assertDatabaseMissing('remedial_records', [
            'course_class_id' => $courseClass->id,
            'student_id' => $student->id,
            'source_type' => 'exam',
            'source_id' => $exam->id,
        ]);
        $this->assertTrue(
            AuditLog::where('action', 'exam_attempt_reset')
                ->where('auditable_id', $attempt->id)
                ->exists()
        );

        // Siswa dapat memulai ulang ujian meski max_attempts = 1
        $this->actingAs($siswaUser)
            ->post(route('student.exams.start', $exam), ['token' => 'MON123'])
            ->assertRedirect();

        $this->assertDatabaseHas('exam_attempts', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_proctor_can_force_submit_all_and_export_xlsx_and_csv(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $courseClass = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $question = QuestionBank::where('subject_id', $courseClass->subject_id)
            ->where('question_type', 'pg')
            ->where('review_status', 'approved')
            ->firstOrFail();

        $exam = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $courseClass->id,
            'title' => 'ASTS Ekspor Nilai',
            'exam_type' => 'asts',
            'token' => 'EXP999',
            'duration_minutes' => 45,
            'start_at' => now()->subMinutes(15),
            'end_at' => now()->addHour(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_bank_id' => $question->id,
            'order_index' => 1,
        ]);

        $student = Student::where('current_class_id', $courseClass->class_id)->firstOrFail();
        ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'question_order' => [$question->id],
            'started_at' => now()->subMinutes(10),
            'answers' => [$question->id => $question->correct_answer['value'] ?? 'A'],
            'tab_switch_count' => 0,
            'status' => 'in_progress',
        ]);

        Livewire::actingAs($guru)
            ->test(ExamMonitor::class, ['exam' => $exam])
            ->call('forceSubmitAll')
            ->assertSee('1 sesi pengerjaan yang aktif berhasil di-force submit');

        $this->assertSame(0, ExamAttempt::where('exam_id', $exam->id)->where('status', 'in_progress')->count());

        Excel::fake();

        $this->actingAs($guru)
            ->get(route('teacher.exams.export', ['exam' => $exam, 'format' => 'xlsx']))
            ->assertOk();

        Excel::assertDownloaded('Hasil-CBT-asts-ekspor-nilai-x-gp-1.xlsx', function (ExamResultsExport $export) {
            return $export->collection()->isNotEmpty();
        });

        $this->actingAs($guru)
            ->get(route('teacher.exams.export', ['exam' => $exam, 'format' => 'csv']))
            ->assertOk();

        Excel::assertDownloaded('Hasil-CBT-asts-ekspor-nilai-x-gp-1.csv');
    }
}
