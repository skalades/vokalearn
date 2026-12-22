<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Certificate;
use App\Models\CourseClass;
use App\Models\LearningModule;
use App\Models\LearningObjective;
use App\Models\LibraryResource;
use App\Models\Major;
use App\Models\P5Project;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicMasterController extends Controller
{
    public function index(): View
    {
        return view('admin.academic.index', [
            'academicYears' => AcademicYear::chronologicalDesc()->get(),
            'majors' => Major::with('headTeacher.user')->withCount('classes')->get(),
            'classes' => SchoolClass::with(['major', 'homeroomTeacher.user'])->withCount('students')->orderBy('grade_level')->get(),
            'subjects' => Subject::with('major')->orderBy('category')->orderBy('grade_level')->get(),
            'objectives' => LearningObjective::with(['subject', 'parent'])->orderBy('subject_id')->orderBy('code')->get(),
            'teachers' => Teacher::with('user')->get(),
        ]);
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:ganjil,genap'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'report_release_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (AcademicYear::where('name', $data['name'])->where('semester', $data['semester'])->exists()) {
            return back()->with('error', "Tahun ajaran {$data['name']} ({$data['semester']}) sudah terdaftar.");
        }

        DB::transaction(function () use ($data, $request) {
            if ($request->boolean('is_active')) {
                AcademicYear::query()->lockForUpdate()->get();
                AcademicYear::query()->update(['is_active' => false]);
            }

            AcademicYear::create([
                'name' => $data['name'],
                'semester' => $data['semester'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'report_release_at' => $data['report_release_at'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);
        });

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function updateAcademicYear(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:ganjil,genap'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'report_release_at' => ['nullable', 'date'],
        ]);

        if (
            AcademicYear::where('name', $data['name'])
                ->where('semester', $data['semester'])
                ->where('id', '!=', $academicYear->id)
                ->exists()
        ) {
            return back()->with('error', "Tahun ajaran {$data['name']} ({$data['semester']}) sudah terdaftar.");
        }

        $academicYear->update([
            'name' => $data['name'],
            'semester' => $data['semester'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'report_release_at' => $data['report_release_at'] ?? null,
        ]);

        return back()->with('success', "Tahun ajaran {$academicYear->label} berhasil diperbarui.");
    }

    public function activateAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()->lockForUpdate()->get();
            AcademicYear::query()->update(['is_active' => false]);
            if (
                AcademicYear::where('name', $data['name'])
                    ->where('semester', $data['semester'])
                    ->where('id', '!=', $academicYear->id)
                    ->exists()
            ) {
                return back()->with('error', "Tahun ajaran {$data['name']} ({$data['semester']}) sudah terdaftar.");
            }

            $academicYear->update(['is_active' => true]);
        });

        return back()->with('success', "Tahun ajaran {$academicYear->label} diaktifkan.");
    }

    public function storeMajor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'program_duration_years' => ['required', 'in:3,4'],
            'head_teacher_id' => ['nullable', $this->tenantExists('teachers')],
        ]);

        if (Major::where('code', strtoupper(trim($data['code'])))->exists()) {
            return back()->with('error', "Kode jurusan {$data['code']} sudah digunakan.");
        }

        $data['code'] = strtoupper(trim($data['code']));
        Major::create($data);

        return back()->with('success', "Jurusan {$data['name']} ({$data['program_duration_years']} tahun) berhasil ditambahkan.");
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'major_id' => ['required', $this->tenantExists('majors')],
            'homeroom_teacher_id' => ['nullable', $this->tenantExists('teachers')],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'name' => ['required', 'string', 'max:60'],
        ]);

        if (SchoolClass::where('name', trim($data['name']))->exists()) {
            return back()->with('error', "Nama kelas {$data['name']} sudah terdaftar di sekolah ini.");
        }

        $major = Major::findOrFail($data['major_id']);
        if ((int) $data['grade_level'] === 13 && $major->program_duration_years !== 4) {
            return back()->with('error', "Tingkat XIII hanya tersedia untuk jurusan program 4 tahun ({$major->name} berdurasi 3 tahun).");
        }

        $data['name'] = trim($data['name']);
        SchoolClass::create($data);

        return back()->with('success', "Kelas {$data['name']} berhasil ditambahkan.");
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'major_id' => ['nullable', $this->tenantExists('majors')],
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'category' => ['required', 'in:umum,kejuruan'],
            'default_weekly_jp' => ['required', 'integer', 'min:1', 'max:24'],
            'kktp' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        if (Subject::where('code', $data['code'])->where('grade_level', $data['grade_level'])->exists()) {
            return back()->with('error', "Kode mata pelajaran {$data['code']} untuk tingkat {$data['grade_level']} sudah terdaftar.");
        }

        Subject::create($data);

        return back()->with('success', "Mata pelajaran {$data['name']} berhasil ditambahkan.");
    }

    public function storeObjective(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', $this->tenantExists('subjects')],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:CP,TP'],
            'parent_id' => ['nullable', $this->tenantExists('learning_objectives')],
        ]);

        if (($data['type'] ?? 'TP') === 'CP') {
            $data['parent_id'] = null;
        }

        LearningObjective::create($data);

        return back()->with('success', "{$data['type']} {$data['code']} berhasil ditambahkan.");
    }

    public function updateObjective(Request $request, LearningObjective $objective): RedirectResponse
    {
        $data = $request->validate([
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:CP,TP'],
            'parent_id' => ['nullable', $this->tenantExists('learning_objectives')],
        ]);

        if ((int) ($data['parent_id'] ?? 0) === (int) $objective->id || $data['type'] === 'CP') {
            $data['parent_id'] = null;
        }

        $objective->update($data);

        return back()->with('success', "{$objective->type} {$objective->code} diperbarui.");
    }

    public function destroyAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_active) {
            return back()->with('error', 'Tahun ajaran aktif tidak dapat dihapus.');
        }

        $hasHistory = StudentEnrollment::where('academic_year_id', $academicYear->id)->exists()
            || CourseClass::where('academic_year_id', $academicYear->id)->exists()
            || ReportCard::where('academic_year_id', $academicYear->id)->exists()
            || SubjectFinalGrade::where('academic_year_id', $academicYear->id)->exists()
            || P5Project::where('academic_year_id', $academicYear->id)->exists();

        if ($hasHistory) {
            return back()->with('error', 'Tahun ajaran arsip yang sudah memiliki histori kelas, pembelajaran, atau rapor tidak dapat dihapus demi menjaga keutuhan rekam akademik.');
        }

        $academicYear->delete();

        return back()->with('success', 'Tahun ajaran dihapus.');
    }

    public function updateMajor(Request $request, Major $major): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'program_duration_years' => ['required', 'in:3,4'],
            'head_teacher_id' => ['nullable', $this->tenantExists('teachers')],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        if (Major::where('code', $data['code'])->where('id', '!=', $major->id)->exists()) {
            return back()->with('error', "Kode jurusan {$data['code']} sudah digunakan.");
        }

        if ((int) $data['program_duration_years'] === 3 && $major->classes()->where('grade_level', 13)->exists()) {
            return back()->with('error', 'Durasi tidak dapat diubah ke 3 tahun karena masih terdapat kelas Tingkat XIII.');
        }

        $major->update($data);

        return back()->with('success', "Jurusan {$major->name} diperbarui.");
    }

    public function destroyMajor(Major $major): RedirectResponse
    {
        if (
            $major->classes()->exists()
            || Student::where('major_id', $major->id)->exists()
            || Subject::where('major_id', $major->id)->exists()
            || Certificate::where('major_id', $major->id)->exists()
            || LibraryResource::where('major_id', $major->id)->exists()
        ) {
            return back()->with('error', 'Jurusan masih memiliki rombongan belajar, siswa, mata pelajaran, bahan ajar, atau sertifikat.');
        }
        $major->delete();

        return back()->with('success', 'Jurusan dihapus.');
    }

    public function updateClass(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'homeroom_teacher_id' => ['nullable', $this->tenantExists('teachers')],
        ]);
        $data['name'] = trim($data['name']);
        if (SchoolClass::where('name', $data['name'])->where('id', '!=', $schoolClass->id)->exists()) {
            return back()->with('error', "Nama kelas {$data['name']} sudah digunakan.");
        }
        $schoolClass->update($data);

        return back()->with('success', "Kelas {$schoolClass->name} diperbarui.");
    }

    public function destroyClass(SchoolClass $schoolClass): RedirectResponse
    {
        if (
            $schoolClass->students()->exists()
            || StudentEnrollment::where('class_id', $schoolClass->id)->exists()
            || CourseClass::where('class_id', $schoolClass->id)->exists()
            || ReportCard::where('class_id', $schoolClass->id)->exists()
        ) {
            return back()->with('error', 'Kelas masih memiliki siswa aktif, pembagian mengajar, atau histori rapor dan tidak dapat dihapus.');
        }
        $schoolClass->delete();

        return back()->with('success', 'Kelas dihapus.');
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'default_weekly_jp' => ['required', 'integer', 'min:1', 'max:24'],
            'kktp' => ['required', 'integer', 'min:50', 'max:100'],
        ]);
        $subject->update($data);

        return back()->with('success', "Mapel {$subject->name} diperbarui.");
    }

    public function destroySubject(Subject $subject): RedirectResponse
    {
        if (
            CourseClass::where('subject_id', $subject->id)->exists()
            || QuestionBank::where('subject_id', $subject->id)->exists()
        ) {
            return back()->with('error', 'Mata pelajaran sudah memiliki kelas pembelajaran, histori nilai, atau bank soal sehingga tidak dapat dihapus.');
        }

        $subject->delete();

        return back()->with('success', 'Mata pelajaran dihapus.');
    }

    public function destroyObjective(LearningObjective $objective): RedirectResponse
    {
        if (
            LearningObjective::where('parent_id', $objective->id)->exists()
            || LearningModule::where('learning_objective_id', $objective->id)->exists()
            || Assignment::where('learning_objective_id', $objective->id)->exists()
            || QuestionBank::where('learning_objective_id', $objective->id)->exists()
            || RemedialRecord::where('learning_objective_id', $objective->id)->exists()
        ) {
            return back()->with('error', 'CP/TP sudah ditautkan ke modul, tugas, bank soal, atau turunan TP sehingga tidak dapat dihapus.');
        }

        $objective->delete();

        return back()->with('success', 'CP/TP dihapus.');
    }
}
