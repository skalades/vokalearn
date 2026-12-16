<?php

namespace App\Http\Controllers\Homeroom;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateClassReportCardsJob;
use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\P5Assessment;
use App\Models\P5Project;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Services\ReportCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RaporController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = auth()->user()->teacher;
        $academicYears = AcademicYear::orderByDesc('id')->get();
        $activeYear = $request->filled('academic_year_id')
            ? ($academicYears->firstWhere('id', $request->integer('academic_year_id')) ?? $academicYears->firstWhere('is_active', true))
            : $academicYears->firstWhere('is_active', true);

        $homeroomClasses = auth()->user()->role === 'admin-sekolah'
            ? SchoolClass::with('major')->get()
            : ($teacher ? SchoolClass::with('major')->where('homeroom_teacher_id', $teacher->id)->get() : collect());

        $schoolClass = $request->filled('class_id')
            ? ($homeroomClasses->firstWhere('id', $request->integer('class_id')) ?? $homeroomClasses->first())
            : $homeroomClasses->first();

        $courseClasses = $schoolClass && $activeYear
            ? CourseClass::with(['subject', 'teacher.user'])
                ->where('class_id', $schoolClass->id)
                ->where('academic_year_id', $activeYear->id)
                ->get()
            : collect();

        if ($courseClasses->isNotEmpty() && $activeYear) {
            $lockedCounts = SubjectFinalGrade::whereIn('course_class_id', $courseClasses->pluck('id'))
                ->where('academic_year_id', $activeYear->id)
                ->where('status', 'locked')
                ->selectRaw('course_class_id, COUNT(*) as cnt')
                ->groupBy('course_class_id')
                ->pluck('cnt', 'course_class_id');

            $courseClasses->each(function ($cc) use ($lockedCounts) {
                $cc->locked_count = (int) ($lockedCounts->get($cc->id) ?? 0);
            });
        }

        $reportCards = $schoolClass && $activeYear
            ? ReportCard::with('student.user')
                ->where('class_id', $schoolClass->id)
                ->where('academic_year_id', $activeYear->id)
                ->get()
            : collect();

        $p5Projects = $activeYear
            ? P5Project::with(['assessments.student.user', 'coordinator.user'])
                ->where('academic_year_id', $activeYear->id)
                ->when($schoolClass, fn ($q) => $q->where('grade_level', $schoolClass->grade_level))
                ->when(! $schoolClass && $teacher, fn ($q) => $q->where('coordinator_id', $teacher->id))
                ->get()
            : collect();

        $students = $schoolClass
            ? Student::with('user')->where('current_class_id', $schoolClass->id)->where('status', 'aktif')->get()
            : Student::with('user')->where('status', 'aktif')->orderBy('current_class_id')->get();

        return view('homeroom.rapor.index', compact('activeYear', 'academicYears', 'homeroomClasses', 'schoolClass', 'courseClasses', 'reportCards', 'p5Projects', 'students'));
    }

    public function generateLeger(Request $request, ReportCardService $service): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'academic_year_id' => ['nullable', $this->tenantExists('academic_years')],
        ]);

        $schoolClass = SchoolClass::with('major')->findOrFail($data['class_id']);
        $this->authorize('manageHomeroom', $schoolClass);
        $activeYear = ! empty($data['academic_year_id'])
            ? AcademicYear::findOrFail($data['academic_year_id'])
            : AcademicYear::where('is_active', true)->firstOrFail();

        $activeCount = Student::where('current_class_id', $schoolClass->id)->where('status', 'aktif')->count();
        if ($activeCount > 50) {
            GenerateClassReportCardsJob::dispatch($schoolClass->id, $activeYear->id, $schoolClass->school_id);

            return back()->with('success', "Penarikan leger & rapor {$activeCount} siswa dijadwalkan di antrean latar belakang.");
        }

        $count = $service->pullGradesAndGenerateForClass($schoolClass, $activeYear);

        return back()->with('success', "Leger & Rapor berhasil ditarik untuk {$count} siswa.");
    }

    public function update(Request $request, ReportCard $reportCard): RedirectResponse
    {
        $this->authorize('manageHomeroom', $reportCard->schoolClass);
        $data = $request->validate([
            'extracurriculars' => ['nullable', 'array'],
            'extracurriculars.*.name' => ['nullable', 'string', 'max:120'],
            'extracurriculars.*.predicate' => ['nullable', 'string', 'max:40'],
            'extracurriculars.*.notes' => ['nullable', 'string', 'max:255'],
            'achievements' => ['nullable', 'array'],
            'achievements.*.title' => ['nullable', 'string', 'max:180'],
            'achievements.*.level' => ['nullable', 'string', 'max:80'],
            'extracurricular_name' => ['nullable', 'string', 'max:120'],
            'extracurricular_predicate' => ['nullable', 'string', 'max:40'],
            'extracurricular_notes' => ['nullable', 'string', 'max:255'],
            'achievement_title' => ['nullable', 'string', 'max:180'],
            'achievement_level' => ['nullable', 'string', 'max:80'],
            'homeroom_notes' => ['nullable', 'string'],
            'promotion_decision' => ['required', 'in:naik_kelas,tinggal_kelas,lulus,lanjut_semester'],
        ]);

        if (array_key_exists('extracurriculars', $data)) {
            $extras = collect($data['extracurriculars'] ?? [])
                ->filter(fn ($row) => ! empty(trim((string) ($row['name'] ?? ''))))
                ->map(fn ($row) => [
                    'name' => trim((string) $row['name']),
                    'predicate' => trim((string) ($row['predicate'] ?? '')) ?: 'Baik',
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: '-',
                ])
                ->values()
                ->all();
        } else {
            $extras = $reportCard->extracurriculars ?? [];
            if (! empty($data['extracurricular_name'])) {
                $extras = [[
                    'name' => $data['extracurricular_name'],
                    'predicate' => $data['extracurricular_predicate'] ?: 'Baik',
                    'notes' => $data['extracurricular_notes'] ?: '-',
                ]];
            }
        }

        if (array_key_exists('achievements', $data)) {
            $achievements = collect($data['achievements'] ?? [])
                ->filter(fn ($row) => ! empty(trim((string) ($row['title'] ?? ''))))
                ->map(fn ($row) => [
                    'title' => trim((string) $row['title']),
                    'level' => trim((string) ($row['level'] ?? '')) ?: 'Sekolah',
                ])
                ->values()
                ->all();
        } else {
            $achievements = $reportCard->achievements ?? [];
            if (! empty($data['achievement_title'])) {
                $achievements = [[
                    'title' => $data['achievement_title'],
                    'level' => $data['achievement_level'] ?: 'Sekolah',
                ]];
            }
        }

        $reportCard->update([
            'extracurriculars' => $extras,
            'achievements' => $achievements,
            'homeroom_notes' => $data['homeroom_notes'],
            'promotion_decision' => $data['promotion_decision'],
        ]);

        return back()->with('success', "Data rapor {$reportCard->student->user->name} diperbarui.");
    }

    public function publish(ReportCard $reportCard): RedirectResponse
    {
        $this->authorize('manageHomeroom', $reportCard->schoolClass);
        $reportCard->update(['published_at' => now()]);

        return back()->with('success', "Rapor {$reportCard->student->user->name} dirilis ke siswa & orang tua.");
    }

    public function publishAll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'academic_year_id' => ['nullable', $this->tenantExists('academic_years')],
        ]);
        $schoolClass = SchoolClass::findOrFail($data['class_id']);
        $this->authorize('manageHomeroom', $schoolClass);
        $activeYear = ! empty($data['academic_year_id'])
            ? AcademicYear::findOrFail($data['academic_year_id'])
            : AcademicYear::where('is_active', true)->firstOrFail();

        $updated = ReportCard::where('class_id', $data['class_id'])
            ->where('academic_year_id', $activeYear->id)
            ->whereNull('published_at')
            ->update(['published_at' => now()]);

        return back()->with('success', "{$updated} rapor kelas berhasil dirilis serentak ke siswa & orang tua.");
    }

    public function downloadPdf(ReportCard $reportCard, ReportCardService $service)
    {
        $this->authorize('manageHomeroom', $reportCard->schoolClass);

        return $service->renderPdfResponse($reportCard);
    }

    public function storeP5Project(Request $request): RedirectResponse
    {
        $activeYear = AcademicYear::where('is_active', true)->firstOrFail();
        $data = $request->validate([
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'theme' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'dimensions' => ['required', 'string'],
            'elements' => ['nullable', 'string'],
        ]);

        $dims = array_values(array_filter(array_map('trim', explode(',', $data['dimensions']))));
        $elements = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) ($data['elements'] ?? '')) ?: [])));

        P5Project::create([
            'academic_year_id' => $activeYear->id,
            'grade_level' => $data['grade_level'],
            'theme' => $data['theme'],
            'title' => $data['title'],
            'dimensions' => $dims,
            'elements' => $elements ?: null,
            'coordinator_id' => auth()->user()->teacher?->id,
        ]);

        return back()->with('success', 'Projek P5 berhasil dibuat.');
    }

    public function updateP5Project(Request $request, P5Project $project): RedirectResponse
    {
        $this->authorizeP5Manage($project);
        $data = $request->validate([
            'theme' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:180'],
            'dimensions' => ['required', 'string'],
            'elements' => ['nullable', 'string'],
        ]);

        $dims = array_values(array_filter(array_map('trim', explode(',', $data['dimensions']))));
        $elements = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) ($data['elements'] ?? '')) ?: [])));

        $project->update([
            'theme' => $data['theme'],
            'title' => $data['title'],
            'dimensions' => $dims,
            'elements' => $elements ?: null,
        ]);

        return back()->with('success', 'Projek P5 berhasil diperbarui.');
    }

    public function destroyP5Project(P5Project $project): RedirectResponse
    {
        $this->authorizeP5Manage($project);
        $project->delete();

        return back()->with('success', 'Projek P5 berhasil dihapus.');
    }

    public function storeP5Assessment(Request $request, P5Project $project): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', $this->tenantExists('students')],
            'predicate' => ['nullable', 'in:MB,SB,BSH,SAB'],
            'dimension_scores' => ['nullable', 'array'],
            'dimension_scores.*' => ['required', 'in:MB,SB,BSH,SAB'],
            'notes' => ['nullable', 'string'],
        ]);

        $student = Student::with('currentClass')->findOrFail($data['student_id']);
        if (! $student->currentClass) {
            abort(403);
        }

        $isCoordinator = auth()->user()->teacher && (int) $project->coordinator_id === (int) auth()->user()->teacher->id;
        if (! $isCoordinator && auth()->user()->role !== 'admin-sekolah') {
            $this->authorize('manageHomeroom', $student->currentClass);
        }

        $dimScores = [];
        $rankMap = ['MB' => 1, 'SB' => 2, 'BSH' => 3, 'SAB' => 4];
        $reverseRank = [1 => 'MB', 2 => 'SB', 3 => 'BSH', 4 => 'SAB'];

        if (! empty($data['dimension_scores'])) {
            foreach ($project->dimensions as $dim) {
                $dimScores[$dim] = $data['dimension_scores'][$dim] ?? ($data['predicate'] ?? 'BSH');
            }
            $avgRank = (int) round(collect($dimScores)->map(fn ($p) => $rankMap[$p] ?? 3)->avg());
            $overallPredicate = $reverseRank[max(1, min(4, $avgRank))] ?? 'BSH';
        } else {
            $overallPredicate = $data['predicate'] ?? 'BSH';
            foreach ($project->dimensions as $dim) {
                $dimScores[$dim] = $overallPredicate;
            }
        }

        P5Assessment::updateOrCreate(
            ['p5_project_id' => $project->id, 'student_id' => $data['student_id']],
            [
                'school_id' => $project->school_id,
                'dimension_scores' => $dimScores,
                'predicate' => $overallPredicate,
                'notes' => $data['notes'] ?? null,
            ]
        );

        return back()->with('success', 'Capaian P5 per dimensi siswa tersimpan.');
    }

    public function downloadP5Pdf(Request $request, Student $student)
    {
        $user = auth()->user();
        if ((int) $student->school_id !== (int) $user->school_id) {
            abort(403);
        }

        if ($user->role !== 'admin-sekolah') {
            $student->loadMissing('currentClass');
            $isHomeroom = $student->currentClass && $user->can('manageHomeroom', $student->currentClass);
            $isCoordinator = $user->teacher && $student->currentClass && P5Project::where('coordinator_id', $user->teacher->id)
                ->where('grade_level', $student->currentClass->grade_level)
                ->exists();

            if (! $isHomeroom && ! $isCoordinator) {
                abort(403, 'Anda tidak berwenang mengunduh Rapor P5 siswa ini.');
            }
        }
        $activeYear = $request->filled('academic_year_id')
            ? (AcademicYear::find($request->integer('academic_year_id')) ?? AcademicYear::where('is_active', true)->firstOrFail())
            : AcademicYear::where('is_active', true)->firstOrFail();
        $student->load(['school', 'user', 'major', 'currentClass']);
        $assessments = P5Assessment::with('project')
            ->where('student_id', $student->id)
            ->whereHas('project', fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();

        $pdf = Pdf::loadView('pdf.rapor-p5', compact('student', 'activeYear', 'assessments'));

        return $pdf->download("Rapor-P5-{$student->nisn}.pdf");
    }

    protected function authorizeP5Manage(P5Project $project): void
    {
        $user = auth()->user();
        if ((int) $project->school_id !== (int) $user->school_id) {
            abort(403);
        }

        $isCoordinator = $user->teacher && (int) $project->coordinator_id === (int) $user->teacher->id;
        $isHomeroom = $user->teacher && $user->teacher->homeroomClasses()->where('grade_level', $project->grade_level)->exists();
        if (! $isCoordinator && ! $isHomeroom && $user->role !== 'admin-sekolah') {
            abort(403, 'Hanya koordinator projek, wali kelas tingkat terkait, atau admin sekolah yang dapat mengubah projek P5.');
        }
    }
}
