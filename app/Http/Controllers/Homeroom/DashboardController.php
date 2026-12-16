<?php

namespace App\Http\Controllers\Homeroom;

use App\Http\Controllers\Controller;
use App\Models\ClassAttendance;
use App\Models\DisciplineRecord;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AttendanceReconciliationService;
use App\Services\AuditService;
use App\Services\WhatsappGatewayService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $teacher = auth()->user()->teacher;
        $homeroomClasses = $teacher
            ? SchoolClass::with('major')->where('homeroom_teacher_id', $teacher->id)->get()
            : collect();

        $selectedClass = $request->filled('class_id')
            ? ($homeroomClasses->firstWhere('id', $request->integer('class_id')) ?? $homeroomClasses->first())
            : $homeroomClasses->first();
        $today = $request->input('date', now()->toDateString());

        $students = $selectedClass
            ? Student::with('user')->where('current_class_id', $selectedClass->id)->where('status', 'aktif')->get()
            : collect();

        $studentIds = $students->pluck('id');

        $gateAttendances = SchoolAttendance::whereIn('student_id', $studentIds)
            ->whereDate('attendance_date', $today)
            ->get()
            ->keyBy('student_id');

        $pendingLeaves = SchoolAttendance::with('student.user')
            ->whereIn('student_id', $studentIds)
            ->where('approval_status', 'pending')
            ->latest('attendance_date')
            ->get();

        $mismatches = ClassAttendance::with(['student.user', 'session.courseClass.subject'])
            ->whereIn('student_id', $studentIds)
            ->where('is_gate_mismatch', true)
            ->whereHas('session', fn ($q) => $q->whereDate('session_date', $today))
            ->get();

        $sessionTimelines = ClassAttendance::with(['session.courseClass.subject'])
            ->whereIn('student_id', $studentIds)
            ->whereHas('session', fn ($q) => $q->whereDate('session_date', $today))
            ->get()
            ->groupBy('student_id');

        $disciplinePointsMap = DisciplineRecord::whereIn('student_id', $studentIds)
            ->selectRaw('student_id, SUM(points) as total_points')
            ->groupBy('student_id')
            ->pluck('total_points', 'student_id');

        return view('homeroom.dashboard', compact(
            'homeroomClasses',
            'selectedClass',
            'today',
            'students',
            'gateAttendances',
            'pendingLeaves',
            'mismatches',
            'sessionTimelines',
            'disciplinePointsMap'
        ));
    }

    public function overrideAttendance(
        Request $request,
        Student $student,
        AttendanceReconciliationService $service
    ): RedirectResponse {
        $studentClass = $student->currentClass;
        if (! $studentClass) {
            abort(403, 'Kelas siswa tidak ditemukan.');
        }
        $this->authorize('manageHomeroom', $studentClass);

        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'final_status' => ['required', 'in:hadir_penuh,terlambat,izin,sakit,alfa,sedang_pkl'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $service->overrideManualAttendance(
            student: $student,
            date: Carbon::parse($data['attendance_date']),
            status: $data['final_status'],
            reason: $data['reason'],
            actorId: auth()->id()
        );

        return back()->with('success', "Status kehadiran {$student->user->name} diperbarui dan dicatat ke Audit Log.");
    }

    public function notifyParent(
        Request $request,
        Student $student,
        WhatsappGatewayService $whatsapp,
        AuditService $audit
    ): RedirectResponse {
        $studentClass = $student->currentClass;
        if (! $studentClass) {
            abort(403, 'Kelas siswa tidak ditemukan.');
        }
        $this->authorize('manageHomeroom', $studentClass);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        if (! $student->parent_phone_wa) {
            return back()->with('error', "Nomor WhatsApp orang tua {$student->user->name} belum diisi.");
        }

        $whatsapp->queueMessage(
            schoolId: $student->school_id,
            phone: $student->parent_phone_wa,
            recipientName: "Orang Tua {$student->user->name}",
            category: 'homeroom_followup',
            message: "[VokaLearn - Wali Kelas] {$data['message']}"
        );

        $audit->record(
            action: 'homeroom.parent_notified',
            model: $student,
            newValues: ['message' => $data['message']],
            schoolId: $student->school_id
        );

        return back()->with('success', "Notifikasi WhatsApp dikirim ke orang tua {$student->user->name}.");
    }

    public function approveLeave(
        Request $request,
        SchoolAttendance $attendance,
        AttendanceReconciliationService $service,
        WhatsappGatewayService $whatsapp,
        AuditService $audit
    ): RedirectResponse {
        $studentClass = $attendance->student?->currentClass;
        if (! $studentClass) {
            abort(403, 'Kelas siswa tidak ditemukan.');
        }
        $this->authorize('manageHomeroom', $studentClass);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $oldStatus = $attendance->approval_status;

        $attendance->update([
            'approval_status' => $data['decision'],
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'final_status' => $data['decision'] === 'approved' ? $attendance->gate_status : 'alfa',
        ]);

        $service->reconcileDailyStatus($attendance->student, $attendance->attendance_date);

        $audit->record(
            action: 'attendance.leave_'.$data['decision'],
            model: $attendance,
            oldValues: ['approval_status' => $oldStatus],
            newValues: ['approval_status' => $data['decision'], 'final_status' => $attendance->final_status],
            schoolId: $attendance->school_id
        );

        if ($data['decision'] === 'rejected') {
            $whatsapp->queueMessage(
                schoolId: $attendance->school_id,
                phone: $attendance->student->parent_phone_wa,
                recipientName: "Orang Tua {$attendance->student->user->name}",
                category: 'leave_rejected',
                message: "[VokaLearn] Pengajuan {$attendance->gate_status} ananda {$attendance->student->user->name} pada {$attendance->attendance_date->format('d/m/Y')} ditolak Wali Kelas."
            );
        }

        return back()->with('success', 'Pengajuan izin/sakit berhasil diproses.');
    }
}
