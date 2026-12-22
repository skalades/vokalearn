<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Exports\CleanRaportWorkbookExport;
use App\Exports\EraporExport;
use App\Exports\UserImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\StudentsImport;
use App\Imports\TeachersImport;
use App\Models\AcademicYear;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\CourseClass;
use App\Models\DisciplineRecord;
use App\Models\ExamAttempt;
use App\Models\GatePass;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditService;
use App\Services\RaportLegerImportService;
use App\Services\SubjectGradeSheetImportService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $classFilter = $request->integer('class_id');
        $statusFilter = trim((string) $request->query('status', ''));
        $schoolId = app(TenantContext::class)->schoolId();

        return view('admin.users.index', [
            'staffUsers' => User::with('teacher')
                ->where('school_id', $schoolId)
                ->whereIn('role', ['guru-mapel', 'wali-kelas', 'kepala-jurusan', 'guru-piket', 'kepala-sekolah'])
                ->when($search !== '', fn ($q) => $q->where(fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
                ->latest()
                ->get(),
            'teachers' => Teacher::with('user')
                ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
                ->latest()
                ->get(),
            'students' => Student::with(['user', 'major', 'currentClass', 'parentUser'])
                ->when($classFilter, fn ($q) => $q->where('current_class_id', $classFilter))
                ->when($statusFilter === 'aktif', fn ($q) => $q->active())
                ->when($statusFilter === 'nonaktif', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('is_active', false)))
                ->when(in_array($statusFilter, ['lulus', 'pindah', 'keluar'], true), fn ($q) => $q->where('status', $statusFilter))
                ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                    $sq->where('nisn', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                }))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'classes' => SchoolClass::orderBy('grade_level')->orderBy('name')->get(),
            'majors' => Major::orderBy('name')->get(),
        ]);
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:guru-mapel,wali-kelas,kepala-jurusan,guru-piket,kepala-sekolah'],
            'phone_wa' => ['nullable', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:40'],
            'nuptk' => ['nullable', 'string', 'max:40'],
            'specialization' => ['nullable', 'string', 'max:120'],
        ]);

        $data['email'] = strtolower(trim($data['email']));
        if ($data['role'] !== 'kepala-sekolah' && ! empty($data['nip'])) {
            $nip = trim($data['nip']);
            if (Teacher::where('nip', $nip)->exists()) {
                return back()->withErrors(['nip' => "NIP {$nip} sudah terdaftar di sekolah ini."])->withInput();
            }
            $data['nip'] = $nip;
        }

        DB::transaction(function () use ($data) {
            $user = User::create([
                'school_id' => app(TenantContext::class)->schoolId(),
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'phone_wa' => $data['phone_wa'] ?? null,
            ]);

            if ($data['role'] !== 'kepala-sekolah') {
                Teacher::create([
                    'user_id' => $user->id,
                    'nip' => $data['nip'] ?? null,
                    'nuptk' => $data['nuptk'] ?? null,
                    'specialization' => $data['specialization'] ?? null,
                ]);
            }
        });

        return back()->with('success', "Akun {$data['name']} berhasil dibuat.");
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $school = app(TenantContext::class)->school();
        if ($school && Student::active()->count() >= $school->max_students) {
            return back()->with('error', "Kuota siswa aktif sekolah ({$school->max_students}) sudah penuh.");
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'nis' => ['required', 'string', 'max:30'],
            'nisn' => ['required', 'string', 'max:30', 'unique:students,nisn'],
            'class_id' => ['required', $this->tenantExists('classes')],
            'entry_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_email' => ['nullable', 'email'],
            'parent_phone_wa' => ['nullable', 'string', 'max:30'],
        ]);

        $data['email'] = strtolower(trim($data['email']));
        if (! empty($data['parent_email'])) {
            $data['parent_email'] = strtolower(trim($data['parent_email']));
        }

        $schoolId = app(TenantContext::class)->schoolId();
        $existingParent = null;
        if (! empty($data['parent_email'])) {
            $existingParent = User::withoutGlobalScopes()->where('email', $data['parent_email'])->first();
            if ($existingParent && ($existingParent->role !== 'orang-tua' || (int) $existingParent->school_id !== (int) $schoolId)) {
                return back()->withErrors([
                    'parent_email' => 'Email orang tua sudah digunakan oleh akun lain yang bukan orang tua di sekolah ini.',
                ])->withInput();
            }
        }

        $schoolClass = SchoolClass::findOrFail($data['class_id']);
        $activeYear = AcademicYear::where('is_active', true)->first();

        DB::transaction(function () use ($data, $schoolClass, $activeYear, $schoolId, $existingParent) {
            $parentId = null;

            if (! empty($data['parent_email'])) {
                if ($existingParent) {
                    $parentId = $existingParent->id;
                    if (! empty($data['parent_phone_wa']) && ! $existingParent->phone_wa) {
                        $existingParent->update(['phone_wa' => $data['parent_phone_wa']]);
                    }
                } else {
                    $parent = User::create([
                        'school_id' => $schoolId,
                        'name' => $data['parent_name'] ?: "Orang Tua {$data['name']}",
                        'email' => $data['parent_email'],
                        'password' => Hash::make($data['password']),
                        'role' => 'orang-tua',
                        'phone_wa' => $data['parent_phone_wa'] ?? null,
                    ]);
                    $parentId = $parent->id;
                }
            }

            $user = User::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'siswa',
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'major_id' => $schoolClass->major_id,
                'current_class_id' => $schoolClass->id,
                'parent_user_id' => $parentId,
                'nis' => $data['nis'],
                'nisn' => $data['nisn'],
                'entry_year' => $data['entry_year'],
                'status' => 'aktif',
                'parent_phone_wa' => $data['parent_phone_wa'] ?? null,
            ]);

            if ($activeYear) {
                StudentEnrollment::create([
                    'academic_year_id' => $activeYear->id,
                    'student_id' => $student->id,
                    'class_id' => $schoolClass->id,
                    'status' => 'aktif',
                ]);
            }
        });

        return back()->with('success', "Siswa {$data['name']} berhasil didaftarkan.");
    }

    /**
     * Import CSV/XLSX supporting VokaLearn & Dapodik export columns.
     * Expected columns (case-insensitive): nama, email, nis, nisn, kelas/rombel, no_hp_ortu
     */
    public function importStudentsCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        $schoolId = app(TenantContext::class)->schoolId();
        $activeYear = AcademicYear::where('is_active', true)->first();
        $import = new StudentsImport($schoolId, $activeYear);

        Excel::import($import, $request->file('csv_file'));

        $msg = "Import siswa selesai: {$import->imported} siswa berhasil masuk.";
        if ($import->errors) {
            $msg .= ' '.count($import->errors).' baris dilewati: '.implode(' | ', array_slice($import->errors, 0, 3));
        }

        return back()->with($import->imported > 0 ? 'success' : 'error', $msg);
    }

    public function importTeachers(Request $request): RedirectResponse
    {
        $request->validate([
            'teacher_file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        $schoolId = app(TenantContext::class)->schoolId();
        $import = new TeachersImport($schoolId);
        Excel::import($import, $request->file('teacher_file'));

        $msg = "Import guru selesai: {$import->imported} guru berhasil masuk.";
        if ($import->errors) {
            $msg .= ' '.count($import->errors).' baris dilewati: '.implode(' | ', array_slice($import->errors, 0, 3));
        }

        return back()->with($import->imported > 0 ? 'success' : 'error', $msg);
    }

    public function toggleUserStatus(User $user, AuditService $audit): RedirectResponse
    {
        if ((int) $user->school_id !== (int) app(TenantContext::class)->schoolId() || $user->id === auth()->id()) {
            abort(403);
        }

        $old = $user->is_active;
        $user->update(['is_active' => ! $user->is_active]);
        $audit->record(
            action: 'user.status_toggled',
            model: $user,
            oldValues: ['is_active' => $old],
            newValues: ['is_active' => $user->is_active],
            schoolId: $user->school_id
        );

        return back()->with('success', "Status akun {$user->name} diperbarui.");
    }

    public function updateStaff(Request $request, User $user): RedirectResponse
    {
        $schoolId = app(TenantContext::class)->schoolId();
        if ((int) $user->school_id !== (int) $schoolId || ! in_array($user->role, ['guru-mapel', 'wali-kelas', 'kepala-jurusan', 'guru-piket', 'kepala-sekolah'], true)) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:guru-mapel,wali-kelas,kepala-jurusan,guru-piket,kepala-sekolah'],
            'phone_wa' => ['nullable', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:40'],
            'nuptk' => ['nullable', 'string', 'max:40'],
            'specialization' => ['nullable', 'string', 'max:120'],
        ]);

        if ($data['role'] !== 'kepala-sekolah' && ! empty($data['nip'])) {
            $nip = trim($data['nip']);
            $existingTeacherId = $user->teacher?->id;
            if (Teacher::where('nip', $nip)->when($existingTeacherId, fn ($q) => $q->where('id', '!=', $existingTeacherId))->exists()) {
                return back()->withErrors(['nip' => "NIP {$nip} sudah digunakan oleh guru lain di sekolah ini."])->withInput();
            }
            $data['nip'] = $nip;
        }

        DB::transaction(function () use ($user, $data) {
            $user->update([
                'name' => $data['name'],
                'role' => $data['role'],
                'phone_wa' => $data['phone_wa'] ?? null,
            ]);

            if ($data['role'] !== 'kepala-sekolah') {
                Teacher::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'school_id' => $user->school_id,
                        'nip' => $data['nip'] ?? null,
                        'nuptk' => $data['nuptk'] ?? null,
                        'specialization' => $data['specialization'] ?? null,
                    ]
                );
            }
        });

        return back()->with('success', "Data akun {$data['name']} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        if ((int) $user->school_id !== (int) app(TenantContext::class)->schoolId() || $user->id === auth()->id()) {
            abort(403);
        }

        $data = $request->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $user->update(['password' => Hash::make($data['new_password'])]);
        $audit->record(
            action: 'user.password_reset',
            model: $user,
            newValues: ['reset_by' => auth()->id()],
            schoolId: $user->school_id
        );

        return back()->with('success', "Kata sandi akun {$user->name} berhasil direset.");
    }

    public function destroyUser(User $user, AuditService $audit): RedirectResponse
    {
        if ((int) $user->school_id !== (int) app(TenantContext::class)->schoolId() || $user->id === auth()->id() || $user->role === 'admin-sekolah') {
            abort(403);
        }

        $user->loadMissing(['student', 'teacher']);
        if ($user->student) {
            $hasStudentHistory = ReportCard::where('student_id', $user->student->id)->exists()
                || SubjectFinalGrade::where('student_id', $user->student->id)->exists()
                || Certificate::where('student_id', $user->student->id)->exists()
                || ExamAttempt::where('student_id', $user->student->id)->exists()
                || AssignmentSubmission::where('student_id', $user->student->id)->exists()
                || SchoolAttendance::where('student_id', $user->student->id)->exists();
            if ($hasStudentHistory) {
                return back()->with('error', 'Akun siswa memiliki histori presensi, tugas, ujian, nilai, rapor, atau sertifikat. Gunakan tombol Nonaktifkan agar arsip akademik tetap utuh.');
            }
        }

        if ($user->teacher) {
            $hasTeacherHistory = CourseClass::where('teacher_id', $user->teacher->id)->orWhere('co_teacher_id', $user->teacher->id)->exists()
                || SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->exists()
                || Major::where('head_teacher_id', $user->teacher->id)->exists()
                || QuestionBank::where('teacher_id', $user->teacher->id)->exists()
                || ReportCard::where('homeroom_teacher_id', $user->teacher->id)->exists();
            if ($hasTeacherHistory) {
                return back()->with('error', 'Akun guru terikat pada kelas mengajar, bank soal, jurusan, atau arsip rapor. Gunakan tombol Nonaktifkan agar arsip akademik tetap utuh.');
            }
        }

        if (
            GatePass::where('issued_by', $user->id)->exists()
            || DisciplineRecord::where('recorded_by', $user->id)->exists()
        ) {
            return back()->with('error', 'Akun ini tercatat sebagai penerbit izin piket/catatan BK. Gunakan tombol Nonaktifkan agar histori tetap utuh.');
        }

        $name = $user->name;
        $schoolId = $user->school_id;
        $audit->record(
            action: 'user.deleted',
            model: $user,
            oldValues: ['email' => $user->email, 'role' => $user->role],
            schoolId: $schoolId
        );
        $user->delete();

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }

    public function updateStudent(Request $request, Student $student): RedirectResponse
    {
        $schoolId = app(TenantContext::class)->schoolId();
        $school = $schoolId ? School::find($schoolId) : null;
        if (! $school || (int) $student->school_id !== (int) $school->id) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'class_id' => ['nullable', $this->tenantExists('classes')],
            'parent_phone_wa' => ['nullable', 'string', 'max:30'],
            'parent_email' => ['nullable', 'email'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:aktif,lulus,pindah,keluar'],
        ]);

        if ($data['status'] === 'aktif' && (! $student->user?->is_active || $student->status !== 'aktif') && $school && Student::active()->count() >= $school->max_students) {
            return back()->with('error', "Kuota siswa aktif sekolah ({$school->max_students}) sudah penuh.");
        }

        $existingParent = null;
        if (! empty($data['parent_email'])) {
            $data['parent_email'] = strtolower(trim($data['parent_email']));
            $existingParent = User::withoutGlobalScopes()->where('email', $data['parent_email'])->first();
            if ($existingParent && ($existingParent->role !== 'orang-tua' || (int) $existingParent->school_id !== (int) $school->id)) {
                return back()->withErrors([
                    'parent_email' => 'Email orang tua sudah digunakan oleh akun non-orang-tua atau sekolah lain.',
                ]);
            }
        }

        $schoolClass = ! empty($data['class_id']) ? SchoolClass::findOrFail($data['class_id']) : null;

        DB::transaction(function () use ($student, $data, $schoolClass, $school, $existingParent) {
            $parentId = $student->parent_user_id;
            if (! empty($data['parent_email'])) {
                if ($existingParent) {
                    $parentId = $existingParent->id;
                } else {
                    $parent = User::create([
                        'school_id' => $school->id,
                        'name' => $data['parent_name'] ?: "Orang Tua {$data['name']}",
                        'email' => $data['parent_email'],
                        'password' => Hash::make($student->nisn),
                        'role' => 'orang-tua',
                        'phone_wa' => $data['parent_phone_wa'] ?? null,
                    ]);
                    $parentId = $parent->id;
                }
            }

            if (in_array($data['status'], ['lulus', 'pindah', 'keluar'], true) && $student->current_class_id) {
                $activeYear = AcademicYear::where('is_active', true)->first();
                if ($activeYear) {
                    $enrStatus = $data['status'] === 'lulus' ? 'lulus' : 'mutasi';
                    StudentEnrollment::updateOrCreate(
                        ['academic_year_id' => $activeYear->id, 'student_id' => $student->id],
                        ['school_id' => $school->id, 'class_id' => $student->current_class_id, 'status' => $enrStatus, 'promoted_at' => now()]
                    );
                }
            }

            $student->user->update([
                'name' => $data['name'],
                'is_active' => in_array($data['status'], ['aktif', 'lulus'], true),
            ]);
            $student->update([
                'current_class_id' => in_array($data['status'], ['lulus', 'pindah', 'keluar'], true) ? null : ($schoolClass?->id ?? $student->current_class_id),
                'major_id' => $schoolClass?->major_id ?? $student->major_id,
                'parent_user_id' => $parentId,
                'parent_phone_wa' => $data['parent_phone_wa'] ?? null,
                'status' => $data['status'],
            ]);
        });

        return back()->with('success', "Data siswa {$data['name']} berhasil diperbarui.");
    }

    public function resetStudentFace(Student $student): RedirectResponse
    {
        if ((int) $student->school_id !== (int) app(TenantContext::class)->schoolId()) {
            abort(403);
        }

        $student->update(['face_descriptor' => null]);

        return back()->with('success', "Data biometrik wajah {$student->user->name} direset untuk enrollment ulang.");
    }

    public function downloadTemplate(Request $request, string $type): BinaryFileResponse|StreamedResponse
    {
        if (! in_array($type, ['students', 'teachers'], true)) {
            abort(404);
        }

        $format = strtolower((string) $request->query('format', 'csv'));
        if ($format === 'xlsx') {
            return Excel::download(
                new UserImportTemplateExport($type),
                "template-import-{$type}.xlsx",
                ExcelWriter::XLSX
            );
        }

        $export = new UserImportTemplateExport($type);
        $headers = $export->headings();
        $sample = $export->array()[0];

        return response()->streamDownload(function () use ($headers, $sample) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $sample);
            fclose($out);
        }, "template-import-{$type}.csv");
    }

    public function exportErapor(Request $request): BinaryFileResponse|StreamedResponse
    {
        $activeYear = AcademicYear::where('is_active', true)->first();
        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'xlsx') {
            return Excel::download(
                new EraporExport($activeYear),
                'ekspor-erapor-smk-'.now()->format('Ymd').'.xlsx',
                ExcelWriter::XLSX
            );
        }

        return response()->streamDownload(function () use ($activeYear) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['NISN', 'NIS', 'Nama Siswa', 'Rombel', 'Kode Mapel', 'Mata Pelajaran', 'Nilai Akhir', 'Deskripsi Capaian Kompetensi']);

            SubjectFinalGrade::with(['student.user', 'student.currentClass', 'courseClass.subject'])
                ->where('status', 'locked')
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->chunkById(200, function ($grades) use ($out) {
                    foreach ($grades as $g) {
                        $row = [
                            $g->student?->nisn,
                            $g->student?->nis,
                            $g->student?->user?->name,
                            $g->student?->currentClass?->name,
                            $g->courseClass?->subject?->code,
                            $g->courseClass?->subject?->name,
                            $g->numeric_score,
                            $g->competency_description,
                        ];
                        fputcsv($out, array_map(fn ($cell) => is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'{$cell}" : $cell, $row));
                    }
                });

            fclose($out);
        }, 'ekspor-erapor-smk-'.now()->format('Ymd').'.csv');
    }

    public function importRaportLeger(Request $request, RaportLegerImportService $importer): RedirectResponse
    {
        $data = $request->validate([
            'raport_file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
            'major_id' => ['nullable', $this->tenantExists('majors')],
        ]);

        $school = app(TenantContext::class)->school();
        if (! $school) {
            abort(403);
        }

        $major = ! empty($data['major_id']) ? Major::find($data['major_id']) : null;
        $stats = $importer->importToDatabase(
            filePath: $request->file('raport_file')->getRealPath(),
            school: $school,
            major: $major,
            actorId: auth()->id()
        );

        return back()->with(
            'success',
            "Leger rapor berhasil dibersihkan & diimpor: {$stats['students_created']} siswa baru, {$stats['students_updated']} diperbarui, {$stats['grades_imported']} nilai mapel, dan {$stats['report_cards_imported']} rapor semester."
        );
    }

    public function importSubjectGrades(
        Request $request,
        SubjectGradeSheetImportService $importer
    ): RedirectResponse {
        $request->validate([
            'grade_files' => ['required', 'array', 'min:1', 'max:30'],
            'grade_files.*' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ]);

        $school = app(TenantContext::class)->school();
        if (! $school) {
            abort(403);
        }

        $fileSpecs = [];
        foreach ($request->file('grade_files', []) as $uploaded) {
            $fileSpecs[] = [
                'path' => $uploaded->getRealPath(),
                'original_name' => $uploaded->getClientOriginalName(),
            ];
        }

        $stats = $importer->importFilesToDatabase($fileSpecs, $school, auth()->id());

        return back()->with(
            'success',
            "Impor {$stats['files_processed']} berkas selesai: {$stats['students_created']} siswa baru, {$stats['grades_imported']} nilai mapel, {$stats['report_cards_synced']} rapor, dan {$stats['ekskul_matched']} nilai ekskul."
        );
    }

    public function exportCleanLegerBackup(Request $request): BinaryFileResponse
    {
        $school = app(TenantContext::class)->school();
        if (! $school) {
            abort(403);
        }

        $majorId = $request->filled('major_id') ? Major::where('id', $request->integer('major_id'))->value('id') : null;
        $classId = $request->filled('class_id') ? SchoolClass::where('id', $request->integer('class_id'))->value('id') : null;

        return Excel::download(
            new CleanRaportWorkbookExport($school, $classId, $majorId),
            'backup-leger-rapor-bersih-'.now()->format('Ymd-His').'.xlsx',
            ExcelWriter::XLSX
        );
    }
}
