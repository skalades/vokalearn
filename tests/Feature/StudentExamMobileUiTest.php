<?php

namespace Tests\Feature;

use App\Livewire\Student\ExamRunner;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentExamMobileUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_exam_attempt_renders_mobile_stepper_without_duplicate_mobile_chrome(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $exam = Exam::where('school_id', $school->id)->firstOrFail();

        $this->actingAs($siswa)
            ->post(route('student.exams.start', $exam), ['token' => $exam->token])
            ->assertRedirect();

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $siswa->student->id)
            ->latest('id')
            ->firstOrFail();

        $response = $this->actingAs($siswa)->get(route('student.exams.attempt', $attempt));

        $response->assertOk()
            ->assertSee('Navigasi Nomor Soal')
            ->assertSee('Kumpulkan Ujian CBT?')
            ->assertSee('Kembali ke Daftar Ujian')
            ->assertDontSee('VokaLearn Siswa');

        // Verify Livewire saveAnswer & submitExam still work cleanly
        $firstQId = (int) ($attempt->question_order[0] ?? 0);
        $component = Livewire::actingAs($siswa)
            ->test(ExamRunner::class, ['attempt' => $attempt->fresh()])
            ->call('saveAnswer', $firstQId, 'A');

        $this->assertSame('A', $attempt->fresh()->answers[$firstQId] ?? null);
        $component->assertSet('answers', [$firstQId => 'A'])
            ->call('submitExam')
            ->assertRedirect(route('student.exams.index'));

        $this->assertNotEquals('in_progress', $attempt->fresh()->status);
    }

    public function test_student_portal_pages_render_without_duplicate_mobile_topbar_and_handle_exam_states(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $exam = Exam::where('school_id', $school->id)->firstOrFail();

        foreach ([
            'student.home',
            'student.courses.index',
            'student.attendance.index',
            'student.exams.index',
            'student.portfolio',
        ] as $routeName) {
            $this->actingAs($siswa)
                ->get(route($routeName))
                ->assertOk()
                ->assertDontSee('aria-label="Kembali ke Beranda"', false);
        }

        // Closed/scheduled exam should not render token form
        $exam->update([
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(3),
        ]);

        $this->actingAs($siswa)
            ->get(route('student.exams.index'))
            ->assertOk()
            ->assertSee('Ujian belum dibuka')
            ->assertDontSee('Token CBT (cth: VOKA01)');

        // Open exam with in-progress attempt should offer direct 1-tap resume link
        $exam->update([
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(2),
        ]);

        $this->actingAs($siswa)
            ->post(route('student.exams.start', $exam), ['token' => $exam->token])
            ->assertRedirect();

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $siswa->student->id)
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($siswa)
            ->get(route('student.exams.index'))
            ->assertOk()
            ->assertSee('Lanjutkan Sesi CBT')
            ->assertSee(route('student.exams.attempt', $attempt));

        // Flash session('info') should be rendered in student layout
        $this->actingAs($siswa)
            ->withSession(['info' => 'Sesi ujian ini sudah dikumpulkan.'])
            ->get(route('student.exams.index'))
            ->assertOk()
            ->assertSee('Sesi ujian ini sudah dikumpulkan.');
    }
}
