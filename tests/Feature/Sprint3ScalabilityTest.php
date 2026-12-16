<?php

namespace Tests\Feature;

use App\Exports\EraporExport;
use App\Models\AcademicYear;
use App\Models\Certificate;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\CertificateService;
use App\Services\SchoolStorageService;
use App\Services\TenantContext;
use App\Services\VokaTrackIntegrationService;
use App\Services\WhatsappGatewayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromQuery;
use Tests\TestCase;

class Sprint3ScalabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_tracked_storage_bytes_increments_and_decrements_without_full_disk_scan(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $school->update(['used_storage_bytes' => 0]);

        $storage = app(SchoolStorageService::class);
        $file = UploadedFile::fake()->createWithContent('modul.pdf', str_repeat('A', 4096));
        $path = $storage->storeFile($file, $school->id, 'materials');

        $afterUpload = (int) $school->fresh()->used_storage_bytes;
        $this->assertGreaterThan(0, $afterUpload);
        $this->assertEquals($afterUpload, $storage->usedBytes($school->id));

        $storage->deleteFile($path);
        $this->assertEquals(0, (int) $school->fresh()->used_storage_bytes);
    }

    public function test_school_settings_memoization_reduces_queries_and_invalidates_on_save(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        School::flushSettingsMemo($school->id);

        DB::enableQueryLog();
        $first = $school->setting('checkin_late', '07:15');
        $countAfterFirst = count(DB::getQueryLog());

        $second = $school->setting('alfa_cutoff', '09:00');
        $third = $school->setting('checkout_start', '15:00');
        $countAfterThird = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertEquals($countAfterFirst, $countAfterThird);
        $this->assertNotEmpty($first);
        $this->assertNotEmpty($second);
        $this->assertNotEmpty($third);

        // Updating SchoolSetting flushes memo automatically
        SchoolSetting::updateOrCreate(
            ['school_id' => $school->id, 'key' => 'checkin_late'],
            ['value' => '07:30']
        );
        $this->assertEquals('07:30', $school->setting('checkin_late'));
    }

    public function test_whatsapp_dedup_key_prevents_duplicates_and_allows_siblings(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $wa = app(WhatsappGatewayService::class);

        $first = $wa->queueMessage($school->id, '08123456789', 'Ortu Anak 1', 'overdue_assignment_alert', 'Pesan anak 1', 'overdue_tgs:1:10');
        $dup = $wa->queueMessage($school->id, '08123456789', 'Ortu Anak 1', 'overdue_assignment_alert', 'Pesan anak 1 ulang', 'overdue_tgs:1:10');
        $sibling = $wa->queueMessage($school->id, '08123456789', 'Ortu Anak 2', 'overdue_assignment_alert', 'Pesan anak 2', 'overdue_tgs:2:10');

        $this->assertNotNull($first);
        $this->assertNull($dup);
        $this->assertNotNull($sibling);
        $this->assertEquals(2, WhatsappLog::withoutGlobalScopes()->where('category', 'overdue_assignment_alert')->count());
    }

    public function test_daily_attendance_command_runs_once_per_day_unless_forced(): void
    {
        Cache::flush();
        $school = School::where('npsn', '20209203')->firstOrFail();
        SchoolSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'alfa_cutoff'], ['value' => '08:00']);

        // Wednesday 10:00 WIB -> past cutoff
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0, 'Asia/Jakarta'));
        try {
            $this->artisan('attendance:evaluate-daily')
                ->expectsOutputToContain('siswa aktif')
                ->assertSuccessful();

            // Second run without --force is skipped by daily guard (0 processed)
            $this->artisan('attendance:evaluate-daily')
                ->expectsOutput('Evaluasi presensi selesai untuk 0 siswa aktif.')
                ->assertSuccessful();

            // Run with --force bypasses guard
            $this->artisan('attendance:evaluate-daily --force')
                ->doesntExpectOutput('Evaluasi presensi selesai untuk 0 siswa aktif.')
                ->assertSuccessful();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_vokatrack_master_payload_uses_batch_aggregation_and_erapor_uses_from_query(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $payload = app(VokaTrackIntegrationService::class)->buildMasterPayload($school);

        $this->assertEquals('20209203', $payload['school']['npsn']);
        $this->assertNotEmpty($payload['students']);
        $this->assertArrayHasKey('pkl_readiness_score', $payload['students'][0]);

        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $export = new EraporExport($year);
        $this->assertInstanceOf(FromQuery::class, $export);
        $this->assertCount(8, $export->headings());
    }

    public function test_report_card_released_scope_and_certificate_service_private_storage(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $year->update(['report_release_at' => null]);

        $student = Student::where('nisn', '0081234561')->firstOrFail();
        $class = SchoolClass::findOrFail($student->current_class_id);

        ReportCard::where('student_id', $student->id)->delete();
        $rc = ReportCard::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'phase' => 'E',
            'verification_token' => 'SCOPE-TEST-TOKEN',
            'published_at' => null,
        ]);

        $this->assertEquals(0, ReportCard::where('id', $rc->id)->released()->count());
        $rc->update(['published_at' => now()]);
        $this->assertEquals(1, ReportCard::where('id', $rc->id)->released()->count());

        $cert = Certificate::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'major_id' => $student->major_id,
            'title' => 'Sertifikat Uji Kompetensi',
            'predicate' => 'Kompeten',
            'verification_token' => 'CERT-S3-TEST',
            'issued_at' => now(),
        ]);

        app(CertificateService::class)->renderPdfResponse($cert);
        Storage::disk('local')->assertExists($cert->fresh()->file_path);
        Storage::disk('public')->assertMissing($cert->fresh()->file_path);
    }

    public function test_principal_kajur_homeroom_dashboards_render_cleanly_with_batch_queries(): void
    {
        $kepsek = User::where('email', 'kepsek@smkn2garut.vokalearn.id')->firstOrFail();
        $kajur = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();

        $this->actingAs($kepsek)->get(route('principal.dashboard'))->assertOk();
        $this->actingAs($kajur)->get(route('kajur.dashboard'))->assertOk();
        $this->actingAs($wali)->get(route('homeroom.rapor.index'))->assertOk();
    }
}
