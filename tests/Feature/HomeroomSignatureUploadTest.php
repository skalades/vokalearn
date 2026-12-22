<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\RaportLegerImportService;
use App\Services\SchoolStorageService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeroomSignatureUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();

        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);
        app(RaportLegerImportService::class)->importToDatabase(base_path('RAPORT FINAL.xlsx'), $school);
    }

    public function test_homeroom_teacher_can_upload_preview_render_pdf_and_remove_both_signatures(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $afra = Student::where('nisn', '0077127165')->firstOrFail();
        $sem4Year = AcademicYear::where('school_id', $school->id)->where('name', '2024/2025')->where('semester', 'genap')->firstOrFail();
        $rc = ReportCard::where('student_id', $afra->id)->where('academic_year_id', $sem4Year->id)->firstOrFail();

        $waliSig = UploadedFile::fake()->image('ttd-wali.png', 240, 100);
        $kepsekSig = UploadedFile::fake()->image('ttd-kepsek.png', 260, 115);

        $this->actingAs($herdi)
            ->post(route('homeroom.rapor.signatures.update'), [
                'homeroom_signature' => $waliSig,
                'headmaster_signature' => $kepsekSig,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $herdi->teacher->refresh();
        $school->refresh();

        $this->assertNotNull($herdi->teacher->signature_path);
        $this->assertNotNull($school->headmaster_signature_path);
        Storage::disk('local')->assertExists($herdi->teacher->signature_path);
        Storage::disk('local')->assertExists($school->headmaster_signature_path);

        // Audit logs recorded
        $this->assertTrue(AuditLog::where('action', 'rapor.homeroom_signature_updated')->where('auditable_id', $herdi->teacher->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'rapor.headmaster_signature_updated')->where('auditable_id', $school->id)->exists());

        // Authorized preview succeeds; student is blocked from accessing raw signature assets
        $this->actingAs($herdi)
            ->get(SchoolStorageService::secureUrl($herdi->teacher->signature_path, inline: true))
            ->assertOk();
        $this->actingAs($herdi)
            ->get(SchoolStorageService::secureUrl($school->headmaster_signature_path, inline: true))
            ->assertOk();

        $this->actingAs($afra->user)
            ->get(SchoolStorageService::secureUrl($herdi->teacher->signature_path, inline: true))
            ->assertForbidden();
        $this->actingAs($afra->user)
            ->get(SchoolStorageService::secureUrl($school->headmaster_signature_path, inline: true))
            ->assertForbidden();

        // PDF renders with embedded signature image XObjects
        $pdfResp = $this->actingAs($herdi)->get(route('homeroom.rapor.pdf', $rc));
        $pdfResp->assertOk();
        $pdfBytes = (string) $pdfResp->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertGreaterThanOrEqual(2, substr_count($pdfBytes, '/Subtype /Image'));

        // Removing both signatures clears DB & storage
        $oldWali = $herdi->teacher->signature_path;
        $oldKepsek = $school->headmaster_signature_path;

        $this->actingAs($herdi)
            ->post(route('homeroom.rapor.signatures.update'), [
                'remove_homeroom_signature' => '1',
                'remove_headmaster_signature' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($herdi->teacher->fresh()->signature_path);
        $this->assertNull($school->fresh()->headmaster_signature_path);
        Storage::disk('local')->assertMissing($oldWali);
        Storage::disk('local')->assertMissing($oldKepsek);
    }

    public function test_rejects_svg_or_html_payload_as_signature(): void
    {
        $herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $fakeSvg = UploadedFile::fake()->createWithContent('evil.svg', '<svg><script>alert(1)</script></svg>');

        $this->actingAs($herdi)
            ->from(route('homeroom.rapor.index'))
            ->post(route('homeroom.rapor.signatures.update'), [
                'homeroom_signature' => $fakeSvg,
            ])
            ->assertRedirect(route('homeroom.rapor.index'))
            ->assertSessionHasErrors('homeroom_signature');
    }

    public function test_current_homeroom_teacher_can_update_previous_homeroom_nip_name_and_signature(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $anang = User::where('email', 'anang.safari@smkn2garut.vokalearn.id')->firstOrFail();
        $afra = Student::where('nisn', '0077127165')->firstOrFail();
        $sem1Year = AcademicYear::where('school_id', $school->id)->where('name', '2023/2024')->where('semester', 'ganjil')->firstOrFail();
        $rcSem1 = ReportCard::where('student_id', $afra->id)->where('academic_year_id', $sem1Year->id)->firstOrFail();

        // Panel shows previous homeroom teacher (Anang Safari)
        $this->actingAs($herdi)
            ->get(route('homeroom.rapor.index'))
            ->assertOk()
            ->assertSee('Wali Kelas Sebelumnya')
            ->assertSee('Anang Safari, M.Pd.');

        $anangSig = UploadedFile::fake()->image('ttd-anang.png', 250, 100);
        $this->actingAs($herdi)
            ->post(route('homeroom.rapor.signatures.update'), [
                'teachers' => [
                    $anang->teacher->id => [
                        'name' => 'Anang Safari, M.Pd.',
                        'nip' => '197112152006041099',
                    ],
                ],
                'teacher_signatures' => [
                    $anang->teacher->id => $anangSig,
                ],
                'headmaster_nip' => '197010091997021099',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $anang->teacher->refresh();
        $this->assertSame('197112152006041099', $anang->teacher->nip);
        $this->assertNotNull($anang->teacher->signature_path);
        $this->assertSame('197010091997021099', $school->fresh()->headmaster_nip);
        Storage::disk('local')->assertExists($anang->teacher->signature_path);

        // Herdi can preview Anang's signature and render Semester 1 PDF with it
        $this->actingAs($herdi)
            ->get(SchoolStorageService::secureUrl($anang->teacher->signature_path, inline: true))
            ->assertOk();
        $this->actingAs($herdi)
            ->get(route('homeroom.rapor.pdf', $rcSem1))
            ->assertOk();

        // Audit log recorded
        $this->assertTrue(AuditLog::where('action', 'rapor.homeroom_signatory_updated')->where('auditable_id', $anang->teacher->id)->exists());

        // Herdi CANNOT edit an unrelated teacher who never signed his students' report cards
        $outsider = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($herdi)
            ->post(route('homeroom.rapor.signatures.update'), [
                'teachers' => [
                    $outsider->teacher->id => [
                        'nip' => '000000000000000000',
                    ],
                ],
            ])
            ->assertForbidden();
    }
}
