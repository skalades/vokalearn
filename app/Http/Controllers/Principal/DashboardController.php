<?php

namespace App\Http\Controllers\Principal;

use App\Exports\PrincipalExecutiveExport;
use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\ClassSession;
use App\Models\ExamAttempt;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\Major;
use App\Models\MaterialProgress;
use App\Models\RemedialRecord;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $activeStudents = Student::where('status', 'aktif')->count();
        $totalMaterials = LearningMaterial::count();
        $completedMaterials = MaterialProgress::whereNotNull('completed_at')->count();
        $possibleCompletions = max(1, $activeStudents * $totalMaterials);
        $materialActivityRate = $totalMaterials > 0
            ? min(100, round(($completedMaterials / $possibleCompletions) * 100, 1))
            : 0;

        $stats = [
            'students' => $activeStudents,
            'teachers' => Teacher::count(),
            'modules' => LearningModule::count(),
            'sessions' => ClassSession::count(),
            'avg_score' => round((float) (SubjectFinalGrade::avg('numeric_score') ?? 0), 2),
            'submissions_count' => AssignmentSubmission::count(),
            'cbt_attempts_count' => ExamAttempt::whereIn('status', ['submitted', 'graded'])->count(),
            'material_activity_rate' => $materialActivityRate,
        ];

        $today = now()->toDateString();
        $attendanceSummary = [
            'hadir' => SchoolAttendance::whereDate('attendance_date', $today)->whereIn('final_status', ['hadir_penuh', 'terlambat'])->count(),
            'bolos' => SchoolAttendance::whereDate('attendance_date', $today)->where('final_status', 'bolos_mapel')->count(),
            'pkl' => SchoolAttendance::whereDate('attendance_date', $today)->where('final_status', 'sedang_pkl')->count(),
            'alfa' => SchoolAttendance::whereDate('attendance_date', $today)->where('final_status', 'alfa')->count(),
        ];

        $todayAttByClass = SchoolAttendance::join('students', 'school_attendances.student_id', '=', 'students.id')
            ->where('students.status', 'aktif')
            ->whereDate('school_attendances.attendance_date', $today)
            ->selectRaw("students.current_class_id as class_id, SUM(CASE WHEN school_attendances.final_status IN ('hadir_penuh','terlambat','sedang_pkl') THEN 1 ELSE 0 END) as present_cnt, SUM(CASE WHEN school_attendances.final_status = 'bolos_mapel' THEN 1 ELSE 0 END) as bolos_cnt, SUM(CASE WHEN school_attendances.final_status = 'alfa' THEN 1 ELSE 0 END) as alfa_cnt")
            ->groupBy('students.current_class_id')
            ->get()
            ->keyBy('class_id');

        $classAttendanceRecap = SchoolClass::with('major')
            ->withCount(['students as active_students_count' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get()
            ->map(function (SchoolClass $class) use ($todayAttByClass) {
                $row = $todayAttByClass->get($class->id);

                return [
                    'name' => $class->name,
                    'major_code' => $class->major?->code ?? '-',
                    'total' => $class->active_students_count,
                    'present' => (int) ($row->present_cnt ?? 0),
                    'bolos' => (int) ($row->bolos_cnt ?? 0),
                    'alfa' => (int) ($row->alfa_cnt ?? 0),
                ];
            });

        $remedialCount = RemedialRecord::where('status', 'perlu_remedial')->count();
        $majors = Major::withCount(['classes', 'students'])->get();

        return view('principal.dashboard', compact('stats', 'attendanceSummary', 'majors', 'remedialCount', 'classAttendanceRecap'));
    }

    public function exportPdf()
    {
        $school = auth()->user()->school;
        $majors = Major::withCount(['classes', 'students'])->get();
        $avgScore = round((float) (SubjectFinalGrade::avg('numeric_score') ?? 0), 2);
        $totalStudents = Student::where('status', 'aktif')->count();
        $submissionsCount = AssignmentSubmission::count();
        $cbtCount = ExamAttempt::whereIn('status', ['submitted', 'graded'])->count();

        $pdf = Pdf::loadView('pdf.executive-report', compact('school', 'majors', 'avgScore', 'totalStudents', 'submissionsCount', 'cbtCount'));

        return $pdf->download('Laporan-Eksekutif-'.$school->npsn.'.pdf');
    }

    public function exportExcel()
    {
        $school = auth()->user()->school;

        return Excel::download(new PrincipalExecutiveExport($school), 'Laporan-Eksekutif-'.$school->npsn.'.xlsx');
    }
}
