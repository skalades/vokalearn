<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Sprint4UiAndPwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pwa_manifest_service_worker_registration_and_offline_page_are_configured(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('manifest.webmanifest'));

        $swContent = File::get(public_path('sw.js'));
        $this->assertStringContainsString('/offline.html', $swContent);
        $this->assertStringContainsString("event.request.mode === 'navigate'", $swContent);

        $appJs = File::get(resource_path('js/app.js'));
        $this->assertStringContainsString("serviceWorker.register('/sw.js')", $appJs);

        $manifest = json_decode(File::get(public_path('manifest.webmanifest')), true);
        $this->assertIsArray($manifest);
        $this->assertArrayNotHasKey('orientation', $manifest);
        $purposes = array_column($manifest['icons'], 'purpose');
        $this->assertContains('any', $purposes);
        $this->assertContains('maskable', $purposes);
        $this->assertNotContains('any maskable', $purposes);
    }

    public function test_desktop_shell_and_public_portfolio_follow_design_md_and_a11y_rules(): void
    {
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('bg-[#F3F6FB]', false)
            ->assertSee('rel="manifest"', false)
            ->assertSee('href="#main-content"', false)
            ->assertSee('id="main-content"', false)
            ->assertDontSee('blur-3xl', false);

        // File picker renders without repeated inline <script> blocks
        $settingsHtml = $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('data-voka-file-picker', (string) $settingsHtml);
        $this->assertStringNotContainsString('pickerBound', (string) $settingsHtml);

        // Public portfolio has no em dash, no eyebrow pill, and includes brand mark
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->get(route('public.portfolio', $siswa->student->nisn))
            ->assertOk()
            ->assertSee('Portofolio Karya | ', false)
            ->assertDontSee('Portofolio Karya — ', false)
            ->assertDontSee('rounded-3xl', false);
    }

    public function test_cbt_runner_has_offline_banner_accessible_fieldset_and_custom_exit_modal(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $question = QuestionBank::where('subject_id', $cc->subject_id)->where('question_type', 'pg')->firstOrFail();

        $exam = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $cc->id,
            'title' => 'Ujian Aksesibilitas CBT',
            'exam_type' => 'kuis',
            'token' => 'A11Y99',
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

        $this->actingAs($siswa)
            ->get(route('student.exams.attempt', $attempt))
            ->assertOk()
            ->assertSee('wire:offline', false)
            ->assertSee('<fieldset', false)
            ->assertSee('focus-within:ring-2', false)
            ->assertSee('cbt-exit-title', false)
            ->assertDontSee('window.confirm(', false);
    }
}
