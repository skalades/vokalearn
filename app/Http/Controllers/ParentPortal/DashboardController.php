<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\DisciplineRecord;
use App\Models\P5Assessment;
use App\Models\ReportCard;
use App\Models\SchoolAttendance;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Services\ReportCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $children = auth()->user()->children()->with(['user', 'major', 'currentClass'])->get();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $childrenData = $children->map(function ($student) use ($activeYear) {
            $courseIds = $student->current_class_id
                ? CourseClass::where('class_id', $student->current_class_id)
                    ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                    ->pluck('id')
                : collect();

            $allAssignments = $courseIds->isNotEmpty()
                ? Assignment::with('module.courseClass.subject')
                    ->whereHas('module', fn ($q) => $q->whereIn('course_class_id', $courseIds)->where('is_published', true))
                    ->where('is_remedial', false)
                    ->orderBy('due_at')
                    ->get()
                : collect();

            $submittedIds = AssignmentSubmission::where('student_id', $student->id)
                ->whereIn('assignment_id', $allAssignments->pluck('id'))
                ->pluck('assignment_id')
                ->all();

            $unsubmittedAssignments = $allAssignments->reject(fn ($a) => in_array($a->id, $submittedIds, true))->values();
            $overdueAssignments = $unsubmittedAssignments->filter(fn ($a) => $a->isPastDue())->values();
            $upcomingAssignments = $unsubmittedAssignments->reject(fn ($a) => $a->isPastDue())->values();

            return [
                'student' => $student,
                'recent_attendances' => SchoolAttendance::where('student_id', $student->id)->latest('attendance_date')->limit(7)->get(),
                'grades' => SubjectFinalGrade::with('courseClass.subject')
                    ->where('student_id', $student->id)
                    ->where('status', 'locked')
                    ->get(),
                'discipline_points' => DisciplineRecord::where('student_id', $student->id)->sum('points'),
                'submissions' => AssignmentSubmission::with('assignment')->where('student_id', $student->id)->latest('submitted_at')->limit(5)->get(),
                'overdue_assignments' => $overdueAssignments,
                'upcoming_assignments' => $upcomingAssignments,
                'p5_assessments' => P5Assessment::with('project')
                    ->where('student_id', $student->id)
                    ->when($activeYear, fn ($q) => $q->whereHas('project', fn ($p) => $p->where('academic_year_id', $activeYear->id)))
                    ->get(),
                'report_cards' => ReportCard::with('academicYear')
                    ->where('student_id', $student->id)
                    ->released()
                    ->chronologicalDesc()
                    ->get(),
            ];
        });

        return view('parent.dashboard', compact('childrenData'));
    }

    public function downloadRapor(ReportCard $reportCard, ReportCardService $service)
    {
        $student = $reportCard->student;
        $reportCard->loadMissing('academicYear');
        if (! $student || (int) $student->parent_user_id !== (int) auth()->id() || ! $reportCard->isReleased()) {
            abort(403, 'Anda tidak berhak mengakses rapor ini.');
        }

        return $service->renderPdfResponse($reportCard, "Rapor-{$student->nisn}-{$reportCard->academicYear->semester}.pdf");
    }

    public function downloadP5Pdf(Request $request, Student $student)
    {
        if ((int) $student->parent_user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak berhak mengakses Rapor P5 siswa ini.');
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
}
