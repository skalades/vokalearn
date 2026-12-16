<?php

namespace Tests\Feature;

use App\Livewire\Student\ExamRunner;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\ClassSession;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\Major;
use App\Models\P5Assessment;
use App\Models\P5Project;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AttendanceReconciliationService;
use App\Services\ExamGradingService;
use App\Services\FaceVerificationService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class VokaLearnGapAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_object_level_authorization_blocks_idor_within_same_school(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        $ccTopo = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $ccMath = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'UMM-MTK-10'))->firstOrFail();

        // Wali Kelas teaches Math, NOT Pemetaan Topografi -> must get 403 on Topo CourseClass
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($wali)
            ->get(route('teacher.courses.show', $ccTopo))
            ->assertForbidden();

        // Guru Mapel (Herdi) teaches Pemetaan Topografi, NOT Math -> must get 403 on Math CourseClass
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($guru)
            ->post(route('teacher.courses.grades.lock', $ccMath))
            ->assertForbidden();

        // Student in XIII GP 1 cannot view or scan QR for X GP 1
        $student4th = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($student4th)
            ->get(route('student.courses.show', $ccTopo))
            ->assertForbidden();

        $session = ClassSession::where('course_class_id', $ccTopo->id)->firstOrFail();
        $this->actingAs($student4th)
            ->post(route('student.attendance.scan-qr'), ['qr_token' => $session->qr_token])
            ->assertSessionHas('error');

        // Homeroom teacher of X GP 1 cannot generate leger for XIII GP 1
        $xiiiClass = SchoolClass::where('name', 'XIII GP 1')->firstOrFail();
        $this->actingAs($wali)
            ->post(route('homeroom.rapor.generate'), ['class_id' => $xiiiClass->id])
            ->assertForbidden();

        // Kajur of GP cannot issue certificate for student in another major
        $kajur = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $otherMajor = Major::create(['school_id' => $school->id, 'code' => 'TMB', 'name' => 'Teknik Pertambangan', 'program_duration_years' => 3]);
        $otherClass = SchoolClass::create(['school_id' => $school->id, 'major_id' => $otherMajor->id, 'grade_level' => 12, 'name' => 'XII TMB 1']);
        $otherStudentUser = User::create(['school_id' => $school->id, 'name' => 'Siswa TMB', 'email' => 'siswatmb@smkn2garut.vokalearn.id', 'password' => Hash::make('password'), 'role' => 'siswa']);
        $otherStudent = Student::create(['school_id' => $school->id, 'user_id' => $otherStudentUser->id, 'major_id' => $otherMajor->id, 'current_class_id' => $otherClass->id, 'nis' => '24259999', 'nisn' => '0099881122', 'status' => 'aktif']);
        $this->actingAs($kajur)
            ->post(route('kajur.certificates.issue'), [
                'student_id' => $otherStudent->id,
                'title' => 'Sertifikat Ilegal',
                'predicate' => 'Kompeten',
            ])
            ->assertForbidden();
    }

    public function test_face_verification_rejects_client_spoof_and_zero_norm_descriptor(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        SchoolSetting::updateOrCreate(
            ['school_id' => $school->id, 'key' => 'face_recognition_enabled'],
            ['value' => '1']
        );

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa);
        app(TenantContext::class)->setSchool($school);

        // Passing face_match_score from client without descriptor or sidecar must fail validation
        $this->post(route('student.attendance.checkin'), [
            'latitude' => $school->latitude,
            'longitude' => $school->longitude,
            'selfie' => UploadedFile::fake()->image('selfie.jpg', 300, 300),
            'face_match_score' => 99,
        ])->assertSessionHasErrors('selfie');

        // Zero-norm descriptor returns 0.0
        $zeroScore = app(FaceVerificationService::class)->verify($siswa->student, null, array_fill(0, 64, 0.0));
        $this->assertEquals(0.0, $zeroScore);
    }

    public function test_sequential_module_enforces_materials_and_quiz_on_backend(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $ccTopo = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $modSequential = LearningModule::create([
            'school_id' => $school->id,
            'course_class_id' => $ccTopo->id,
            'title' => 'Bab 5: Pemetaan Digital Tambang',
            'order_index' => 5,
            'is_sequential' => true,
            'is_published' => true,
        ]);
        $mat5 = LearningMaterial::create([
            'school_id' => $school->id,
            'module_id' => $modSequential->id,
            'title' => 'Materi Pemodelan Kontur Digital',
            'content_type' => 'text',
            'body' => 'Konten',
        ]);
        $assign5 = Assignment::create([
            'school_id' => $school->id,
            'module_id' => $modSequential->id,
            'title' => 'Tugas Kontur Digital',
            'type' => 'teori',
        ]);

        // Attach a test quiz to Bab 4 (the module immediately preceding Bab 5)
        $mod4 = LearningModule::where('course_class_id', $ccTopo->id)->where('order_index', 4)->firstOrFail();
        $prevQuiz = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $ccTopo->id,
            'module_id' => $mod4->id,
            'title' => 'Kuis Prasyarat Bab 4',
            'exam_type' => 'kuis',
            'token' => 'PRASY4',
            'duration_minutes' => 15,
            'is_published' => true,
        ]);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa);

        // Bab 4 materials not completed yet -> backend blocks Bab 5 material & assignment
        $this->assertFalse($modSequential->isUnlockedFor($siswa->student));
        $this->post(route('student.materials.complete', $mat5))->assertSessionHas('error');
        $this->post(route('student.assignments.submit', $assign5), ['submission_text' => 'Bypass'])->assertSessionHas('error');

        // Complete all Bab 4 materials -> still locked because Bab 4 has published quiz not passed yet
        foreach ($mod4->materials as $m) {
            $this->post(route('student.materials.complete', $m))->assertSessionHas('success');
        }
        $this->assertFalse($modSequential->fresh()->isUnlockedFor($siswa->student));

        // Pass Bab 4 quiz -> Bab 5 unlocks
        ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $prevQuiz->id,
            'student_id' => $siswa->student->id,
            'question_order' => [],
            'started_at' => now()->subMinutes(5),
            'submitted_at' => now(),
            'answers' => [],
            'score' => 85,
            'status' => 'graded',
        ]);
        $this->assertTrue($modSequential->fresh()->isUnlockedFor($siswa->student));
        $this->post(route('student.materials.complete', $mat5))->assertSessionHas('success');
    }

    public function test_cbt_server_expiry_per_question_essay_grading_and_revision_question_block(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $ccTopo = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();

        // Revision question cannot be added to exam
        $revQuestion = QuestionBank::create([
            'school_id' => $school->id,
            'subject_id' => $ccTopo->subject_id,
            'teacher_id' => $guru->teacher->id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal butuh revisi',
            'options' => ['A' => '1', 'B' => '2'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'revision',
        ]);

        $this->actingAs($guru)
            ->post(route('teacher.courses.exams.store', $ccTopo), [
                'title' => 'Ujian Soal Revisi',
                'exam_type' => 'kuis',
                'duration_minutes' => 30,
                'max_attempts' => 1,
                'question_ids' => [$revQuestion->id],
            ])
            ->assertSessionHas('error');

        // Per-question essay grading + objective points
        $approvedPg = QuestionBank::where('subject_id', $ccTopo->subject_id)->where('question_type', 'pg')->firstOrFail();
        $essayQ = QuestionBank::create([
            'school_id' => $school->id,
            'subject_id' => $ccTopo->subject_id,
            'teacher_id' => $guru->teacher->id,
            'grade_level' => 10,
            'question_type' => 'esai',
            'question_text' => 'Jelaskan cara menentukan interval kontur!',
            'points' => 10,
            'review_status' => 'approved',
        ]);
        $examEssay = Exam::create([
            'school_id' => $school->id,
            'course_class_id' => $ccTopo->id,
            'title' => 'Ujian Campuran Esai',
            'exam_type' => 'pts',
            'token' => 'ESSAY1',
            'duration_minutes' => 30,
            'start_at' => now()->subMinute(),
            'end_at' => now()->addDay(),
            'max_attempts' => 1,
            'is_published' => true,
        ]);
        ExamQuestion::create(['school_id' => $school->id, 'exam_id' => $examEssay->id, 'question_bank_id' => $approvedPg->id, 'order_index' => 1]);
        ExamQuestion::create(['school_id' => $school->id, 'exam_id' => $examEssay->id, 'question_bank_id' => $essayQ->id, 'order_index' => 2]);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $attempt = ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $examEssay->id,
            'student_id' => $siswa->student->id,
            'question_order' => [$approvedPg->id, $essayQ->id],
            'started_at' => now()->subMinutes(5),
            'answers' => [$approvedPg->id => $approvedPg->correct_answer['value'], $essayQ->id => 'CI = 1/2000 x penyebut skala'],
            'status' => 'in_progress',
        ]);
        app(ExamGradingService::class)->gradeAttempt($attempt);

        $this->actingAs($guru)
            ->post(route('teacher.attempts.grade', $attempt), [
                'essay_scores' => [$essayQ->id => 8],
            ])
            ->assertRedirect();

        // 10 (PG) + 8 (Essay) out of 20 = 90.0
        $this->assertEquals(90.0, $attempt->fresh()->score);

        // Expired attempt auto-submits on mount in ExamRunner
        $expiredAttempt = ExamAttempt::create([
            'school_id' => $school->id,
            'exam_id' => $examEssay->id,
            'student_id' => $siswa->student->id,
            'question_order' => [$approvedPg->id],
            'started_at' => now()->subMinutes(90),
            'answers' => [$approvedPg->id => $approvedPg->correct_answer['value']],
            'status' => 'in_progress',
        ]);
        $this->actingAs($siswa);
        Livewire::test(ExamRunner::class, ['attempt' => $expiredAttempt]);
        $this->assertNotEquals('in_progress', $expiredAttempt->fresh()->status);
    }

    public function test_students_import_rejects_unknown_class_p5_per_dimension_report_dates_and_5day_school(): void
    {
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin);
        app(TenantContext::class)->setSchool($admin->school);

        // Unknown class must NOT fallback to first class
        $csvBad = "nama,email,nis,nisn,kelas,no_hp_ortu\nSiswa Salah Kelas,salah@siswa.vokalearn.id,99911,0099112233,KELAS TIDAK ADA,628111\n";
        $this->post(route('admin.users.students.import'), [
            'csv_file' => UploadedFile::fake()->createWithContent('bad.csv', $csvBad),
        ]);
        $this->assertDatabaseMissing('students', ['nisn' => '0099112233']);

        // P5 per-dimension assessment
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($wali);
        $project = P5Project::firstOrFail();
        $student = Student::where('nisn', '0081234561')->firstOrFail();

        $this->post(route('homeroom.p5.assess', $project), [
            'student_id' => $student->id,
            'dimension_scores' => [
                'Bernalar Kritis' => 'SAB',
                'Kreatif' => 'BSH',
                'Gotong Royong' => 'SB',
            ],
            'notes' => 'Kolaborasi baik.',
        ])->assertRedirect();

        $assessment = P5Assessment::where('p5_project_id', $project->id)->where('student_id', $student->id)->firstOrFail();
        $this->assertEquals('SAB', $assessment->dimension_scores['Bernalar Kritis']);
        $this->assertEquals('SB', $assessment->dimension_scores['Gotong Royong']);

        // ReportCardService filters attendance by AcademicYear start_date/end_date & doesn't fake extras
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $year->update(['start_date' => now()->subDays(10), 'end_date' => now()->addDays(10), 'report_release_at' => now()->subMinute()]);
        SchoolAttendance::create([
            'school_id' => $admin->school_id,
            'student_id' => $student->id,
            'attendance_date' => now()->subMonths(4)->toDateString(),
            'gate_status' => 'alfa',
            'final_status' => 'alfa',
        ]);

        $class = SchoolClass::where('name', 'X GP 1')->firstOrFail();
        app(ReportCardService::class)->pullGradesAndGenerateForClass($class, $year);
        $rc = ReportCard::where('academic_year_id', $year->id)->where('student_id', $student->id)->firstOrFail();
        $this->assertEquals(0, $rc->absent_days);
        $this->assertEquals([], $rc->extracurriculars);
        $this->assertTrue($rc->isReleased());

        // 5-day school skips Saturday in evaluateSchoolDaily
        SchoolSetting::updateOrCreate(['school_id' => $admin->school_id, 'key' => 'school_days'], ['value' => '5']);
        $saturday = Carbon::parse('2026-12-19'); // Saturday
        $this->assertEquals(0, app(AttendanceReconciliationService::class)->evaluateSchoolDaily($admin->school, $saturday));
    }

    public function test_teacher_can_set_regenerate_and_toggle_cbt_token_from_question_bank_and_course(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $ccTopo = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $approvedPg = QuestionBank::where('subject_id', $ccTopo->subject_id)->where('review_status', 'approved')->firstOrFail();

        // Create exam with custom alphanumeric token (including digits)
        $this->actingAs($guru)
            ->post(route('teacher.courses.exams.store', $ccTopo), [
                'title' => 'Ujian Token Kustom',
                'exam_type' => 'kuis',
                'duration_minutes' => 30,
                'max_attempts' => 1,
                'token' => 'geo202',
                'question_ids' => [$approvedPg->id],
            ])
            ->assertRedirect();

        $exam = Exam::where('title', 'Ujian Token Kustom')->firstOrFail();
        $this->assertEquals('GEO202', $exam->token);

        // Visible on Bank Soal & CBT page
        $this->actingAs($guru)
            ->get(route('teacher.question-bank.index'))
            ->assertOk()
            ->assertSee('Ujian Token Kustom')
            ->assertSee('GEO202');

        // Another teacher cannot change token -> 403
        $this->actingAs($wali)
            ->post(route('teacher.exams.token.update', $exam), ['token' => 'HACK01'])
            ->assertForbidden();

        // Update token to another alphanumeric value & student can start with it
        $this->actingAs($guru)
            ->post(route('teacher.exams.token.update', $exam), ['token' => 'topo99'])
            ->assertRedirect();
        $this->assertEquals('TOPO99', $exam->fresh()->token);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa)
            ->post(route('student.exams.start', $exam), ['token' => 'topo99'])
            ->assertRedirect();

        // Regenerate random 6-char token & toggle publish
        $this->actingAs($guru)
            ->post(route('teacher.exams.token.update', $exam), ['regenerate' => '1'])
            ->assertRedirect();
        $this->assertEquals(6, strlen($exam->fresh()->token));

        $this->actingAs($guru)
            ->post(route('teacher.exams.toggle', $exam))
            ->assertRedirect();
        $this->assertFalse($exam->fresh()->is_published);
    }

    public function test_question_bank_scopes_to_taught_subjects_and_supports_editing(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $topoSubject = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $mathSubject = Subject::where('code', 'UMM-MTK-10')->firstOrFail();

        // Create a question for Matematika Terapan (taught by wali, not Herdi)
        QuestionBank::create([
            'school_id' => $guru->school_id,
            'subject_id' => $mathSubject->id,
            'teacher_id' => $wali->teacher->id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal Matematika Rahasia',
            'options' => ['A' => '1', 'B' => '2'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'approved',
        ]);

        // Herdi only sees Pemetaan Topografi and not Matematika Terapan
        $this->actingAs($guru)
            ->get(route('teacher.question-bank.index'))
            ->assertOk()
            ->assertSee($topoSubject->name)
            ->assertDontSee($mathSubject->name)
            ->assertDontSee('Soal Matematika Rahasia')
            ->assertDontSee('@js(', false);

        // Herdi cannot create a question for a subject he does not teach
        $this->actingAs($guru)
            ->post(route('teacher.question-bank.store'), [
                'subject_id' => $mathSubject->id,
                'grade_level' => 10,
                'question_type' => 'pg',
                'question_text' => 'Ilegal lintas mapel',
                'option_a' => '1',
                'option_b' => '2',
                'correct_answer' => 'A',
                'points' => 10,
            ])
            ->assertForbidden();

        // Herdi can edit his own question
        $ownQuestion = QuestionBank::where('subject_id', $topoSubject->id)
            ->where('teacher_id', $guru->teacher->id)
            ->firstOrFail();

        $this->actingAs($guru)
            ->put(route('teacher.question-bank.update', $ownQuestion), [
                'subject_id' => $topoSubject->id,
                'grade_level' => 11,
                'question_type' => 'pg',
                'question_text' => 'Pertanyaan Topografi Terupdate',
                'option_a' => 'Kontur Rapat',
                'option_b' => 'Kontur Renggang',
                'correct_answer' => 'A',
                'points' => 15,
            ])
            ->assertRedirect();

        $fresh = $ownQuestion->fresh();
        $this->assertEquals('Pertanyaan Topografi Terupdate', $fresh->question_text);
        $this->assertEquals(11, $fresh->grade_level);
        $this->assertEquals(15.0, (float) $fresh->points);

        // Another teacher cannot edit Herdi's question -> 403
        $this->actingAs($wali)
            ->put(route('teacher.question-bank.update', $ownQuestion), [
                'subject_id' => $mathSubject->id,
                'grade_level' => 10,
                'question_type' => 'pg',
                'question_text' => 'Dibajak',
                'points' => 10,
            ])
            ->assertForbidden();

        // Teacher can save 5 options (A-E) and ExamRunner shuffles per attempt while rendering A-E
        $this->actingAs($guru)
            ->put(route('teacher.question-bank.update', $ownQuestion), [
                'subject_id' => $topoSubject->id,
                'grade_level' => 10,
                'question_type' => 'pg',
                'question_text' => 'Soal 5 Pilihan Geologi',
                'option_a' => 'Pilihan Satu',
                'option_b' => 'Pilihan Dua',
                'option_c' => 'Pilihan Tiga',
                'option_d' => 'Pilihan Empat',
                'option_e' => 'Pilihan Lima',
                'correct_answer' => 'E',
                'points' => 10,
            ])
            ->assertRedirect();

        $q5 = $ownQuestion->fresh();
        $this->assertCount(5, $q5->options);
        $this->assertEquals('Pilihan Lima', $q5->options['E']);
        $this->assertEquals('E', $q5->correct_answer['value']);

        $seededExam = Exam::where('token', 'TOPO01')->firstOrFail();
        $this->assertTrue((bool) $seededExam->shuffle_options);

        $singleExam = Exam::create([
            'school_id' => $guru->school_id,
            'course_class_id' => $seededExam->course_class_id,
            'title' => 'Ujian 5 Opsi Uji Acak',
            'exam_type' => 'kuis',
            'token' => 'FIVE05',
            'duration_minutes' => 30,
            'start_at' => now()->subMinute(),
            'end_at' => now()->addDay(),
            'shuffle_options' => true,
            'max_attempts' => 2,
            'is_published' => true,
        ]);
        ExamQuestion::create([
            'school_id' => $guru->school_id,
            'exam_id' => $singleExam->id,
            'question_bank_id' => $q5->id,
            'order_index' => 1,
        ]);

        $siswa1 = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa2 = User::where('email', 'siswa4th@smkn2garut.vokalearn.id')->firstOrFail();

        $attempt1 = ExamAttempt::create([
            'school_id' => $guru->school_id,
            'exam_id' => $singleExam->id,
            'student_id' => $siswa1->student->id,
            'question_order' => [$q5->id],
            'started_at' => now(),
            'answers' => [],
            'status' => 'in_progress',
        ]);
        $attempt2 = ExamAttempt::create([
            'school_id' => $guru->school_id,
            'exam_id' => $singleExam->id,
            'student_id' => $siswa2->student->id,
            'question_order' => [$q5->id],
            'started_at' => now(),
            'answers' => [],
            'status' => 'in_progress',
        ]);

        $this->actingAs($siswa1);
        $comp1 = Livewire::test(ExamRunner::class, ['attempt' => $attempt1]);
        $shuffled1 = $comp1->instance()->shuffledOptionsFor($q5);
        $this->assertCount(5, $shuffled1);
        $this->assertEqualsCanonicalizing(['A', 'B', 'C', 'D', 'E'], array_keys($shuffled1));
        $comp1->call('saveAnswer', $q5->id, 'E')->call('submitExam');
        $this->assertEquals(100.0, (float) $attempt1->fresh()->score);

        $this->actingAs($siswa2);
        $comp2 = Livewire::test(ExamRunner::class, ['attempt' => $attempt2]);
        $shuffled2 = $comp2->instance()->shuffledOptionsFor($q5);
        $this->assertCount(5, $shuffled2);
        $this->assertEqualsCanonicalizing(['A', 'B', 'C', 'D', 'E'], array_keys($shuffled2));
    }

    public function test_audit_consistency_fixes_kajur_draft_count_formative_split_pending_leave_and_tenant_fk_validation(): void
    {
        $school1 = School::where('npsn', '20209203')->firstOrFail();
        $school2 = School::where('npsn', '20219902')->firstOrFail();
        app(TenantContext::class)->setSchool($school1);

        // 1. Kajur dashboard counts 'draft' kejuruan questions
        $kajur = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $ccTopo = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        QuestionBank::create([
            'school_id' => $school1->id,
            'subject_id' => $ccTopo->subject_id,
            'teacher_id' => $guru->teacher->id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal Kejuruan Draft Menunggu Kajur',
            'options' => ['A' => 'Ya', 'B' => 'Tidak'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'draft',
        ]);

        $this->actingAs($kajur)
            ->get(route('kajur.dashboard'))
            ->assertOk()
            ->assertSee('1 soal menunggu persetujuan');

        // 2. Pending leave request is not overwritten to alfa by daily reconciliation
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $leaveDate = now()->addDays(5)->toDateString();
        $this->actingAs($siswa)
            ->post(route('student.attendance.leave'), [
                'attendance_date' => $leaveDate,
                'gate_status' => 'izin',
                'request_reason' => 'Keperluan keluarga mendesak',
            ])
            ->assertSessionHas('success');

        $reconciled = app(AttendanceReconciliationService::class)->reconcileDailyStatus($siswa->student, Carbon::parse($leaveDate));
        $this->assertEquals('izin', $reconciled->final_status);
        $this->assertEquals('pending', $reconciled->approval_status);

        // 3. Cross-tenant FK injection is rejected by tenantExists validation
        app(TenantContext::class)->clear();
        $otherMajor = Major::withoutGlobalScopes()->create([
            'school_id' => $school2->id,
            'code' => 'RPL2',
            'name' => 'Rekayasa Perangkat Lunak',
            'program_duration_years' => 3,
        ]);
        $admin1 = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();

        $this->actingAs($admin1)
            ->post(route('admin.academic.classes.store'), [
                'major_id' => $otherMajor->id,
                'grade_level' => 10,
                'name' => 'X Lintas Tenant',
            ])
            ->assertSessionHasErrors('major_id');
    }
}
