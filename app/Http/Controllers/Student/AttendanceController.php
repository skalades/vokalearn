<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassAttendance;
use App\Models\ClassSession;
use App\Models\SchoolAttendance;
use App\Services\AttendanceReconciliationService;
use App\Services\SchoolStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(): View
    {
        $student = auth()->user()->student()->with(['school', 'currentClass'])->firstOrFail();

        $todayAttendance = SchoolAttendance::where('student_id', $student->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        $history = SchoolAttendance::where('student_id', $student->id)
            ->latest('attendance_date')
            ->limit(20)
            ->get();

        $todaySessions = ClassSession::with(['courseClass.subject'])
            ->whereHas('courseClass', fn ($q) => $q->where('class_id', $student->current_class_id))
            ->whereDate('session_date', now()->toDateString())
            ->get();

        $sessionAttMap = ClassAttendance::where('student_id', $student->id)
            ->whereIn('class_session_id', $todaySessions->pluck('id'))
            ->get()
            ->keyBy('class_session_id');

        return view('student.attendance.index', compact('student', 'todayAttendance', 'history', 'todaySessions', 'sessionAttMap'));
    }

    public function checkIn(Request $request, AttendanceReconciliationService $service, SchoolStorageService $storage): RedirectResponse
    {
        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        $data = $request->validate([
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'selfie' => ['nullable', 'image', 'max:5120'],
            'face_descriptor' => ['nullable', 'string'],
        ]);

        $photoPath = $request->hasFile('selfie')
            ? $storage->storeFile($request->file('selfie'), $student->school_id, 'attendances')
            : null;

        $descriptor = null;
        if (! empty($data['face_descriptor'])) {
            $decoded = json_decode($data['face_descriptor'], true);
            if (is_array($decoded)) {
                $descriptor = $decoded;
            }
        }

        try {
            $service->checkInGate(
                student: $student,
                lat: isset($data['latitude']) ? (float) $data['latitude'] : null,
                lng: isset($data['longitude']) ? (float) $data['longitude'] : null,
                photoPath: $photoPath,
                faceDescriptor: $descriptor
            );
        } catch (\Throwable $e) {
            if ($photoPath) {
                $storage->deleteFile($photoPath);
            }

            throw $e;
        }

        return back()->with('success', 'Presensi masuk gerbang (Lapis 1) berhasil dicatat.');
    }

    public function checkOut(Request $request, AttendanceReconciliationService $service, SchoolStorageService $storage): RedirectResponse
    {
        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        $data = $request->validate([
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'selfie' => ['nullable', 'image', 'max:5120'],
            'face_descriptor' => ['nullable', 'string'],
        ]);

        $photoPath = $request->hasFile('selfie')
            ? $storage->storeFile($request->file('selfie'), $student->school_id, 'attendances')
            : null;

        $descriptor = null;
        if (! empty($data['face_descriptor'])) {
            $decoded = json_decode($data['face_descriptor'], true);
            if (is_array($decoded)) {
                $descriptor = $decoded;
            }
        }

        try {
            $service->checkOutGate(
                student: $student,
                lat: isset($data['latitude']) ? (float) $data['latitude'] : null,
                lng: isset($data['longitude']) ? (float) $data['longitude'] : null,
                photoPath: $photoPath,
                faceDescriptor: $descriptor
            );
        } catch (\Throwable $e) {
            if ($photoPath) {
                $storage->deleteFile($photoPath);
            }

            throw $e;
        }

        return back()->with('success', 'Presensi pulang (Lapis 1) berhasil dicatat.');
    }

    public function submitLeaveRequest(Request $request, SchoolStorageService $storage): RedirectResponse
    {
        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        $minDate = now()->subDays(3)->toDateString();
        $maxDate = now()->addDays(14)->toDateString();

        $data = $request->validate([
            'attendance_date' => ['required', 'date', "after_or_equal:{$minDate}", "before_or_equal:{$maxDate}"],
            'gate_status' => ['required', 'in:izin,sakit'],
            'request_reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $existing = SchoolAttendance::where('school_id', $student->school_id)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $data['attendance_date'])
            ->first();

        if ($existing && (
            $existing->checkin_at !== null
            || in_array($existing->approval_status, ['approved', 'rejected'], true)
            || in_array($existing->final_status, ['hadir_penuh', 'terlambat', 'bolos_mapel', 'sedang_pkl'], true)
        )) {
            return back()->with('error', 'Presensi pada tanggal tersebut sudah tercatat/final dan tidak dapat ditimpa pengajuan izin.');
        }

        $attachmentPath = $request->hasFile('attachment')
            ? $storage->storeFile($request->file('attachment'), $student->school_id, 'leave-requests')
            : null;

        if ($attachmentPath && $existing?->attachment_path) {
            $storage->deleteFile($existing->attachment_path);
        }

        $payload = [
            'gate_status' => $data['gate_status'],
            'final_status' => $data['gate_status'],
            'request_reason' => $data['request_reason'],
            'attachment_path' => $attachmentPath ?? $existing?->attachment_path,
            'approval_status' => 'pending',
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            SchoolAttendance::create(array_merge($payload, [
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'attendance_date' => $data['attendance_date'],
            ]));
        }

        return back()->with('success', 'Pengajuan izin/sakit dikirim dan menunggu persetujuan Wali Kelas.');
    }

    public function scanClassQr(Request $request, AttendanceReconciliationService $service): RedirectResponse
    {
        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        $data = $request->validate(['qr_token' => ['required', 'string']]);

        $session = ClassSession::with('courseClass')->where('qr_token', trim($data['qr_token']))->first();
        if (! $session || ! $session->isQrValid(trim($data['qr_token']))) {
            return back()->with('error', 'Token QR sesi kelas tidak valid atau sudah kedaluwarsa.');
        }

        if ((int) $session->courseClass->class_id !== (int) $student->current_class_id) {
            return back()->with('error', 'Sesi QR ini bukan untuk kelas Anda.');
        }

        $existingSessionAtt = ClassAttendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        if ($session->verified_by_teacher_at !== null && $existingSessionAtt && $existingSessionAtt->status === 'bolos_mapel') {
            return back()->with('error', 'Sesi kelas sudah diverifikasi oleh Guru Mapel. Hubungi guru pengampu untuk konfirmasi kehadiran.');
        }

        ClassAttendance::updateOrCreate(
            ['class_session_id' => $session->id, 'student_id' => $student->id],
            [
                'school_id' => $student->school_id,
                'status' => 'hadir',
                'is_gate_mismatch' => false,
                'checkin_method' => 'qr',
                'recorded_at' => now(),
            ]
        );

        $service->reconcileDailyStatus($student, $session->session_date);

        return back()->with('success', "Presensi sesi {$session->courseClass->subject->name} (Lapis 2) tercatat via QR.");
    }
}
