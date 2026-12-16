<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\CourseClass;
use App\Models\Major;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $activeYear = AcademicYear::where('is_active', true)->first();

        $stats = [
            'majors' => Major::count(),
            'classes' => SchoolClass::count(),
            'students' => Student::where('status', 'aktif')->count(),
            'teachers' => Teacher::count(),
            'subjects' => Subject::count(),
            'course_classes' => $activeYear ? CourseClass::where('academic_year_id', $activeYear->id)->count() : 0,
        ];

        $today = now()->toDateString();
        $todayQuery = fn () => SchoolAttendance::whereDate('attendance_date', $today);

        $attendanceBreakdown = [
            'hadir' => $todayQuery()->where('final_status', 'hadir_penuh')->count(),
            'terlambat' => $todayQuery()->where('final_status', 'terlambat')->count(),
            'pkl' => $todayQuery()->where('final_status', 'sedang_pkl')->count(),
            'izin_sakit' => $todayQuery()->whereIn('final_status', ['izin', 'sakit', 'dispen'])->count(),
            'bolos' => $todayQuery()->where('final_status', 'bolos_mapel')->count(),
            'alfa' => $todayQuery()->where('final_status', 'alfa')->count(),
        ];

        $todayPresent = $attendanceBreakdown['hadir'] + $attendanceBreakdown['terlambat'] + $attendanceBreakdown['pkl'];
        $todayBolos = $attendanceBreakdown['bolos'];
        $pendingLeavesCount = SchoolAttendance::where('approval_status', 'pending')->count();

        $majors = Major::withCount(['classes', 'students'])->orderBy('name')->get();
        $announcements = Announcement::latest('published_at')->limit(5)->get();

        return view('admin.dashboard', compact(
            'activeYear',
            'stats',
            'todayPresent',
            'todayBolos',
            'attendanceBreakdown',
            'pendingLeavesCount',
            'majors',
            'announcements'
        ));
    }
}
