<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RaportLegerImportService;
use App\Services\StudentAcademicHistoryService;
use App\Services\SubjectGradeSheetImportService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SubjectGradeSheetImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_imports_all_ten_2025_2026_subject_and_ekskul_workbooks_with_anomaly_fixes(): void
    {
        $rawDir = storage_path('app/backups/raw-2025-2026');
        $this->assertDirectoryExists($rawDir);

        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        // First import historical Sem 1..4 cohort (2023/2024 & 2024/2025)
        app(RaportLegerImportService::class)->importToDatabase(base_path('RAPORT FINAL.xlsx'), $school);

        $fileSpecs = [];
        foreach (glob($rawDir.'/*.xlsx') ?: [] as $path) {
            $fileSpecs[] = [
                'path' => $path,
                'original_name' => basename($path),
            ];
        }
        $this->assertCount(10, $fileSpecs);

        $stats = app(SubjectGradeSheetImportService::class)->importFilesToDatabase(
            fileSpecs: $fileSpecs,
            school: $school,
            activateLatestAcademicYear: true
        );

        $this->assertSame(10, $stats['files_processed']);
        $this->assertSame(23, $stats['subject_sheets_scored']);
        $this->assertSame(8, $stats['classes_synced']);
        $this->assertSame(792, $stats['grades_imported']);
        $this->assertSame(31, $stats['ekskul_rows_parsed']);
        $this->assertSame(1, $stats['ekskul_matched']);

        // Verify exact active student roster counts across all 8 GP classes
        $expectedCounts = [
            'X GP 1' => 39,
            'X GP 2' => 42,
            'XI GP 1' => 34,
            'XI GP 2' => 35,
            'XII GP 1' => 33,
            'XII GP 2' => 33,
            'XIII GP 1' => 33,
            'XIII GP 2' => 35,
        ];

        foreach ($expectedCounts as $className => $expectedCount) {
            $cls = SchoolClass::where('school_id', $school->id)->where('name', $className)->firstOrFail();
            $actual = Student::where('current_class_id', $cls->id)
                ->where('status', 'aktif')
                ->whereHas('user', fn ($u) => $u->where('email', 'like', '%@siswa.smkn2garut.vokalearn.id'))
                ->count();
            $this->assertSame($expectedCount, $actual, "Mismatch active count for {$className}");
        }

        $ayGanjil = AcademicYear::where('school_id', $school->id)->where('name', '2025/2026')->where('semester', 'ganjil')->firstOrFail();
        $ayGenap = AcademicYear::where('school_id', $school->id)->where('name', '2025/2026')->where('semester', 'genap')->firstOrFail();
        $this->assertTrue($ayGenap->is_active);

        // Afra Yazid Ilmany promoted to XII GP 1 with 9 subjects in 2025/2026 Genap (including PJOK, B.Inggris C11, PAI/Mustopa, Sejarah XIIGP 1)
        $afra = Student::where('nisn', '0077127165')->firstOrFail();
        $this->assertSame('XII GP 1', $afra->currentClass->name);

        $afraGenapGrades = SubjectFinalGrade::with('courseClass.subject')
            ->where('student_id', $afra->id)
            ->where('academic_year_id', $ayGenap->id)
            ->get();
        $this->assertCount(9, $afraGenapGrades);

        $codes = $afraGenapGrades->map(fn ($g) => $g->courseClass->subject->code)->sort()->values()->all();
        $this->assertEquals([
            'KEJ-BING-12',
            'KEJ-MTK-12',
            'UMM-BIND-12',
            'UMM-BJEP-12',
            'UMM-BSUN-12',
            'UMM-PAI-12',
            'UMM-PJOK-12',
            'UMM-PKN-12',
            'UMM-SEJ-12',
        ], $codes);

        // Mustopa created as subject teacher, NOT as a subject name
        $this->assertDatabaseMissing('subjects', ['name' => 'MUSTOPA']);
        $this->assertTrue(Teacher::where('school_id', $school->id)->whereHas('user', fn ($u) => $u->where('name', 'Mustopa'))->exists());

        // Sembi Munawar Pratama (X GP 1) keeps explicit 0 score in Ganjil Math, while withdrawn Ardhea has no grade
        $sembi = Student::where('nisn', '0086013111')->firstOrFail();
        $sembiMath = SubjectFinalGrade::where('student_id', $sembi->id)->where('academic_year_id', $ayGanjil->id)->firstOrFail();
        $this->assertSame(0.0, (float) $sembiMath->numeric_score);

        $ardhea = Student::where('nisn', '0107086734')->firstOrFail();
        $this->assertSame('keluar', $ardhea->status);
        $this->assertSame(0, SubjectFinalGrade::where('student_id', $ardhea->id)->count());

        // Ihsan Maulana (left after XI GP 1) marked keluar while retaining all 4 historical report cards
        $ihsan = Student::where('nisn', '0071775080')->firstOrFail();
        $this->assertSame('keluar', $ihsan->status);
        $this->assertNull($ihsan->current_class_id);
        $this->assertSame(4, ReportCard::where('student_id', $ihsan->id)->count());

        // Hidden sheet 'XII GP 2' in Sejarah (Ganjil 2025/2026) imported accurately
        $adrian = Student::where('nisn', '0082919854')->firstOrFail();
        $this->assertTrue(
            SubjectFinalGrade::where('student_id', $adrian->id)
                ->where('academic_year_id', $ayGanjil->id)
                ->exists()
        );

        // Extracurricular PMR merged-cell sheet matched Mochammad Hafizh Fayyad Annadif (X GP 2)
        $hafizh = Student::where('nisn', '0109305266')->firstOrFail();
        $hafizhRc = ReportCard::where('student_id', $hafizh->id)->where('academic_year_id', $ayGenap->id)->firstOrFail();
        $this->assertNotEmpty($hafizhRc->extracurriculars);
        $this->assertSame('PMR', $hafizhRc->extracurriculars[0]['name']);
        $this->assertSame('A', $hafizhRc->extracurriculars[0]['predicate']);
        $this->assertSame('Sangat Baik', $hafizhRc->extracurriculars[0]['notes']);

        // Homeroom continuity: Herdi Pebryana Putra, S.T. manages XII GP 1 and can download Afra's Sem 6 PDF
        $herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $afraSem6Rc = ReportCard::where('student_id', $afra->id)->where('academic_year_id', $ayGenap->id)->firstOrFail();
        $this->actingAs($herdi)
            ->get(route('homeroom.rapor.pdf', $afraSem6Rc))
            ->assertOk();

        // Cross-grade subject trend chart links grade 10 -> 11 -> 12 subjects seamlessly across Semesters 1..6
        $history = app(StudentAcademicHistoryService::class)->buildStudentHistory($afra);
        $this->assertArrayHasKey('UMM-PAI', $history['subject_series']);
        $this->assertCount(5, $history['subject_series']['UMM-PAI']['points']);
        $this->assertCount(6, $history['subject_series']['KEJ-MTK']['points']);
        $this->assertCount(6, $history['subject_series']['UMM-PKN']['points']);

        // Student portfolio renders all 6 semester report cards in strict chronological order (Sem 6 -> Sem 1)
        // regardless of database insertion timestamp / ID order
        $this->actingAs($afra->user)
            ->get(route('student.portfolio'))
            ->assertOk()
            ->assertSeeInOrder([
                '2025/2026 (Genap)',
                '2025/2026 (Ganjil)',
                '2024/2025 (Genap)',
                '2024/2025 (Ganjil)',
                '2023/2024 (Genap)',
                '2023/2024 (Ganjil)',
            ]);
    }

    public function test_imports_six_2025_2026_ganjil_subject_workbooks_with_drag_fill_and_pai_inference_fixes(): void
    {
        $ganjilDir = storage_path('app/backups/raw-2025-2026-ganjil');
        $this->assertDirectoryExists($ganjilDir);

        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $fileSpecs = [];
        foreach (glob($ganjilDir.'/*.xlsx') ?: [] as $path) {
            $fileSpecs[] = [
                'path' => $path,
                'original_name' => basename($path),
            ];
        }
        $this->assertCount(6, $fileSpecs);

        $stats = app(SubjectGradeSheetImportService::class)->importFilesToDatabase(
            fileSpecs: $fileSpecs,
            school: $school,
            syncActiveClassProgression: false,
            activateLatestAcademicYear: false
        );

        $this->assertSame(6, $stats['files_processed']);
        $this->assertSame(17, $stats['subject_sheets_scored']);
        $this->assertSame(584, $stats['grades_imported']);
        $this->assertDatabaseMissing('subjects', ['name' => 'Mata Pelajaran Umum']);

        $ayGanjil = AcademicYear::where('school_id', $school->id)->where('name', '2025/2026')->where('semester', 'ganjil')->firstOrFail();
        $afra = Student::where('nisn', '0077127165')->firstOrFail();
        $afraSej = SubjectFinalGrade::where('student_id', $afra->id)
            ->where('academic_year_id', $ayGanjil->id)
            ->whereHas('courseClass.subject', fn ($q) => $q->where('code', 'UMM-SEJ-12'))
            ->firstOrFail();
        $this->assertEquals(84.0, (float) $afraSej->numeric_score);

        $yulia = Student::where('nisn', '0085625186')->firstOrFail();

        $yuliaPai = SubjectFinalGrade::where('student_id', $yulia->id)
            ->where('academic_year_id', $ayGanjil->id)
            ->whereHas('courseClass.subject', fn ($q) => $q->where('code', 'UMM-PAI-12'))
            ->firstOrFail();
        $yuliaPkn = SubjectFinalGrade::where('student_id', $yulia->id)
            ->where('academic_year_id', $ayGanjil->id)
            ->whereHas('courseClass.subject', fn ($q) => $q->where('code', 'UMM-PKN-12'))
            ->firstOrFail();

        $this->assertStringContainsString('Q.S Ibrahim : 9', (string) $yuliaPai->competency_description);
        $this->assertStringNotContainsString('Q.S Ibrahim : 73', (string) $yuliaPai->competency_description);
        $this->assertStringContainsString('Tahun 1945', (string) $yuliaPkn->competency_description);
        $this->assertStringNotContainsString('Tahun 1977', (string) $yuliaPkn->competency_description);
    }

    public function test_homeroom_teacher_can_upload_multiple_grade_workbooks_via_web_endpoint(): void
    {
        $rawDir = storage_path('app/backups/raw-2025-2026');
        $herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        $file1 = new UploadedFile(
            $rawDir.'/NILAI_RAPOR_GENAP_TP._2025-2026_XII_GP1.xlsx',
            'NILAI_RAPOR_GENAP_TP._2025-2026_XII_GP1.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
        $file2 = new UploadedFile(
            $rawDir.'/nilai_12_GP_1_.xlsx',
            'nilai_12_GP_1_.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($herdi)
            ->post(route('homeroom.rapor.import-grades'), [
                'grade_files' => [$file1, $file2],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(66, SubjectFinalGrade::whereHas('courseClass.schoolClass', fn ($q) => $q->where('name', 'XII GP 1'))->count());
    }
}
