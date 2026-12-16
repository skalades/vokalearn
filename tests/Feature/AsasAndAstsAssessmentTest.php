<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use App\Services\ExamGradingService;
use App\Services\GradeCalculationService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsasAndAstsAssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_bulk_publish_asas_to_parallel_classes_generates_unique_or_shared_tokens_and_enforces_auth(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($guru);
        app(TenantContext::class)->setSchool($guru->school);

        $ccPrimary = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $approvedQ = QuestionBank::where('subject_id', $ccPrimary->subject_id)
            ->where('review_status', 'approved')
            ->firstOrFail();

        $parallelClass = SchoolClass::create([
            'school_id' => $ccPrimary->school_id,
            'major_id' => $ccPrimary->schoolClass->major_id,
            'grade_level' => $ccPrimary->schoolClass->grade_level,
            'name' => 'X GP 2',
        ]);

        $ccParallelOwned = CourseClass::create([
            'school_id' => $ccPrimary->school_id,
            'academic_year_id' => $ccPrimary->academic_year_id,
            'class_id' => $parallelClass->id,
            'subject_id' => $ccPrimary->subject_id,
            'teacher_id' => $guru->teacher->id,
            'weekly_jp' => 4,
            'is_active' => true,
        ]);

        $otherClass = SchoolClass::create([
            'school_id' => $ccPrimary->school_id,
            'major_id' => $ccPrimary->schoolClass->major_id,
            'grade_level' => $ccPrimary->schoolClass->grade_level,
            'name' => 'X GP 3',
        ]);

        $ccParallelOtherTeacher = CourseClass::create([
            'school_id' => $ccPrimary->school_id,
            'academic_year_id' => $ccPrimary->academic_year_id,
            'class_id' => $otherClass->id,
            'subject_id' => $ccPrimary->subject_id,
            'teacher_id' => $wali->teacher->id,
            'weekly_jp' => 4,
            'is_active' => true,
        ]);

        // 1. Default unique tokens across parallel classes
        $this->post(route('teacher.courses.exams.store', $ccPrimary), [
            'title' => 'ASAS Topografi Ganjil',
            'exam_type' => 'asas',
            'duration_minutes' => 90,
            'max_attempts' => 1,
            'parallel_course_class_ids' => [$ccParallelOwned->id],
            'question_ids' => [$approvedQ->id],
        ])->assertSessionHas('success');

        $exam1 = Exam::where('course_class_id', $ccPrimary->id)->where('title', 'ASAS Topografi Ganjil')->firstOrFail();
        $exam2 = Exam::where('course_class_id', $ccParallelOwned->id)->where('title', 'ASAS Topografi Ganjil')->firstOrFail();

        $this->assertEquals('asas', $exam1->exam_type);
        $this->assertEquals('asas', $exam2->exam_type);
        $this->assertFalse($exam1->is_makeup);
        $this->assertNotEquals($exam1->token, $exam2->token);

        // 2. Shared token across parallel classes
        $this->post(route('teacher.courses.exams.store', $ccPrimary), [
            'title' => 'ASTS Topografi Serentak',
            'exam_type' => 'asts',
            'duration_minutes' => 60,
            'max_attempts' => 1,
            'token' => 'asts10',
            'shared_token' => '1',
            'parallel_course_class_ids' => [$ccParallelOwned->id],
            'question_ids' => [$approvedQ->id],
        ])->assertSessionHas('success');

        $asts1 = Exam::where('course_class_id', $ccPrimary->id)->where('title', 'ASTS Topografi Serentak')->firstOrFail();
        $asts2 = Exam::where('course_class_id', $ccParallelOwned->id)->where('title', 'ASTS Topografi Serentak')->firstOrFail();
        $this->assertEquals('ASTS10', $asts1->token);
        $this->assertEquals('ASTS10', $asts2->token);

        // 3. Teacher cannot publish to parallel class taught by another teacher
        $this->post(route('teacher.courses.exams.store', $ccPrimary), [
            'title' => 'ASAS Ilegal Paralel',
            'exam_type' => 'asas',
            'duration_minutes' => 60,
            'max_attempts' => 1,
            'parallel_course_class_ids' => [$ccParallelOtherTeacher->id],
            'question_ids' => [$approvedQ->id],
        ])->assertForbidden();
    }

    public function test_grade_calculation_supports_asts_asas_remedial_kktp_cap_and_full_makeup_score(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($guru);
        app(TenantContext::class)->setSchool($guru->school);

        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $kktp = (float) $cc->subject->kktp; // 75

        $studentRegular = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail()->student;
        $studentMakeupUser = User::create([
            'school_id' => $cc->school_id,
            'name' => 'Siswa Susulan',
            'email' => 'susulan@smkn2garut.vokalearn.id',
            'password' => bcrypt('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $studentMakeup = Student::create([
            'school_id' => $cc->school_id,
            'user_id' => $studentMakeupUser->id,
            'major_id' => $cc->schoolClass->major_id,
            'current_class_id' => $cc->class_id,
            'nis' => '26279999',
            'nisn' => '0099998888',
            'entry_year' => 2026,
            'status' => 'aktif',
        ]);

        // Question with 10 points, answer A
        $q = QuestionBank::create([
            'school_id' => $cc->school_id,
            'subject_id' => $cc->subject_id,
            'teacher_id' => $guru->teacher->id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Uji ASAS Soal 1',
            'options' => ['A' => 'Benar', 'B' => 'Salah'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'approved',
        ]);

        $astsExam = Exam::create([
            'school_id' => $cc->school_id,
            'course_class_id' => $cc->id,
            'title' => 'ASTS Topografi',
            'exam_type' => 'asts',
            'token' => 'ASTS01',
            'duration_minutes' => 60,
            'is_published' => true,
        ]);

        $asasExam = Exam::create([
            'school_id' => $cc->school_id,
            'course_class_id' => $cc->id,
            'title' => 'ASAS Topografi',
            'exam_type' => 'asas',
            'token' => 'ASAS01',
            'duration_minutes' => 90,
            'is_published' => true,
        ]);
        ExamQuestion::create(['school_id' => $cc->school_id, 'exam_id' => $asasExam->id, 'question_bank_id' => $q->id, 'order_index' => 1]);

        $makeupAsasExam = Exam::create([
            'school_id' => $cc->school_id,
            'course_class_id' => $cc->id,
            'title' => 'ASAS Topografi (Susulan)',
            'exam_type' => 'asas',
            'is_makeup' => true,
            'token' => 'SUSUL1',
            'duration_minutes' => 90,
            'is_published' => true,
        ]);

        $remedialExam = Exam::create([
            'school_id' => $cc->school_id,
            'course_class_id' => $cc->id,
            'title' => 'Remedial ASAS Topografi',
            'exam_type' => 'remedial',
            'token' => 'REMED1',
            'duration_minutes' => 45,
            'is_published' => true,
        ]);
        ExamQuestion::create(['school_id' => $cc->school_id, 'exam_id' => $remedialExam->id, 'question_bank_id' => $q->id, 'order_index' => 1]);

        // Student A: ASTS = 80, ASAS = 0 (below KKTP -> triggers remedial)
        ExamAttempt::create([
            'school_id' => $cc->school_id,
            'exam_id' => $astsExam->id,
            'student_id' => $studentRegular->id,
            'question_order' => [$q->id],
            'started_at' => now()->subDays(10),
            'submitted_at' => now()->subDays(10),
            'answers' => [$q->id => 'A'],
            'score' => 80,
            'status' => 'graded',
        ]);

        $asasFailAttempt = ExamAttempt::create([
            'school_id' => $cc->school_id,
            'exam_id' => $asasExam->id,
            'student_id' => $studentRegular->id,
            'question_order' => [$q->id],
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now()->subMinutes(10),
            'answers' => [$q->id => 'B'],
            'status' => 'in_progress',
        ]);

        $grading = app(ExamGradingService::class);
        $grading->gradeAttempt($asasFailAttempt);

        $remRecord = RemedialRecord::where('course_class_id', $cc->id)
            ->where('student_id', $studentRegular->id)
            ->where('source_type', 'exam')
            ->where('source_id', $asasExam->id)
            ->firstOrFail();
        $this->assertEquals('perlu_remedial', $remRecord->status);

        // Link remedial exam & student scores 100 -> tuntas, but capped at KKTP (75)
        $remRecord->update(['remedial_exam_id' => $remedialExam->id, 'status' => 'sedang_remedial']);

        $remedialAttempt = ExamAttempt::create([
            'school_id' => $cc->school_id,
            'exam_id' => $remedialExam->id,
            'student_id' => $studentRegular->id,
            'question_order' => [$q->id],
            'started_at' => now()->subMinutes(10),
            'submitted_at' => now(),
            'answers' => [$q->id => 'A'],
            'status' => 'in_progress',
        ]);
        $grading->gradeAttempt($remedialAttempt);
        $this->assertEquals('tuntas', $remRecord->fresh()->status);

        // Student B: Makeup ASAS = 91 -> full score (not capped at KKTP)
        ExamAttempt::create([
            'school_id' => $cc->school_id,
            'exam_id' => $makeupAsasExam->id,
            'student_id' => $studentMakeup->id,
            'question_order' => [$q->id],
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now(),
            'answers' => [],
            'score' => 91,
            'status' => 'graded',
        ]);

        app(GradeCalculationService::class)->recalculateForCourseClass($cc);

        $gradeRegular = SubjectFinalGrade::where('course_class_id', $cc->id)
            ->where('student_id', $studentRegular->id)
            ->firstOrFail();
        $gradeMakeup = SubjectFinalGrade::where('course_class_id', $cc->id)
            ->where('student_id', $studentMakeup->id)
            ->firstOrFail();

        $this->assertEquals(80.0, $gradeRegular->pts_score);
        $this->assertEquals($kktp, $gradeRegular->pas_score);
        $this->assertEquals(91.0, $gradeMakeup->pas_score);
    }
}
