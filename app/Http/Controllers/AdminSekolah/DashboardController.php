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

        $todayStart = now()->toDateString();
        $tomorrowStart = now()->copy()->addDay()->toDateString();
        $attRow = SchoolAttendance::where('attendance_date', '>=', $todayStart)
            ->where('attendance_date', '<', $tomorrowStart)
            ->selectRaw("
                SUM(CASE WHEN final_status = 'hadir_penuh' THEN 1 ELSE 0 END) as hadir_cnt,
                SUM(CASE WHEN final_status = 'terlambat' THEN 1 ELSE 0 END) as terlambat_cnt,
                SUM(CASE WHEN final_status = 'sedang_pkl' THEN 1 ELSE 0 END) as pkl_cnt,
                SUM(CASE WHEN final_status IN ('izin', 'sakit', 'dispen') THEN 1 ELSE 0 END) as izin_sakit_cnt,
                SUM(CASE WHEN final_status = 'bolos_mapel' THEN 1 ELSE 0 END) as bolos_cnt,
                SUM(CASE WHEN final_status = 'alfa' THEN 1 ELSE 0 END) as alfa_cnt
            ")
            ->first();

        $attendanceBreakdown = [
            'hadir' => (int) ($attRow?->hadir_cnt ?? 0),
            'terlambat' => (int) ($attRow?->terlambat_cnt ?? 0),
            'pkl' => (int) ($attRow?->pkl_cnt ?? 0),
            'izin_sakit' => (int) ($attRow?->izin_sakit_cnt ?? 0),
            'bolos' => (int) ($attRow?->bolos_cnt ?? 0),
            'alfa' => (int) ($attRow?->alfa_cnt ?? 0),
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
