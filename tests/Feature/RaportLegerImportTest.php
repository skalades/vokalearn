<?php

namespace Tests\Feature;

use App\Exports\CleanRaportWorkbookExport;
use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use App\Services\RaportLegerImportService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;
use ZipArchive;

class RaportLegerImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cleans_and_imports_raport_final_workbook_without_anomalies(): void
    {
        $filePath = base_path('RAPORT FINAL.xlsx');
        $this->assertFileExists($filePath);

        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $importer = app(RaportLegerImportService::class);
        $stats = $importer->importToDatabase($filePath, $school);

        // 40 valid GP 1 students imported; 1 dummy row ('Robi' NISN 0000015045) skipped
        $this->assertSame(40, $stats['students_created']);
        $this->assertSame(1, $stats['students_skipped']);
        $this->assertEquals([1, 2, 3, 4], $stats['semesters_imported']);
        $this->assertDatabaseMissing('students', ['nisn' => '0000015045']);

        // Biodata from DATA SISWA is preserved accurately
        $afra = Student::where('nisn', '0077127165')->firstOrFail();
        $this->assertSame('AFRA YAZID ILMANY', $afra->user->name);
        $this->assertSame('232410476', $afra->nis);
        $this->assertSame('BOGOR', $afra->birth_place);
        $this->assertSame('2007-09-25', $afra->birth_date?->format('Y-m-d'));
        $this->assertSame('SMPS IT AL ISHLAH', $afra->origin_school);
        $this->assertSame('aktif', $afra->status);

        // Withdrawn student after Grade X is marked keluar, while Grade X historical report card stays intact
        $albar = Student::where('nisn', '0085778821')->firstOrFail();
        $this->assertSame('keluar', $albar->status);
        $sem1Year = AcademicYear::where('school_id', $school->id)->where('name', '2023/2024')->where('semester', 'ganjil')->firstOrFail();
        $sem4Year = AcademicYear::where('school_id', $school->id)->where('name', '2024/2025')->where('semester', 'genap')->firstOrFail();
        $this->assertDatabaseHas('report_cards', ['student_id' => $albar->id, 'academic_year_id' => $sem1Year->id]);
        $this->assertDatabaseMissing('report_cards', ['student_id' => $albar->id, 'academic_year_id' => $sem4Year->id]);

        // Drag-fill numeric artifacts (291..311) on Mohammad Yasin Al Haqim in Sem 2 & Sem 4 are scrubbed
        $yasin = Student::where('nisn', '0066290693')->firstOrFail();
        $sem2Year = AcademicYear::where('school_id', $school->id)->where('name', '2023/2024')->where('semester', 'genap')->firstOrFail();
        $yasinSem2Rc = ReportCard::where('student_id', $yasin->id)->where('academic_year_id', $sem2Year->id)->firstOrFail();
        $this->assertEmpty($yasinSem2Rc->extracurriculars);
        $this->assertNull($yasinSem2Rc->pkl_summary);

        // Real extracurriculars on Jelita Putri (OSIS & PMR in Sem 2) are preserved
        $jelita = Student::where('nisn', '0084396683')->firstOrFail();
        $jelitaSem2Rc = ReportCard::where('student_id', $jelita->id)->where('academic_year_id', $sem2Year->id)->firstOrFail();
        $this->assertCount(2, $jelitaSem2Rc->extracurriculars);
        $this->assertSame('OSIS', $jelitaSem2Rc->extracurriculars[0]['name']);
        $this->assertSame('PMR', $jelitaSem2Rc->extracurriculars[1]['name']);

        // No imported score exceeds 100 or equals stray 2/3 header artifacts
        $this->assertSame(0, SubjectFinalGrade::where('numeric_score', '>', 100)->count());
        $this->assertSame(0, SubjectFinalGrade::whereIn('numeric_score', [2, 3])->count());

        // Regenerating historical report card preserves imported S/I/A days when no live attendance log exists
        $afraSem1Rc = ReportCard::where('student_id', $afra->id)->where('academic_year_id', $sem1Year->id)->firstOrFail();
        $this->assertSame(10, $afraSem1Rc->sick_days);
        $this->assertSame(1, $afraSem1Rc->permission_days);
        $this->assertSame('Kepala Sekolah', $afraSem1Rc->headmaster_title);
        $this->assertSame('Drs. H. Dadang Johar Arifin, MM.', $afraSem1Rc->headmaster_name);
        $this->assertSame('196411031993031004', $afraSem1Rc->headmaster_nip);

        $xGp1 = SchoolClass::where('school_id', $school->id)->where('name', 'X GP 1')->firstOrFail();
        app(ReportCardService::class)->pullGradesAndGenerateForClass($xGp1, $sem1Year);
        $this->assertSame(10, $afraSem1Rc->fresh()->sick_days);
        $this->assertSame(1, $afraSem1Rc->fresh()->permission_days);

        // Clean Excel backup export produces valid multi-sheet XLSX
        $binary = Excel::raw(new CleanRaportWorkbookExport($school, auditNotes: $stats['cleaning_notes']), ExcelWriter::XLSX);
        $this->assertNotEmpty($binary);

        $tmpXlsx = storage_path('app/backups/phpunit-clean-check.xlsx');
        if (! is_dir(dirname($tmpXlsx))) {
            mkdir(dirname($tmpXlsx), 0775, true);
        }
        file_put_contents($tmpXlsx, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpXlsx));
        $wbXml = (string) $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmpXlsx);

        $this->assertStringContainsString('DATA SISWA', $wbXml);
        $this->assertStringContainsString('LEGER X GP 1 2023-2024 GJL', $wbXml);
        $this->assertStringContainsString('LEGER XI GP 1 2024-2025 GNP', $wbXml);
        $this->assertStringContainsString('LOG PEMBERSIHAN DATA', $wbXml);

        // Admin endpoint downloads clean Excel backup
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.users.raport-leger.backup'))
            ->assertOk();

        // Downloaded Report Card PDF streams must not double-compress CIDToGIDMap (single output() call)
        $wali = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $wali->update(['role' => 'wali-kelas']);
        $afraSem4Rc = ReportCard::where('student_id', $afra->id)->where('academic_year_id', $sem4Year->id)->firstOrFail();
        $this->assertSame('Plt Kepala Sekolah', $afraSem4Rc->headmaster_title);
        $this->assertSame('Nur Al Purkon, S.Pd. M.Si.', $afraSem4Rc->headmaster_name);
        $this->assertSame('197010091997021002', $afraSem4Rc->headmaster_nip);
        $this->assertSame('Nur Al Purkon, S.Pd. M.Si.', $school->fresh()->headmaster_name);
        $this->assertSame('197010091997021002', $school->fresh()->headmaster_nip);
        $pdfResp = $this->actingAs($wali)->get(route('homeroom.rapor.pdf', $afraSem4Rc));
        $pdfResp->assertOk();
        $pdfBytes = (string) $pdfResp->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertLessThan(1200000, strlen($pdfBytes));
        $this->assertLessThanOrEqual(3, substr_count($pdfBytes, '/Type /FontDescriptor'));
    }
}
