<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RaportLegerImportService;
use App\Services\Spreadsheet\XlsxSheetReader;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeroomLegerWorkbookTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;

    protected User $herdi;

    protected SchoolClass $xiiGp1;

    protected Student $afra;

    protected AcademicYear $sem1Year;

    protected AcademicYear $sem5Year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($this->school);

        app(RaportLegerImportService::class)->importToDatabase(base_path('RAPORT FINAL.xlsx'), $this->school);

        $this->herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $this->xiiGp1 = SchoolClass::where('school_id', $this->school->id)->where('name', 'XII GP 1')->firstOrFail();
        $this->afra = Student::where('nisn', '0077127165')->firstOrFail();
        $this->sem1Year = AcademicYear::where('school_id', $this->school->id)->where('name', '2023/2024')->where('semester', 'ganjil')->firstOrFail();
        $this->sem5Year = AcademicYear::where('school_id', $this->school->id)->where('name', '2025/2026')->where('semester', 'ganjil')->firstOrFail();
    }

    public function test_homeroom_teacher_can_view_multi_grade_sheets_and_rekap_across_x_xi_xii_xiii(): void
    {
        // Default opens active grade level (Kelas XII) for XII GP 1, showing 4-year GP sheets X..XIII + Rekap
        $this->actingAs($this->herdi)
            ->get(route('homeroom.leger.index', ['class_id' => $this->xiiGp1->id]))
            ->assertOk()
            ->assertSee('Buku Leger Nilai Kelas')
            ->assertSee('Kelas X')
            ->assertSee('Kelas XI')
            ->assertSee('Kelas XII')
            ->assertSee('Kelas XIII')
            ->assertSee('Rekap Lintas Tingkat')
            ->assertSee('Nilai mapel kosong')
            ->assertSee('Jumlah Nilai Mapel Kosong')
            ->assertSee('Perlu Tindak Lanjut')
            ->assertSee('AFRA YAZID ILMANY');

        // Switching to Sheet Kelas X (sheet=10) loads historical X GP 1 subjects & scores for the cohort
        $this->actingAs($this->herdi)
            ->get(route('homeroom.leger.index', [
                'class_id' => $this->xiiGp1->id,
                'sheet' => '10',
                'academic_year_id' => $this->sem1Year->id,
            ]))
            ->assertOk()
            ->assertSee('X GP 1')
            ->assertSee('Anang Safari, M.Pd.')
            ->assertSee('AFRA YAZID ILMANY');

        // Deactivating a student account (e.g. demo Raka Maulana PKL via Admin Nonaktifkan) hides them from Buku Leger
        $rakaUser = User::where('email', 'siswapkl@smkn2garut.vokalearn.id')->firstOrFail();
        $rakaUser->update(['is_active' => false]);

        $this->actingAs($this->herdi)
            ->get(route('homeroom.leger.index', ['class_id' => $this->xiiGp1->id]))
            ->assertOk()
            ->assertDontSee('Raka Maulana (PKL)')
            ->assertDontSee('ALBAR PRAYOGA')
            ->assertSee('AFRA YAZID ILMANY');

        // Switching to Rekap Lintas Tingkat (sheet=rekap) shows cross-grade averages & ranks without deactivated students
        $this->actingAs($this->herdi)
            ->get(route('homeroom.leger.index', [
                'class_id' => $this->xiiGp1->id,
                'sheet' => 'rekap',
            ]))
            ->assertOk()
            ->assertSee('Rekapitulasi Rata-Rata Lintas Tingkat')
            ->assertDontSee('Raka Maulana (PKL)')
            ->assertSee('AFRA YAZID ILMANY');
    }

    public function test_homeroom_teacher_can_batch_edit_grades_descriptions_and_attendance_across_sheets_with_audit_trail(): void
    {
        // 1. Edit historical Class X grade + narrative + attendance without overwriting original X GP 1 signatory
        $afraSem1Rc = ReportCard::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->firstOrFail();
        $originalHomeroomId = $afraSem1Rc->homeroom_teacher_id;
        $afraSem1Rc->update(['pdf_path' => 'schools/1/rapor/cached-sem1.pdf']);

        $sem1MtkGrade = SubjectFinalGrade::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->whereHas('courseClass.subject', fn ($q) => $q->where('code', 'KEJ-MTK-10'))
            ->firstOrFail();

        $ccId = $sem1MtkGrade->course_class_id;

        $this->actingAs($this->herdi)
            ->post(route('homeroom.leger.update'), [
                'class_id' => $this->xiiGp1->id,
                'academic_year_id' => $this->sem1Year->id,
                'grade_level' => 10,
                'reason' => 'Koreksi leger Kelas X sesuai buku induk fisik',
                'grades' => [
                    $this->afra->id => [
                        $ccId => '92.5',
                    ],
                ],
                'descriptions' => [
                    $this->afra->id => [
                        $ccId => [
                            'strength' => 'Sangat menguasai konsep aljabar dan trigonometri.',
                            'guidance' => 'Tingkatkan ketelitian pemodelan soal cerita.',
                        ],
                    ],
                ],
                'attendance' => [
                    $this->afra->id => [
                        'sick_days' => 2,
                        'permission_days' => 1,
                        'absent_days' => 0,
                    ],
                ],
            ])
            ->assertRedirect(route('homeroom.leger.index', [
                'class_id' => $this->xiiGp1->id,
                'sheet' => '10',
                'academic_year_id' => $this->sem1Year->id,
            ]))
            ->assertSessionHas('success');

        $sem1MtkGrade->refresh();
        $this->assertEquals(92.5, (float) $sem1MtkGrade->numeric_score);
        $this->assertSame('Sangat menguasai konsep aljabar dan trigonometri.', $sem1MtkGrade->competency_strength);
        $this->assertSame('Tingkatkan ketelitian pemodelan soal cerita.', $sem1MtkGrade->competency_guidance);

        $afraSem1Rc->refresh();
        $this->assertSame($originalHomeroomId, $afraSem1Rc->homeroom_teacher_id);
        $this->assertSame('X GP 1', $afraSem1Rc->schoolClass->name);
        $this->assertSame(2, $afraSem1Rc->sick_days);
        $this->assertSame(1, $afraSem1Rc->permission_days);
        $this->assertNull($afraSem1Rc->pdf_path);

        $this->assertTrue(AuditLog::where('action', 'homeroom.grade_corrected')->where('auditable_id', $sem1MtkGrade->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'homeroom.leger_rapor_updated')->where('auditable_id', $afraSem1Rc->id)->exists());

        // 2. Add a new curriculum subject column on Grade XII & fill a previously empty cell
        $newSubj = Subject::create([
            'school_id' => $this->school->id,
            'major_id' => $this->xiiGp1->major_id,
            'code' => 'GP-PILIHAN-12',
            'name' => 'Geofisika Eksplorasi Lanjut',
            'grade_level' => 12,
            'category' => 'kejuruan',
            'default_weekly_jp' => 4,
            'kktp' => 78,
        ]);

        $this->actingAs($this->herdi)
            ->post(route('homeroom.leger.add-subject'), [
                'class_id' => $this->xiiGp1->id,
                'academic_year_id' => $this->sem5Year->id,
                'grade_level' => 12,
                'subject_id' => $newSubj->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $newCc = CourseClass::where('academic_year_id', $this->sem5Year->id)
            ->where('class_id', $this->xiiGp1->id)
            ->where('subject_id', $newSubj->id)
            ->firstOrFail();

        $this->actingAs($this->herdi)
            ->post(route('homeroom.leger.update'), [
                'class_id' => $this->xiiGp1->id,
                'academic_year_id' => $this->sem5Year->id,
                'grade_level' => 12,
                'reason' => 'Input nilai awal mapel pilihan kejuruan',
                'grades' => [
                    $this->afra->id => [
                        $newCc->id => '89',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $createdGrade = SubjectFinalGrade::where('student_id', $this->afra->id)
            ->where('course_class_id', $newCc->id)
            ->where('academic_year_id', $this->sem5Year->id)
            ->firstOrFail();

        $this->assertEquals(89.0, (float) $createdGrade->numeric_score);
        $this->assertSame('locked', $createdGrade->status);
        $this->assertTrue(AuditLog::where('action', 'homeroom.leger_grade_created')->where('auditable_id', $createdGrade->id)->exists());
    }

    public function test_homeroom_teacher_can_export_multi_sheet_excel_and_outsider_is_blocked(): void
    {
        $exportResp = $this->actingAs($this->herdi)
            ->get(route('homeroom.leger.export', ['class_id' => $this->xiiGp1->id]));

        $exportResp->assertOk();
        $tmpExportPath = storage_path('app/backups/phpunit-homeroom-leger-export.xlsx');
        if (! is_dir(dirname($tmpExportPath))) {
            mkdir(dirname($tmpExportPath), 0775, true);
        }
        file_put_contents($tmpExportPath, (string) $exportResp->getContent());

        try {
            $loadedSheets = app(XlsxSheetReader::class)->loadWithMerges($tmpExportPath);
            $sheets = array_column($loadedSheets, 'name');
        } finally {
            @unlink($tmpExportPath);
        }

        $this->assertContains('Kelas X SMT 1 GJL', $sheets);
        $this->assertContains('Kelas XI SMT 3 GJL', $sheets);
        $this->assertContains('Kelas XII SMT 5 GJL', $sheets);
        $this->assertContains('REKAP LINTAS TINGKAT', $sheets);

        // Unrelated homeroom teacher in another class cannot open, edit, or export XII GP 1 leger
        $outsiderUser = User::create([
            'school_id' => $this->school->id,
            'name' => 'Wali Kelas Lain',
            'email' => 'wali.lain.leger@smkn2garut.vokalearn.id',
            'password' => Hash::make('password'),
            'role' => 'wali-kelas',
            'is_active' => true,
        ]);
        $outsiderTeacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $outsiderUser->id,
            'nip' => '199801012025011009',
            'specialization' => 'Umum',
        ]);
        SchoolClass::updateOrCreate(
            ['school_id' => $this->school->id, 'name' => 'XII GP 2'],
            [
                'major_id' => $this->afra->major_id,
                'grade_level' => 12,
                'homeroom_teacher_id' => $outsiderTeacher->id,
                'is_active' => true,
            ]
        );

        $this->actingAs($outsiderUser)
            ->get(route('homeroom.leger.index', ['class_id' => $this->xiiGp1->id]))
            ->assertForbidden();

        $this->actingAs($outsiderUser)
            ->post(route('homeroom.leger.update'), [
                'class_id' => $this->xiiGp1->id,
                'academic_year_id' => $this->sem5Year->id,
                'grade_level' => 12,
                'reason' => 'Percobaan akses ilegal',
                'grades' => [],
            ])
            ->assertForbidden();

        $this->actingAs($outsiderUser)
            ->get(route('homeroom.leger.export', ['class_id' => $this->xiiGp1->id]))
            ->assertForbidden();
    }
}
