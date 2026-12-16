<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\CourseClass;
use App\Models\SchoolAttendance;
use App\Models\Student;
use App\Services\AttendanceReconciliationService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SessionAttendanceController extends Controller
{
    public function storeSession(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $this->authorize('manage', $courseClass);
        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'topic' => ['required', 'string', 'max:200'],
        ]);

        $session = ClassSession::create([
            'course_class_id' => $courseClass->id,
            'session_date' => $data['session_date'],
            'start_time' => $data['start_time'] ?? now()->format('H:i'),
            'end_time' => $data['end_time'] ?? now()->addMinutes(90)->format('H:i'),
            'topic' => $data['topic'],
            'qr_token' => 'QR'.Str::upper(Str::random(8)),
            'qr_expires_at' => now()->addHours(3),
        ]);

        return redirect()->route('teacher.sessions.show', $session)
            ->with('success', "Sesi kelas dibuat. Token QR Dinamis: {$session->qr_token}");
    }

    public function show(ClassSession $session, QrCodeService $qr): View
    {
        $this->authorize('manage', $session->courseClass);
        $session->load(['courseClass.schoolClass', 'courseClass.subject', 'attendances']);

        $students = Student::with('user')
            ->where('current_class_id', $session->courseClass->class_id)
            ->where('status', 'aktif')
            ->get();

        $gateMap = SchoolAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereDate('attendance_date', $session->session_date->toDateString())
            ->get()
            ->keyBy('student_id');

        $classAttMap = $session->attendances->keyBy('student_id');
        $qrDataUri = $session->qr_token ? $qr->dataUri($session->qr_token, 150) : null;

        return view('teacher.sessions.show', compact('session', 'students', 'gateMap', 'classAttMap', 'qrDataUri'));
    }

    public function verify(Request $request, ClassSession $session, AttendanceReconciliationService $service): RedirectResponse
    {
        $this->authorize('manage', $session->courseClass);
        $data = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', 'in:hadir,dispen,sakit,izin,bolos_mapel'],
        ]);

        $service->verifySessionAttendance($session, $data['statuses'], auth()->id());

        return back()->with('success', 'Verifikasi kehadiran Lapis 2 tersimpan & direkonsiliasi dengan presensi gerbang.');
    }
}
