<?php

namespace App\Http\Controllers\Piket;

use App\Http\Controllers\Controller;
use App\Models\DisciplineRecord;
use App\Models\GatePass;
use App\Models\SchoolAttendance;
use App\Models\Student;
use App\Services\AttendanceReconciliationService;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('piket.dashboard', [
            'students' => Student::with(['user', 'currentClass'])->where('status', 'aktif')->get(),
            'gatePasses' => GatePass::with(['student.user', 'student.currentClass', 'issuer'])->latest()->limit(20)->get(),
            'disciplineRecords' => DisciplineRecord::with(['student.user', 'student.currentClass', 'recorder'])->latest()->limit(30)->get(),
        ]);
    }

    public function storeGatePass(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', $this->tenantExists('students')],
            'type' => ['required', 'in:izin_keluar,pulang_awal'],
            'leave_time' => ['required', 'date_format:H:i'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $pass = GatePass::create([
            'student_id' => $data['student_id'],
            'issued_by' => auth()->id(),
            'pass_date' => now()->toDateString(),
            'leave_time' => $data['leave_time'],
            'return_time' => $data['return_time'] ?? null,
            'reason' => $data['reason'],
            'type' => $data['type'],
            'pass_code' => 'GP-'.Str::upper(Str::random(6)),
        ]);

        $audit->record('gate_pass.issued', $pass, newValues: $data, schoolId: $pass->school_id);

        return back()->with('success', "Surat izin gerbang diterbitkan (Kode: {$pass->pass_code}). Tersinkron ke Lapis 2.");
    }

    public function destroyGatePass(GatePass $gatePass, AuditService $audit): RedirectResponse
    {
        $audit->record('gate_pass.deleted', $gatePass, oldValues: ['pass_code' => $gatePass->pass_code], schoolId: $gatePass->school_id);
        $gatePass->delete();

        return back()->with('success', 'Data surat izin gerbang dihapus.');
    }

    public function recordLateArrival(Request $request, AttendanceReconciliationService $reconciliation, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', $this->tenantExists('students')],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'points' => ['nullable', 'integer', 'min:0', 'max:50'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $student = Student::with('school', 'user')->findOrFail($data['student_id']);
        if ($student->is_on_pkl) {
            return back()->with('error', "Siswa {$student->user->name} sedang menjalani periode PKL aktif.");
        }

        $tz = $student->school?->timezone ?: 'Asia/Jakarta';
        $today = now($tz);
        $dateStr = $today->toDateString();
        $nextDateStr = $today->copy()->addDay()->toDateString();
        $arrivalAt = ! empty($data['arrival_time'])
            ? $today->copy()->setTimeFromTimeString($data['arrival_time'])
            : $today;

        $attendance = SchoolAttendance::where('school_id', $student->school_id)
            ->where('student_id', $student->id)
            ->where('attendance_date', '>=', $dateStr)
            ->where('attendance_date', '<', $nextDateStr)
            ->first();

        if ($attendance && in_array($attendance->gate_status, ['izin', 'sakit'], true) && $attendance->approval_status === 'approved') {
            return back()->with('error', "Siswa {$student->user->name} sudah berstatus {$attendance->gate_status} yang disetujui hari ini.");
        }

        $payload = [
            'checkin_at' => $attendance?->checkin_at ?? $arrivalAt,
            'gate_status' => 'terlambat',
            'final_status' => 'terlambat',
        ];

        if ($attendance) {
            $attendance->update($payload);
        } else {
            $attendance = SchoolAttendance::create(array_merge($payload, [
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'attendance_date' => $dateStr,
            ]));
        }

        $points = (int) ($data['points'] ?? 5);
        if ($points > 0) {
            DisciplineRecord::firstOrCreate(
                [
                    'school_id' => $student->school_id,
                    'student_id' => $student->id,
                    'record_date' => $dateStr,
                    'category' => 'terlambat',
                ],
                [
                    'recorded_by' => auth()->id(),
                    'points' => $points,
                    'notes' => "Dicatat Piket gerbang ({$arrivalAt->format('H:i')}): {$data['notes']}",
                ]
            );
        }

        $reconciliation->reconcileDailyStatus($student, $today);
        $audit->record('attendance.piket_late_recorded', $attendance, newValues: $data, schoolId: $student->school_id);

        return back()->with('success', "Keterlambatan gerbang {$student->user->name} berhasil dicatat.");
    }

    public function storeDiscipline(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', $this->tenantExists('students')],
            'category' => ['required', 'in:terlambat,bolos_mapel,lainnya'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['required', 'string'],
            'counseling_action' => ['nullable', 'string'],
        ]);

        $record = DisciplineRecord::create([
            'student_id' => $data['student_id'],
            'recorded_by' => auth()->id(),
            'record_date' => now()->toDateString(),
            'category' => $data['category'],
            'points' => $data['points'],
            'notes' => $data['notes'],
            'counseling_action' => $data['counseling_action'] ?? null,
        ]);

        $audit->record('discipline.recorded', $record, newValues: $data, schoolId: $record->school_id);

        return back()->with('success', 'Catatan pelanggaran / pembinaan BK tersimpan.');
    }

    public function destroyDiscipline(DisciplineRecord $disciplineRecord, AuditService $audit): RedirectResponse
    {
        $audit->record('discipline.deleted', $disciplineRecord, oldValues: ['points' => $disciplineRecord->points, 'category' => $disciplineRecord->category], schoolId: $disciplineRecord->school_id);
        $disciplineRecord->delete();

        return back()->with('success', 'Catatan pelanggaran dihapus.');
    }

    public function summonLetterPdf(Student $student)
    {
        $student->load(['school', 'user', 'currentClass', 'major']);
        $records = DisciplineRecord::where('student_id', $student->id)->latest('record_date')->get();
        $totalPoints = $records->sum('points');

        $pdf = Pdf::loadView('pdf.parent-summon', compact('student', 'records', 'totalPoints'));

        return $pdf->download("Surat-Panggilan-BK-{$student->nisn}.pdf");
    }

    public function issueSummonLetterPdf(Student $student, AuditService $audit)
    {
        $updated = DisciplineRecord::where('student_id', $student->id)
            ->whereNull('parent_summon_issued_at')
            ->update(['parent_summon_issued_at' => now()]);

        $audit->record(
            action: 'discipline.summon_issued',
            model: $student,
            newValues: ['marked_records' => $updated],
            schoolId: $student->school_id
        );

        return $this->summonLetterPdf($student);
    }
}
