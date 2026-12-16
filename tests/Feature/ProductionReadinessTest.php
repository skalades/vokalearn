<?php

namespace Tests\Feature;

use App\Jobs\GenerateClassReportCardsJob;
use App\Jobs\RecalculateCourseGradesJob;
use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\School;
use App\Services\GradeCalculationService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_health_endpoint_checks_database_connectivity(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonStructure(['status', 'app', 'database', 'timestamp'])
            ->assertJson([
                'status' => 'ok',
                'database' => 'connected',
            ]);
    }

    public function test_production_check_command_executes_successfully(): void
    {
        $this->artisan('vokalearn:check-production')
            ->expectsOutputToContain('Audit kesiapan produksi selesai.')
            ->assertExitCode(0);
    }

    public function test_queued_jobs_clear_tenant_context_after_execution(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $courseClass = CourseClass::withoutGlobalScopes()->where('school_id', $school->id)->firstOrFail();
        $activeYear = AcademicYear::withoutGlobalScopes()->where('school_id', $school->id)->where('is_active', true)->firstOrFail();

        $tenant = app(TenantContext::class);
        $tenant->clear();

        (new RecalculateCourseGradesJob($courseClass->id, $school->id))
            ->handle(app(GradeCalculationService::class), $tenant);

        $this->assertNull($tenant->schoolId(), 'RecalculateCourseGradesJob must clear TenantContext after running.');

        (new GenerateClassReportCardsJob($courseClass->class_id, $activeYear->id, $school->id))
            ->handle(app(ReportCardService::class), $tenant);

        $this->assertNull($tenant->schoolId(), 'GenerateClassReportCardsJob must clear TenantContext after running.');
    }

    public function test_scheduler_registers_attendance_six_days_and_backup_in_jakarta_timezone(): void
    {
        $events = collect(app(Schedule::class)->events());

        $morning = $events->first(fn ($e) => str_contains((string) $e->command, 'attendance:evaluate-daily') && ! str_contains((string) $e->command, '--end-of-day'));
        $evening = $events->first(fn ($e) => str_contains((string) $e->command, 'attendance:evaluate-daily --end-of-day'));
        $backup = $events->first(fn ($e) => str_contains((string) $e->command, 'db:backup'));

        $this->assertNotNull($morning);
        $this->assertNotNull($evening);
        $this->assertNotNull($backup);

        $this->assertSame('Asia/Jakarta', $morning->timezone);
        $this->assertSame('Asia/Jakarta', $evening->timezone);
        $this->assertSame('Asia/Jakarta', $backup->timezone);

        // Cron day-of-week field (index 4) covers Monday-Saturday (1,2,3,4,5,6)
        $morningParts = preg_split('/\s+/', trim($morning->expression));
        $this->assertSame('1,2,3,4,5,6', $morningParts[4] ?? null);
    }
}
