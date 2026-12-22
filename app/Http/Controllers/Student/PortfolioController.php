<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\CourseClass;
use App\Models\P5Assessment;
use App\Models\ReportCard;
use App\Models\StudentEnrollment;
use App\Models\StudentRevisionRequest;
use App\Models\SubjectFinalGrade;
use App\Services\CertificateService;
use App\Services\ReportCardService;
use App\Services\StudentAcademicHistoryService;
use App\Services\StudentRevisionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(StudentAcademicHistoryService $historyService): View
    {
        $student = auth()->user()->student()->with(['user', 'major', 'currentClass.homeroomTeacher.user'])->firstOrFail();

        $portfolios = AssignmentSubmission::with('assignment.module.courseClass.subject')
            ->where('student_id', $student->id)
            ->where('is_portfolio', true)
            ->latest('graded_at')
            ->get();

        $certificates = Certificate::with('major')
            ->where('student_id', $student->id)
            ->latest('issued_at')
            ->get();

        $reportCards = ReportCard::with(['academicYear', 'schoolClass'])
            ->where('student_id', $student->id)
            ->released()
            ->chronologicalDesc()
            ->get();

        $pklReport = ReportCard::where('student_id', $student->id)
            ->whereNotNull('pkl_summary')
            ->released()
            ->chronologicalDesc()
            ->first();

        $enrollments = StudentEnrollment::with(['academicYear', 'schoolClass.major'])
            ->where('student_id', $student->id)
            ->chronologicalDesc()
            ->get();

        $activeYear = AcademicYear::where('is_active', true)->first();
        $courses = collect();
        if ($student->current_class_id) {
            $courses = CourseClass::with(['subject', 'teacher.user'])
                ->where('class_id', $student->current_class_id)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get();
        }

        $finalGradesMap = SubjectFinalGrade::where('student_id', $student->id)
            ->where('status', 'locked')
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get()
            ->keyBy('course_class_id');

        $gradedPracticeSubmissions = AssignmentSubmission::with('assignment.module.courseClass.subject')
            ->where('student_id', $student->id)
            ->whereNotNull('final_score')
            ->whereHas('assignment', fn ($q) => $q->where('type', 'praktik'))
            ->latest('graded_at')
            ->get();

        $p5Assessments = P5Assessment::with('project')
            ->where('student_id', $student->id)
            ->when($activeYear, fn ($q) => $q->whereHas('project', fn ($p) => $p->where('academic_year_id', $activeYear->id)))
            ->get();

        $history = $historyService->buildStudentHistory($student, true);
        $biodataGroups = StudentRevisionService::BIODATA_GROUPS;
        $biodataFields = StudentRevisionService::BIODATA_FIELDS;
        $revisionService = app(StudentRevisionService::class);
        $biodataCurrentValues = [];
        foreach (array_keys($biodataFields) as $fieldKey) {
            $biodataCurrentValues[$fieldKey] = $revisionService->getCurrentBiodataValue($student, $fieldKey) ?? '';
        }

        $revisions = StudentRevisionRequest::with([
            'academicYear',
            'schoolClass',
            'subjectFinalGrade.courseClass.subject',
            'reviewer',
        ])
            ->where('student_id', $student->id)
            ->latest('id')
            ->get();

        $pendingBiodataMap = $revisions
            ->where('status', 'pending')
            ->where('request_type', 'biodata')
            ->keyBy('target_field')
            ->map(fn (StudentRevisionRequest $r) => $r->proposed_value)
            ->all();

        $pendingGradeMap = $revisions
            ->where('status', 'pending')
            ->where('request_type', 'grade')
            ->whereNotNull('subject_final_grade_id')
            ->keyBy('subject_final_grade_id')
            ->map(fn (StudentRevisionRequest $r) => $r->proposed_value)
            ->all();

        return view('student.portfolio', compact(
            'student',
            'activeYear',
            'courses',
            'finalGradesMap',
            'portfolios',
            'gradedPracticeSubmissions',
            'p5Assessments',
            'certificates',
            'reportCards',
            'pklReport',
            'enrollments',
            'history',
            'biodataGroups',
            'biodataFields',
            'biodataCurrentValues',
            'pendingBiodataMap',
            'pendingGradeMap',
            'revisions'
        ));
    }

    public function downloadRapor(ReportCard $reportCard, ReportCardService $service)
    {
        $student = auth()->user()->student;
        $reportCard->loadMissing('academicYear');
        if ((int) $reportCard->student_id !== (int) $student->id || ! $reportCard->isReleased()) {
            abort(403, 'Rapor belum dirilis.');
        }

        return $service->renderPdfResponse($reportCard, "Rapor-{$student->nisn}-{$reportCard->academicYear->semester}.pdf");
    }

    public function downloadCertificate(Certificate $certificate, CertificateService $certificates)
    {
        $student = auth()->user()->student;
        if ((int) $certificate->student_id !== (int) $student->id) {
            abort(403);
        }

        return $certificates->renderPdfResponse($certificate);
    }

    public function downloadP5Pdf(Request $request)
    {
        $student = auth()->user()->student()->with(['school', 'user', 'major', 'currentClass'])->firstOrFail();
        $activeYear = $request->filled('academic_year_id')
            ? (AcademicYear::find($request->integer('academic_year_id')) ?? AcademicYear::where('is_active', true)->firstOrFail())
            : AcademicYear::where('is_active', true)->firstOrFail();

        $assessments = P5Assessment::with('project')
            ->where('student_id', $student->id)
            ->whereHas('project', fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();

        $pdf = Pdf::loadView('pdf.rapor-p5', compact('student', 'activeYear', 'assessments'));

        return $pdf->download("Rapor-P5-{$student->nisn}.pdf");
    }

    public function togglePortfolio(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $student = auth()->user()->student;
        if (! $student || (int) $submission->student_id !== (int) $student->id) {
            abort(403);
        }

        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        if ($submission->final_score === null) {
            return back()->with('error', 'Hanya karya tugas yang sudah dinilai yang dapat ditampilkan di portofolio.');
        }

        $nextState = ! $submission->is_portfolio;
        $submission->update([
            'is_portfolio' => $nextState,
            'portfolio_title' => $nextState
                ? (trim((string) $request->input('portfolio_title', '')) ?: ($submission->portfolio_title ?: $submission->assignment?->title))
                : $submission->portfolio_title,
        ]);

        return back()->with('success', $nextState ? 'Karya berhasil ditambahkan ke Portofolio Digital.' : 'Karya dihapus dari etalase Portofolio Digital.');
    }
}
