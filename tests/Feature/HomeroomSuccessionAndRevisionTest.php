<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentRevisionRequest;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RaportLegerImportService;
use App\Services\ReportCardService;
use App\Services\StudentAcademicHistoryService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeroomSuccessionAndRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;

    protected Student $afra;

    protected AcademicYear $sem1Year;

    protected AcademicYear $sem4Year;

    protected User $herdi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($this->school);

        app(RaportLegerImportService::class)->importToDatabase(base_path('RAPORT FINAL.xlsx'), $this->school);

        $this->afra = Student::where('nisn', '0077127165')->firstOrFail();
        $this->sem1Year = AcademicYear::where('school_id', $this->school->id)->where('name', '2023/2024')->where('semester', 'ganjil')->firstOrFail();
        $this->sem4Year = AcademicYear::where('school_id', $this->school->id)->where('name', '2024/2025')->where('semester', 'genap')->firstOrFail();
        $this->herdi = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
    }

    public function test_successor_homeroom_teacher_can_view_and_download_prior_grade_history_without_overwriting_old_signatory(): void
    {
        $afraSem1Rc = ReportCard::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->firstOrFail();

        $originalHomeroomId = $afraSem1Rc->homeroom_teacher_id;
        $this->assertNotNull($originalHomeroomId);
        $this->assertSame('X GP 1', $afraSem1Rc->schoolClass->name);

        // Herdi is homeroom of XI GP 1 (Afra's current class)
        $xiGp1 = SchoolClass::where('school_id', $this->school->id)->where('name', 'XI GP 1')->firstOrFail();
        $this->assertSame($this->herdi->teacher->id, $xiGp1->homeroom_teacher_id);

        // Herdi opens /wali-kelas/rapor for historical 2023/2024 Ganjil and sees Afra's X GP 1 report card
        $this->actingAs($this->herdi)
            ->get(route('homeroom.rapor.index', ['class_id' => $xiGp1->id, 'academic_year_id' => $this->sem1Year->id]))
            ->assertOk()
            ->assertSee('AFRA YAZID ILMANY')
            ->assertSee('Arsip X GP 1');

        // Herdi opens Afra's full cross-semester history page
        $this->actingAs($this->herdi)
            ->get(route('homeroom.students.history', $this->afra))
            ->assertOk()
            ->assertSee('Semester 1 (X GP 1)')
            ->assertSee('Semester 4 (XI GP 1)')
            ->assertSee('Anang Safari, M.Pd.');

        // Herdi downloads Afra's Grade X PDF (previously 403 Forbidden!)
        $pdfResp = $this->actingAs($this->herdi)->get(route('homeroom.rapor.pdf', $afraSem1Rc));
        $pdfResp->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfResp->getContent());

        // Original homeroom teacher signature on Semester 1 report card stays untouched
        $this->assertSame($originalHomeroomId, $afraSem1Rc->fresh()->homeroom_teacher_id);

        // Herdi can also edit metadata on Afra's historical X GP 1 report card without overwriting Anang Safari
        $this->actingAs($this->herdi)
            ->put(route('homeroom.rapor.update', $afraSem1Rc), [
                'homeroom_notes' => 'Catatan diperbarui oleh Wali Kelas XI GP 1.',
                'promotion_decision' => 'lanjut_semester',
            ])
            ->assertRedirect();
        $this->assertSame('Catatan diperbarui oleh Wali Kelas XI GP 1.', $afraSem1Rc->fresh()->homeroom_notes);
        $this->assertSame($originalHomeroomId, $afraSem1Rc->fresh()->homeroom_teacher_id);

        // Herdi can directly correct a historical Class X subject grade with mandatory reason & audit log
        $sem1Grade = SubjectFinalGrade::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->whereHas('courseClass.subject', fn ($q) => $q->where('code', 'KEJ-MTK-10'))
            ->firstOrFail();

        $this->actingAs($this->herdi)
            ->post(route('homeroom.grades.correct', $sem1Grade), [
                'numeric_score' => 88,
                'reason' => 'Koreksi langsung sesuai leger cetak Kelas X',
            ])
            ->assertRedirect();

        $this->assertEquals(88.0, (float) $sem1Grade->fresh()->numeric_score);
        $this->assertTrue(AuditLog::where('action', 'homeroom.grade_corrected')->where('auditable_id', $sem1Grade->id)->exists());

        // Regression guard: pulling grades for XI GP 1 on historical 2023/2024 Ganjil must NEVER overwrite X GP 1 / Fase E
        $pulled = app(ReportCardService::class)->pullGradesAndGenerateForClass($xiGp1, $this->sem1Year);
        $this->assertSame(0, $pulled);
        $afraSem1Rc->refresh();
        $this->assertSame('X GP 1', $afraSem1Rc->schoolClass->name);
        $this->assertSame('E', $afraSem1Rc->phase);
        $this->assertSame($originalHomeroomId, $afraSem1Rc->homeroom_teacher_id);
    }

    public function test_unrelated_homeroom_teacher_is_blocked_from_accessing_history_pdf_and_revisions(): void
    {
        $outsiderUser = User::create([
            'school_id' => $this->school->id,
            'name' => 'Wali Kelas Lain',
            'email' => 'wali.lain@smkn2garut.vokalearn.id',
            'password' => Hash::make('password'),
            'role' => 'wali-kelas',
            'is_active' => true,
        ]);
        $outsiderTeacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $outsiderUser->id,
            'nip' => '199901012025011001',
            'specialization' => 'Umum',
        ]);
        SchoolClass::where('school_id', $this->school->id)->where('name', 'XII GP 1')->update([
            'homeroom_teacher_id' => $outsiderTeacher->id,
        ]);

        $afraSem1Rc = ReportCard::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->firstOrFail();

        $this->actingAs($outsiderUser)->get(route('homeroom.students.history', $this->afra))->assertForbidden();
        $this->actingAs($outsiderUser)->get(route('homeroom.rapor.pdf', $afraSem1Rc))->assertForbidden();

        $rev = StudentRevisionRequest::create([
            'school_id' => $this->school->id,
            'student_id' => $this->afra->id,
            'requested_by_user_id' => $this->afra->user_id,
            'request_type' => 'biodata',
            'target_field' => 'birth_place',
            'old_value' => $this->afra->birth_place,
            'proposed_value' => 'BANDUNG',
            'reason' => 'Tes isolasi',
            'status' => 'pending',
        ]);

        $this->actingAs($outsiderUser)
            ->post(route('homeroom.revisions.approve', $rev), ['approved_value' => 'BANDUNG'])
            ->assertForbidden();
    }

    public function test_student_can_request_biodata_and_historical_grade_revisions_with_homeroom_approval_and_audit(): void
    {
        $studentUser = $this->afra->user;
        $afraSem1Rc = ReportCard::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->firstOrFail();
        $oldHomeroomId = $afraSem1Rc->homeroom_teacher_id;

        // 1. Student opens portfolio page and sees trend chart & revision tab
        $this->actingAs($studentUser)
            ->get(route('student.portfolio'))
            ->assertOk()
            ->assertSee('Grafik Kenaikan Nilai')
            ->assertSee('Ajukan perbaikan biodata')
            ->assertSee('Ajukan perbaikan nilai (termasuk semester lalu)');

        // 2. Student submits biodata correction
        $this->actingAs($studentUser)
            ->post(route('student.revisions.biodata'), [
                'target_field' => 'birth_place',
                'proposed_value' => 'GARUT',
                'reason' => 'Sesuai dokumen Akta Kelahiran terbaru',
            ])
            ->assertRedirect(route('student.portfolio', ['tab' => 'revisi']));

        $bioRev = StudentRevisionRequest::where('student_id', $this->afra->id)
            ->where('request_type', 'biodata')
            ->firstOrFail();
        $this->assertSame('pending', $bioRev->status);
        $this->assertSame('BOGOR', $this->afra->fresh()->birth_place);

        // 3. Student (now in XI GP 1) submits historical grade correction for Class X Semester 1
        $sem1Grade = SubjectFinalGrade::where('student_id', $this->afra->id)
            ->where('academic_year_id', $this->sem1Year->id)
            ->whereHas('courseClass.subject', fn ($q) => $q->where('code', 'KEJ-MTK-10'))
            ->firstOrFail();
        $oldScore = (float) $sem1Grade->numeric_score;

        $this->actingAs($studentUser)
            ->post(route('student.revisions.grade'), [
                'subject_final_grade_id' => $sem1Grade->id,
                'target_field' => 'numeric_score',
                'proposed_value' => '86',
                'reason' => 'Nilai rapor cetak fisik tertulis 86',
            ])
            ->assertRedirect(route('student.portfolio', ['tab' => 'revisi']));

        $gradeRev = StudentRevisionRequest::where('student_id', $this->afra->id)
            ->where('request_type', 'grade')
            ->firstOrFail();
        $this->assertSame('pending', $gradeRev->status);
        $this->assertSame($oldScore, (float) $sem1Grade->fresh()->numeric_score);

        // 4. Current homeroom teacher (Herdi, XI GP 1) reviews both requests
        $this->actingAs($this->herdi)
            ->get(route('homeroom.revisions.index'))
            ->assertOk()
            ->assertSee('AFRA YAZID ILMANY')
            ->assertSee('Koreksi Biodata')
            ->assertSee('Koreksi Nilai');

        // Approve biodata revision
        $this->actingAs($this->herdi)
            ->post(route('homeroom.revisions.approve', $bioRev), [
                'approved_value' => 'GARUT',
                'reviewer_notes' => 'Sudah dicocokkan dengan KK',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $bioRev->fresh()->status);
        $this->assertSame('GARUT', $this->afra->fresh()->birth_place);

        // Approve historical Class X grade revision with homeroom-adjusted final value 84
        $this->actingAs($this->herdi)
            ->post(route('homeroom.revisions.approve', $gradeRev), [
                'approved_value' => '84',
                'reviewer_notes' => 'Disesuaikan setelah verifikasi leger guru mapel',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $gradeRev->fresh()->status);
        $this->assertSame('84', $gradeRev->fresh()->approved_value);
        $this->assertEquals(84.0, (float) $sem1Grade->fresh()->numeric_score);
        $this->assertSame($oldHomeroomId, $afraSem1Rc->fresh()->homeroom_teacher_id);

        // Immutable audit trail exists for both approvals
        $this->assertTrue(AuditLog::where('action', 'revision.biodata_approved')->where('auditable_id', $this->afra->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'revision.grade_approved')->where('auditable_id', $sem1Grade->id)->exists());

        // Student grade trend series immediately reflects the updated historical score (84) linked across Class X & XI
        $history = app(StudentAcademicHistoryService::class)->buildStudentHistory($this->afra->fresh(), true);
        $this->assertArrayHasKey('KEJ-MTK', $history['subject_series']);
        $mtkPoints = $history['subject_series']['KEJ-MTK']['points'];
        $this->assertGreaterThanOrEqual(2, count($mtkPoints));
        $this->assertEquals(84.0, (float) $mtkPoints[0]['score']);
        $this->assertSame('X GP 1', $mtkPoints[0]['class_name']);

        // 5. Reject workflow keeps original data intact
        $rejectRev = StudentRevisionRequest::create([
            'school_id' => $this->school->id,
            'student_id' => $this->afra->id,
            'requested_by_user_id' => $studentUser->id,
            'request_type' => 'biodata',
            'target_field' => 'origin_school',
            'old_value' => $this->afra->origin_school,
            'proposed_value' => 'SMP CONTOH',
            'reason' => 'Salah ketik',
            'status' => 'pending',
        ]);

        $this->actingAs($this->herdi)
            ->post(route('homeroom.revisions.reject', $rejectRev), [
                'reviewer_notes' => 'Lampiran ijazah SMP belum dilampirkan',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $rejectRev->fresh()->status);
        $this->assertSame('SMPS IT AL ISHLAH', $this->afra->fresh()->origin_school);
    }
}
