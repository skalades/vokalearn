<?php

namespace Tests\Feature;

use App\Livewire\Student\ExamRunner;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use App\Services\AcademicPromotionService;
use App\Services\FaceVerificationService;
use App\Services\QrCodeService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use App\Services\VokaTrackIntegrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VokaLearnExtendedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_teacher_bulk_grading_weights_override_audit_and_remedial_linkage(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($guru);
        app(TenantContext::class)->setSchool($guru->school);

        $cc = CourseClass::has('modules')->firstOrFail();
        $mod = $cc->modules()->firstOrFail();
        $student = Student::where('nisn', '0081234561')->firstOrFail();

        // Update weights (valid 100%)
        $this->post(route('teacher.courses.weights.update', $cc), [
            'formative' => 20,
            'summative' => 35,
            'pts' => 15,
            'pas' => 20,
            'attendance' => 10,
        ])->assertRedirect();

        $this->assertEquals(35, $cc->fresh()->resolvedWeights()['summative']);

        // Create remedial assignment & link to remedial record
        $remedial = RemedialRecord::create([
            'school_id' => $cc->school_id,
            'course_class_id' => $cc->id,
            'student_id' => $student->id,
            'source_type' => 'exam',
            'source_id' => 1,
            'initial_score' => 50,
            'kktp' => 75,
            'status' => 'perlu_remedial',
        ]);

        $remAssign = Assignment::create([
            'school_id' => $cc->school_id,
            'module_id' => $mod->id,
            'title' => 'Tugas Penguatan Web',
            'type' => 'teori',
            'is_remedial' => true,
        ]);

        $this->post(route('teacher.remedials.assign', $remedial), [
            'remedial_assignment_id' => $remAssign->id,
        ])->assertRedirect();
        $this->assertEquals('sedang_remedial', $remedial->fresh()->status);

        $sub = AssignmentSubmission::create([
            'school_id' => $cc->school_id,
            'assignment_id' => $remAssign->id,
            'student_id' => $student->id,
            'submission_text' => 'Perbaikan selesai',
            'submitted_at' => now(),
        ]);

        $this->post(route('teacher.assignments.bulk-grade', $remAssign), [
            'bulk_score' => 84,
            'bulk_feedback' => 'Tuntas remedial',
            'submission_ids' => [$sub->id],
        ])->assertRedirect();

        $this->assertEquals('tuntas', $remedial->fresh()->status);
        $this->assertEquals(84, $remedial->fresh()->remedial_score);

        // Lock and override grade with audit log
        $this->post(route('teacher.courses.grades.lock', $cc))->assertRedirect();
        $fg = SubjectFinalGrade::where('course_class_id', $cc->id)->where('student_id', $student->id)->firstOrFail();

        $this->post(route('teacher.grades.override', $fg), [
            'numeric_score' => 91.5,
            'reason' => 'Penyesuaian nilai UKK praktik',
        ])->assertRedirect();

        $this->assertEquals(91.5, $fg->fresh()->numeric_score);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'grades.locked_overridden',
            'auditable_id' => $fg->id,
        ]);

        // Verify refactored teacher course workspace renders all tabs & modals cleanly
        $this->get(route('teacher.courses.show', $cc))
            ->assertOk()
            ->assertSee('Modul &amp; Tugas', false)
            ->assertSee('Ujian CBT', false)
            ->assertSee('Presensi &amp; Diskusi', false)
            ->assertSee('Nilai &amp; Remedial', false)
            ->assertSee('modal-add-module');
    }

    public function test_question_bank_media_and_cbt_shuffle_options(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($guru);
        app(TenantContext::class)->setSchool($guru->school);

        $exam = Exam::firstOrFail();
        $exam->update(['shuffle_options' => true]);

        $this->post(route('teacher.question-bank.store'), [
            'subject_id' => $exam->courseClass->subject_id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal bergambar arsitektur jaringan?',
            'media' => UploadedFile::fake()->image('diagram.jpg', 400, 300),
            'option_a' => 'Star',
            'option_b' => 'Bus',
            'option_c' => 'Ring',
            'option_d' => 'Mesh',
            'correct_answer' => 'A',
            'points' => 10,
        ])->assertRedirect();

        $q = QuestionBank::where('question_text', 'Soal bergambar arsitektur jaringan?')->firstOrFail();
        $this->assertNotNull($q->media_path);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa);

        $attempt = ExamAttempt::create([
            'school_id' => $exam->school_id,
            'exam_id' => $exam->id,
            'student_id' => $siswa->student->id,
            'question_order' => [$q->id],
            'started_at' => now(),
            'answers' => [],
            'status' => 'in_progress',
        ]);

        $component = Livewire::test(ExamRunner::class, ['attempt' => $attempt]);
        $shuffled = $component->instance()->shuffledOptionsFor($q);
        $this->assertCount(4, $shuffled);
        $this->assertEqualsCanonicalizing(['A', 'B', 'C', 'D'], array_keys($shuffled));
    }

    public function test_qr_code_rapor_edit_publish_all_and_parent_pdf_download(): void
    {
        $qr = app(QrCodeService::class)->dataUri('CERT-TEST-123');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qr);

        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($wali);
        app(TenantContext::class)->setSchool($wali->school);

        $class = SchoolClass::where('name', 'X GP 1')->firstOrFail();
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        app(ReportCardService::class)->pullGradesAndGenerateForClass($class, $year);

        $rc = ReportCard::where('class_id', $class->id)->firstOrFail();

        $this->put(route('homeroom.rapor.update', $rc), [
            'extracurricular_name' => 'Robotika SMK',
            'extracurricular_predicate' => 'Sangat Baik',
            'extracurricular_notes' => 'Juara 2 LKS Kota',
            'achievement_title' => 'Juara 2 LKS Web Tech',
            'achievement_level' => 'Kota Bandung',
            'homeroom_notes' => 'Pertahankan prestasi.',
            'promotion_decision' => 'naik_kelas',
        ])->assertRedirect();

        $this->assertEquals('Robotika SMK', $rc->fresh()->extracurriculars[0]['name']);

        $this->post(route('homeroom.rapor.publish-all'), ['class_id' => $class->id])->assertRedirect();
        $this->assertNotNull($rc->fresh()->published_at);

        // Parent downloads child report card PDF
        $parent = User::where('email', 'ortu@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($parent);
        $this->get(route('parent.rapor.pdf', $rc))->assertOk();
    }

    public function test_face_verification_enrollment_and_mismatch_rejection(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        SchoolSetting::updateOrCreate(
            ['school_id' => $school->id, 'key' => 'face_recognition_enabled'],
            ['value' => '1']
        );

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa);
        app(TenantContext::class)->setSchool($school);

        $descriptor = array_fill(0, 64, 0.125);
        $this->post(route('student.attendance.checkin'), [
            'latitude' => $school->latitude,
            'longitude' => $school->longitude,
            'selfie' => UploadedFile::fake()->image('selfie.jpg', 320, 320),
            'face_descriptor' => json_encode($descriptor),
        ])->assertRedirect();

        $student = $siswa->student->fresh();
        $this->assertCount(64, $student->face_descriptor);

        // Orthogonal vector -> low cosine similarity -> must fail validation
        $orthogonal = array_merge(array_fill(0, 32, 1.0), array_fill(0, 32, -1.0));
        $score = app(FaceVerificationService::class)->verify($student, null, $orthogonal);
        $this->assertLessThan(70, $score);
    }

    public function test_admin_excel_imports_schedule_clone_principal_excel_backup_and_vokatrack_sso(): void
    {
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin);
        app(TenantContext::class)->setSchool($admin->school);

        // CSV/Excel student import
        $csvStudents = "nama,email,nis,nisn,kelas,no_hp_ortu\nBintang Kejora,bintang@siswa.vokalearn.id,26271099,0099887766,X GP 1,628123450099\n";
        $this->post(route('admin.users.students.import'), [
            'csv_file' => UploadedFile::fake()->createWithContent('students.csv', $csvStudents),
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('students', ['nisn' => '0099887766']);

        // CSV/Excel teacher import
        $csvTeachers = "nama,email,nip,role,bidang\nSurya Pratama,surya.guru@smkn2garut.vokalearn.id,199001012020011099,guru-mapel,Geologi Pertambangan\n";
        $this->post(route('admin.users.teachers.import'), [
            'teacher_file' => UploadedFile::fake()->createWithContent('teachers.csv', $csvTeachers),
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('teachers', ['nip' => '199001012020011099']);

        // Clone schedules to next academic year
        $activeYear = AcademicYear::where('is_active', true)->firstOrFail();
        $nextYear = AcademicYear::create([
            'school_id' => $admin->school_id,
            'name' => '2027/2028',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);
        $stats = app(AcademicPromotionService::class)->cloneScheduleStructure($activeYear, $nextYear);
        $this->assertGreaterThan(0, $stats['courses']);
        $this->assertGreaterThan(0, $stats['schedules']);

        // Principal Excel export
        $kepsek = User::where('email', 'kepsek@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($kepsek);
        $this->get(route('principal.export-excel'))->assertOk();

        // VokaTrack full master payload + SSO
        $token = config('vokalearn.vokatrack.api_token');
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/vokatrack/schools/{$admin->school->npsn}/master")
            ->assertOk()
            ->assertJsonStructure(['school', 'majors', 'classes', 'teachers', 'students']);

        $ssoToken = app(VokaTrackIntegrationService::class)->generateSsoToken($admin);
        $this->post('/logout');
        $this->get(route('sso.vokatrack', ['token' => $ssoToken]))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertEquals($admin->id, auth()->id());

        // DB backup command runs cleanly
        $this->artisan('db:backup')->assertSuccessful();

        // Learning material video embed helper
        $mat = LearningMaterial::create([
            'school_id' => $admin->school_id,
            'module_id' => LearningModule::firstOrFail()->id,
            'title' => 'Video Demo',
            'content_type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        $this->assertEquals('https://www.youtube.com/embed/dQw4w9WgXcQ', $mat->embedVideoUrl());
    }
}
