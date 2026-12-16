<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\ClassSchedule;
use App\Models\CourseClass;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\LearningObjective;
use App\Models\LessonSlot;
use App\Models\LibraryResource;
use App\Models\P5Project;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\AttendanceReconciliationService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GapAuditCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_parent_portal_shows_overdue_assignments_and_command_queues_deduped_wa(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $mod = $cc->modules()->firstOrFail();

        $overdue = Assignment::create([
            'school_id' => $school->id,
            'module_id' => $mod->id,
            'title' => 'Laporan Poligon Tertunggak',
            'type' => 'praktik',
            'due_at' => now()->subDay(),
            'allow_late' => true,
        ]);

        $parent = User::where('email', 'ortu@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Tunggakan Tugas')
            ->assertSee('Laporan Poligon Tertunggak');

        // Run command twice -> only 1 WA log per overdue assignment
        $this->artisan('assignments:notify-overdue')->assertSuccessful();
        $this->artisan('assignments:notify-overdue')->assertSuccessful();

        $this->assertEquals(
            1,
            WhatsappLog::withoutGlobalScopes()
                ->where('category', 'overdue_assignment_alert')
                ->where('message', 'like', "%[#TGS-{$overdue->id}]%")
                ->count()
        );

        $events = collect(app(Schedule::class)->events());
        $this->assertNotNull($events->first(fn ($e) => str_contains((string) $e->command, 'assignments:notify-overdue')));
    }

    public function test_rapor_excludes_draft_grades_supports_multi_ekskul_stores_pdf_and_erapor_xlsx(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $cc = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $year = AcademicYear::where('is_active', true)->firstOrFail();
        $class = SchoolClass::where('name', 'X GP 1')->firstOrFail();
        $student = Student::where('nisn', '0081234561')->firstOrFail();

        SubjectFinalGrade::updateOrCreate(
            ['course_class_id' => $cc->id, 'academic_year_id' => $year->id, 'student_id' => $student->id],
            ['school_id' => $school->id, 'numeric_score' => 88, 'competency_description' => 'Draft belum dikunci', 'status' => 'draft']
        );

        $raporService = app(ReportCardService::class);
        $raporService->pullGradesAndGenerateForClass($class, $year);
        $rc = ReportCard::where('student_id', $student->id)->firstOrFail();

        // Draft grade must NOT appear in grouped rapor grades until locked
        $grouped = $raporService->getGroupedGradesForReportCard($rc);
        $this->assertCount(0, $grouped['kejuruan']);

        // Lock grade -> now appears
        SubjectFinalGrade::where('course_class_id', $cc->id)->where('student_id', $student->id)->update(['status' => 'locked']);
        $groupedLocked = $raporService->getGroupedGradesForReportCard($rc);
        $this->assertCount(1, $groupedLocked['kejuruan']);

        // Multi extracurriculars & achievements + PDF path persisted
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($wali)
            ->put(route('homeroom.rapor.update', $rc), [
                'extracurriculars' => [
                    ['name' => 'Pramuka', 'predicate' => 'Sangat Baik', 'notes' => 'Aktif'],
                    ['name' => 'Geologi Club', 'predicate' => 'Baik', 'notes' => 'Disiplin'],
                ],
                'achievements' => [
                    ['title' => 'Juara 1 LKS', 'level' => 'Provinsi'],
                    ['title' => 'Olimpiade Kebumian', 'level' => 'Nasional'],
                ],
                'homeroom_notes' => 'Sangat baik.',
                'promotion_decision' => 'naik_kelas',
            ])
            ->assertRedirect();

        $freshRc = $rc->fresh();
        $this->assertCount(2, $freshRc->extracurriculars);
        $this->assertCount(2, $freshRc->achievements);

        $this->actingAs($wali)->get(route('homeroom.rapor.pdf', $freshRc))->assertOk();
        $this->assertNotNull($freshRc->fresh()->pdf_path);
        Storage::disk('local')->assertExists($freshRc->fresh()->pdf_path);
        Storage::disk('public')->assertMissing($freshRc->fresh()->pdf_path);

        // e-Rapor Excel & CSV + Template XLSX + Dapodik Parent Import
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin);
        $this->get(route('admin.users.erapor.export', ['format' => 'xlsx']))->assertOk();
        $this->get(route('admin.users.template', ['type' => 'students', 'format' => 'xlsx']))->assertOk();

        $csv = "nama,email,nis,nisn,kelas,no_hp_ortu,email_ortu,nama_ortu\nRaka Dapodik,raka@siswa.vokalearn.id,26278811,0088112233,X GP 1,628123456700,ortu.raka@vokalearn.id,Ibu Raka\n";
        $this->post(route('admin.users.students.import'), [
            'csv_file' => UploadedFile::fake()->createWithContent('dapodik.csv', $csv),
        ])->assertSessionHas('success');

        $importedStudent = Student::where('nisn', '0088112233')->firstOrFail();
        $this->assertNotNull($importedStudent->parent_user_id);
        $this->assertEquals('ortu.raka@vokalearn.id', $importedStudent->parentUser->email);
    }

    public function test_checkout_geofence_and_face_manual_override_and_revision_question_guard(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $service = app(AttendanceReconciliationService::class);
        $service->checkInGate($siswa->student, $school->latitude, $school->longitude);

        // Check-out outside geofence must fail
        $this->actingAs($siswa)
            ->post(route('student.attendance.checkout'), [
                'latitude' => -6.200000,
                'longitude' => 106.816666,
            ])
            ->assertSessionHasErrors('location');

        // Enable face recognition -> check-out without selfie/descriptor must fail
        SchoolSetting::updateOrCreate(['school_id' => $school->id, 'key' => 'face_recognition_enabled'], ['value' => '1']);
        $this->actingAs($siswa)
            ->post(route('student.attendance.checkout'), [
                'latitude' => $school->latitude,
                'longitude' => $school->longitude,
            ])
            ->assertSessionHasErrors('selfie');

        // Valid check-out with selfie & descriptor passes
        $descriptor = array_fill(0, 64, 0.125);
        $this->actingAs($siswa)
            ->post(route('student.attendance.checkout'), [
                'latitude' => $school->latitude,
                'longitude' => $school->longitude,
                'selfie' => UploadedFile::fake()->image('out.jpg', 240, 240),
                'face_descriptor' => json_encode($descriptor),
            ])
            ->assertSessionHas('success');

        // Homeroom manual attendance override + WA notifyParent
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($wali)
            ->post(route('homeroom.attendance.override', $siswa->student), [
                'attendance_date' => now()->toDateString(),
                'final_status' => 'izin',
                'reason' => 'Dispensasi lomba LKS',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.manual_overridden']);

        $this->actingAs($wali)
            ->post(route('homeroom.students.notify-parent', $siswa->student), [
                'message' => 'Mohon pantau kehadiran ananda.',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('whatsapp_logs', ['category' => 'homeroom_followup']);

        // Question marked 'revision' stays 'draft' after teacher edit (cannot self-approve)
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $topo = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $revQ = QuestionBank::create([
            'school_id' => $school->id,
            'subject_id' => $topo->id,
            'teacher_id' => $guru->teacher->id,
            'grade_level' => 10,
            'question_type' => 'pg',
            'question_text' => 'Soal revisi dari Kajur',
            'options' => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => ['value' => 'A'],
            'points' => 10,
            'review_status' => 'revision',
        ]);

        $this->actingAs($guru)
            ->put(route('teacher.question-bank.update', $revQ), [
                'subject_id' => $topo->id,
                'grade_level' => 10,
                'question_type' => 'pg',
                'question_text' => 'Soal sudah direvisi guru',
                'option_a' => 'Satu',
                'option_b' => 'Dua',
                'correct_answer' => 'A',
                'points' => 10,
            ])
            ->assertRedirect();

        $this->assertEquals('draft', $revQ->fresh()->review_status);
    }

    public function test_p5_coordinator_kajur_principal_crud_updates_and_student_library(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        // Guru Mapel acts as P5 coordinator: create, update, assess, pdf, delete
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $student = Student::where('nisn', '0081234561')->firstOrFail();
        $this->actingAs($guru);

        $this->post(route('homeroom.p5.store'), [
            'grade_level' => 10,
            'theme' => 'Kebekerjaan',
            'title' => 'Projek Eksplorasi Tambang',
            'dimensions' => 'Mandiri, Kreatif',
            'elements' => 'Pemahaman diri, Menghasilkan karya',
        ])->assertSessionHas('success');

        $project = P5Project::where('title', 'Projek Eksplorasi Tambang')->firstOrFail();
        $this->assertEquals(['Pemahaman diri', 'Menghasilkan karya'], $project->elements);

        $this->put(route('homeroom.p5.update', $project), [
            'theme' => 'Kebekerjaan',
            'title' => 'Projek Eksplorasi Tambang v2',
            'dimensions' => 'Mandiri, Kreatif',
            'elements' => 'Regulasi diri',
        ])->assertSessionHas('success');

        $this->post(route('homeroom.p5.assess', $project), [
            'student_id' => $student->id,
            'dimension_scores' => ['Mandiri' => 'SAB', 'Kreatif' => 'BSH'],
        ])->assertSessionHas('success');

        $this->get(route('homeroom.p5.pdf', $student))->assertOk();
        $this->delete(route('homeroom.p5.destroy', $project))->assertSessionHas('success');

        // Kajur & Principal upgraded dashboards
        $kajur = User::where('email', 'kajur@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($kajur)->get(route('kajur.dashboard'))->assertOk()->assertSee('Ketercapaian CP/TP');

        $kepsek = User::where('email', 'kepsek@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($kepsek)->get(route('principal.dashboard'))->assertOk()->assertSee('Rekap Presensi per Kelas');

        // Admin CP->TP parent_id & Schedule update
        $admin = User::where('email', 'admin@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($admin);
        $topo = Subject::where('code', 'GP-TOPO-10')->firstOrFail();
        $cp = LearningObjective::create([
            'school_id' => $school->id,
            'subject_id' => $topo->id,
            'grade_level' => 10,
            'code' => 'CP-TEST',
            'title' => 'CP Induk',
            'type' => 'CP',
        ]);
        $tp = LearningObjective::create([
            'school_id' => $school->id,
            'subject_id' => $topo->id,
            'grade_level' => 10,
            'code' => 'TP-TEST',
            'title' => 'TP Awal',
            'type' => 'TP',
        ]);
        $this->put(route('admin.academic.objectives.update', $tp), [
            'grade_level' => 10,
            'code' => 'TP-TEST-2',
            'title' => 'TP Terkait CP',
            'type' => 'TP',
            'parent_id' => $cp->id,
        ])->assertSessionHas('success');
        $this->assertEquals($cp->id, $tp->fresh()->parent_id);

        $sch = ClassSchedule::firstOrFail();
        $slot4 = LessonSlot::where('day_group', 'senin_kamis')->where('slot_number', 4)->firstOrFail();
        $slot5 = LessonSlot::where('day_group', 'senin_kamis')->where('slot_number', 5)->firstOrFail();
        $this->put(route('admin.schedules.update', $sch), [
            'day_of_week' => 4,
            'start_slot_id' => $slot4->id,
            'end_slot_id' => $slot5->id,
            'room_name' => 'Lab Survei Utama',
            'session_mode' => 'praktik',
        ])->assertSessionHas('success');
        $this->assertEquals('Lab Survei Utama', $sch->fresh()->room_name);

        // Teacher edit material & assignment
        $this->actingAs($guru);
        $mat = LearningMaterial::firstOrFail();
        $this->put(route('teacher.materials.update', $mat), [
            'title' => 'Materi Diperbarui',
            'content_type' => 'text',
            'body' => 'Konten baru',
        ])->assertSessionHas('success');
        $this->assertEquals('Materi Diperbarui', $mat->fresh()->title);

        $mod = LearningModule::firstOrFail();
        $assign = Assignment::create([
            'school_id' => $school->id,
            'module_id' => $mod->id,
            'title' => 'Tugas Lama',
            'type' => 'teori',
        ]);
        $this->put(route('teacher.assignments.update', $assign), [
            'title' => 'Tugas Baru',
            'type' => 'praktik',
            'rubric_criteria' => "K3\nKetepatan",
        ])->assertSessionHas('success');
        $this->assertEquals('Tugas Baru', $assign->fresh()->title);

        // Student E-Library search & grade_level filter
        LibraryResource::create([
            'school_id' => $school->id,
            'major_id' => $student->major_id,
            'grade_level' => 10,
            'uploaded_by' => $guru->id,
            'title' => 'Modul Theodolit Digital',
            'category' => 'modul_ajar',
        ]);
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $this->actingAs($siswa)
            ->get(route('student.courses.index', ['tab' => 'library', 'grade_level' => 10, 'lib_q' => 'Theodolit']))
            ->assertOk()
            ->assertSee('Modul Theodolit Digital');
    }
}
