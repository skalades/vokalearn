<?php

namespace App\Services;

use App\Models\AcademicHoliday;
use App\Models\AcademicYear;
use App\Models\ClassAttendance;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\DisciplineRecord;
use App\Models\GatePass;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceReconciliationService
{
    public function __construct(
        protected WhatsappGatewayService $whatsapp,
        protected AuditService $audit,
        protected FaceVerificationService $faceService
    ) {}

    public function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2 +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2);

        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    protected function validateGateGeofenceAndFace(
        Student $student,
        School $school,
        ?float $lat,
        ?float $lng,
        ?string $photoPath,
        ?float $faceScore,
        ?array $faceDescriptor
    ): ?float {
        if ($school->setting('geofence_enabled', '1') === '1' && $school->latitude && $school->longitude) {
            if ($lat === null || $lng === null) {
                throw ValidationException::withMessages([
                    'location' => 'Koordinat GPS wajib aktif untuk presensi gerbang sekolah.',
                ]);
            }
            $distance = $this->calculateHaversineDistance($school->latitude, $school->longitude, $lat, $lng);
            if ($distance > ($school->geofence_radius_meters ?: 150)) {
                throw ValidationException::withMessages([
                    'location' => 'Anda berada di luar radius area sekolah ('.round($distance).' m).',
                ]);
            }
        }

        $resolvedFaceScore = $this->faceService->verify($student, $photoPath, $faceDescriptor, $faceScore);
        if ($school->setting('face_recognition_enabled', '0') === '1') {
            if (! $photoPath && empty($faceDescriptor)) {
                throw ValidationException::withMessages([
                    'selfie' => 'Verifikasi wajah & foto selfie wajib dilakukan untuk presensi gerbang.',
                ]);
            }
            $minScore = (float) config('vokalearn.face_recognition.min_match_score', 70);
            if ($resolvedFaceScore === null || $resolvedFaceScore < $minScore) {
                throw ValidationException::withMessages([
                    'selfie' => 'Verifikasi wajah tidak cocok (skor '.($resolvedFaceScore ?? 0).'%). Silakan ulangi selfie.',
                ]);
            }
        }

        return $resolvedFaceScore;
    }

    public function checkInGate(
        Student $student,
        ?float $lat = null,
        ?float $lng = null,
        ?string $photoPath = null,
        ?float $faceScore = null,
        ?array $faceDescriptor = null
    ): SchoolAttendance {
        $school = $student->school;
        $today = Carbon::today($school->timezone ?: 'Asia/Jakarta');

        if ($student->is_on_pkl) {
            return $this->markOnPkl($student, $today);
        }

        $faceScore = $this->validateGateGeofenceAndFace($student, $school, $lat, $lng, $photoPath, $faceScore, $faceDescriptor);

        $now = Carbon::now($school->timezone ?: 'Asia/Jakarta');
        if ($school->setting('enforce_attendance_window', '0') === '1') {
            $checkinStart = (string) $school->setting('checkin_start', '06:00');
            if ($now->format('H:i') < $checkinStart) {
                throw ValidationException::withMessages([
                    'checkin' => "Presensi masuk baru dibuka mulai pukul {$checkinStart}.",
                ]);
            }
        }
        $lateCutoff = $school->setting('checkin_late', '07:15');
        $isLate = $now->format('H:i') > $lateCutoff;
        $gateStatus = $isLate ? 'terlambat' : 'hadir';

        $attendance = DB::transaction(function () use ($student, $today, $now, $lat, $lng, $photoPath, $faceScore, $gateStatus, $isLate) {
            Student::whereKey($student->id)->lockForUpdate()->first();

            $existing = $this->whereOnDate(
                SchoolAttendance::where('school_id', $student->school_id)->where('student_id', $student->id),
                'attendance_date',
                $today
            )->first();

            // Prevent accidental re-submission later in the morning from overwriting an earlier valid check-in
            if ($existing && $existing->checkin_at !== null) {
                if ($photoPath && $photoPath !== $existing->checkin_photo_path) {
                    app(SchoolStorageService::class)->deleteFile($photoPath);
                }

                return $existing;
            }

            $payload = [
                'checkin_at' => $now,
                'checkin_lat' => $lat,
                'checkin_lng' => $lng,
                'checkin_photo_path' => $photoPath,
                'face_match_score' => $faceScore,
                'gate_status' => $gateStatus,
                'final_status' => $isLate ? 'terlambat' : 'hadir_penuh',
            ];

            if ($existing) {
                $existing->update($payload);
                $att = $existing;
            } else {
                $att = SchoolAttendance::create(array_merge($payload, [
                    'school_id' => $student->school_id,
                    'student_id' => $student->id,
                    'attendance_date' => $today->toDateString(),
                ]));
            }

            if ($isLate) {
                DisciplineRecord::firstOrCreate(
                    [
                        'school_id' => $student->school_id,
                        'student_id' => $student->id,
                        'record_date' => $today->toDateString(),
                        'category' => 'terlambat',
                    ],
                    [
                        'recorded_by' => $student->user_id,
                        'points' => 5,
                        'notes' => "Terlambat check-in gerbang pukul {$now->format('H:i')}",
                    ]
                );
            }

            return $att;
        });

        return $this->reconcileDailyStatus($student, $today);
    }

    public function checkOutGate(
        Student $student,
        ?float $lat = null,
        ?float $lng = null,
        ?string $photoPath = null,
        ?array $faceDescriptor = null
    ): SchoolAttendance {
        $school = $student->school;
        $today = Carbon::today($school->timezone ?: 'Asia/Jakarta');
        $now = Carbon::now($school->timezone ?: 'Asia/Jakarta');

        $attendance = $this->whereOnDate(
            SchoolAttendance::where('school_id', $student->school_id)->where('student_id', $student->id),
            'attendance_date',
            $today
        )->first();

        if (! $attendance || ! $attendance->checkin_at) {
            throw ValidationException::withMessages([
                'checkin' => 'Anda belum melakukan check-in masuk hari ini.',
            ]);
        }

        if ($school->setting('enforce_attendance_window', '0') === '1') {
            $checkoutStart = (string) $school->setting('checkout_start', '15:00');
            $checkoutEnd = (string) $school->setting('checkout_end', '18:00');
            $nowHm = $now->format('H:i');
            if ($nowHm < $checkoutStart || $nowHm > $checkoutEnd) {
                throw ValidationException::withMessages([
                    'checkout' => "Presensi pulang hanya dapat dilakukan pukul {$checkoutStart}–{$checkoutEnd}.",
                ]);
            }
        }

        $this->validateGateGeofenceAndFace($student, $school, $lat, $lng, $photoPath, null, $faceDescriptor);

        if ($photoPath && $attendance->checkout_photo_path && $photoPath !== $attendance->checkout_photo_path) {
            app(SchoolStorageService::class)->deleteFile($attendance->checkout_photo_path);
        }

        $attendance->update([
            'checkout_at' => $now,
            'checkout_lat' => $lat,
            'checkout_lng' => $lng,
            'checkout_photo_path' => $photoPath ?? $attendance->checkout_photo_path,
        ]);

        return $this->reconcileDailyStatus($student, $today);
    }

    public function overrideManualAttendance(
        Student $student,
        Carbon $date,
        string $status,
        string $reason,
        int $actorId
    ): SchoolAttendance {
        $dateStr = $date->toDateString();
        $attendance = $this->whereOnDate(
            SchoolAttendance::where('school_id', $student->school_id)->where('student_id', $student->id),
            'attendance_date',
            $date
        )->first();

        $oldValues = $attendance ? $attendance->only(['gate_status', 'final_status', 'approval_status']) : null;

        $gateStatus = match ($status) {
            'hadir_penuh' => 'hadir',
            'terlambat' => 'terlambat',
            'izin' => 'izin',
            'sakit' => 'sakit',
            'sedang_pkl' => 'sedang_pkl',
            default => 'alfa',
        };

        $isPresentOverride = in_array($status, ['hadir_penuh', 'terlambat'], true);
        $payload = [
            'gate_status' => $gateStatus,
            'final_status' => $status,
            'approval_status' => in_array($status, ['izin', 'sakit'], true) ? 'approved' : null,
            'approved_by' => $actorId,
            'approved_at' => now(),
            'request_reason' => $reason,
            'checkin_at' => $isPresentOverride ? ($attendance?->checkin_at ?? $date->copy()->setTime(7, 0)) : null,
            'checkout_at' => $isPresentOverride ? ($attendance?->checkout_at ?? $date->copy()->setTime(15, 0)) : null,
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

        $this->audit->record(
            action: 'attendance.manual_overridden',
            model: $attendance,
            oldValues: $oldValues,
            newValues: ['gate_status' => $gateStatus, 'final_status' => $status, 'reason' => $reason],
            schoolId: $student->school_id
        );

        return $attendance->fresh();
    }

    /**
     * Lapis 2 verification by subject teacher (or 1-click confirm all + exceptions).
     *
     * @param  array<int, string>  $studentStatuses  Map of [student_id => 'hadir'|'dispen'|'sakit'|'izin'|'bolos_mapel']
     */
    public function verifySessionAttendance(ClassSession $session, array $studentStatuses, int $verifierUserId): void
    {
        $session->loadMissing('courseClass');
        $classId = (int) $session->courseClass->class_id;
        $allowedStudentIds = Student::where('school_id', $session->school_id)
            ->where('current_class_id', $classId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach (array_keys($studentStatuses) as $studentId) {
            if (! in_array((int) $studentId, $allowedStudentIds, true)) {
                abort(403, 'Siswa tidak terdaftar pada kelas sesi ini.');
            }
        }

        DB::transaction(function () use ($session, $studentStatuses, $verifierUserId) {
            $sessionDate = $session->session_date->toDateString();
            $submittedIds = array_map('intval', array_keys($studentStatuses));

            $studentsMap = Student::with(['user', 'currentClass.homeroomTeacher.user'])
                ->whereIn('id', $submittedIds)
                ->get()
                ->keyBy('id');

            $gatePassStudentIds = $this->whereOnDate(
                GatePass::where('school_id', $session->school_id)->whereIn('student_id', $submittedIds),
                'pass_date',
                $session->session_date
            )
                ->pluck('student_id')
                ->flip();

            $gateAttMap = $this->whereOnDate(
                SchoolAttendance::where('school_id', $session->school_id)->whereIn('student_id', $submittedIds),
                'attendance_date',
                $session->session_date
            )
                ->get()
                ->keyBy('student_id');

            foreach ($studentStatuses as $studentId => $status) {
                $student = $studentsMap->get((int) $studentId);
                if (! $student) {
                    continue;
                }

                // Sync active GatePass -> auto dispen so student is never falsely flagged bolos
                $hasGatePass = $gatePassStudentIds->has($student->id);

                if ($hasGatePass && $status === 'bolos_mapel') {
                    $status = 'dispen';
                }

                $gateAtt = $gateAttMap->get($student->id);

                $isGatePresent = $gateAtt && in_array($gateAtt->gate_status, ['hadir', 'terlambat'], true);
                $isMismatch = $isGatePresent && $status === 'bolos_mapel';

                ClassAttendance::updateOrCreate(
                    [
                        'class_session_id' => $session->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'school_id' => $session->school_id,
                        'status' => $status,
                        'is_gate_mismatch' => $isMismatch,
                        'checkin_method' => 'guru',
                        'recorded_at' => now(),
                    ]
                );

                if ($isMismatch) {
                    $this->handleGateMismatch($student, $session);
                }

                $this->reconcileDailyStatus($student, $session->session_date);
            }

            $session->update([
                'verified_by_teacher_at' => now(),
                'verified_by' => $verifierUserId,
            ]);

            $this->audit->record(
                action: 'attendance.session_verified',
                model: $session,
                newValues: ['counts' => array_count_values($studentStatuses)],
                schoolId: $session->school_id
            );
        });
    }

    protected function handleGateMismatch(Student $student, ClassSession $session): void
    {
        $subjectName = $session->courseClass?->subject?->name ?? 'Mata Pelajaran';
        $dateStr = $session->session_date->format('d/m/Y');

        DisciplineRecord::firstOrCreate(
            [
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'record_date' => $session->session_date->toDateString(),
                'category' => 'bolos_mapel',
            ],
            [
                'recorded_by' => auth()->id() ?? $student->user_id,
                'points' => 15,
                'notes' => "Terdeteksi masuk gerbang namun bolos mapel {$subjectName} pada {$dateStr}.",
            ]
        );

        $this->whatsapp->queueMessage(
            schoolId: $student->school_id,
            phone: $student->parent_phone_wa,
            recipientName: "Orang Tua {$student->user->name}",
            category: 'bolos_mapel_alert',
            message: "[VokaLearn] Yth. Orang Tua/Wali dari {$student->user->name}, tercatat hadir di sekolah pada {$dateStr} namun tidak mengikuti sesi mapel {$subjectName} (Bolos Mapel). Mohon koordinasi dengan Wali Kelas."
        );

        $homeroomUser = $student->currentClass?->homeroomTeacher?->user;
        if ($homeroomUser && $homeroomUser->phone_wa) {
            $this->whatsapp->queueMessage(
                schoolId: $student->school_id,
                phone: $homeroomUser->phone_wa,
                recipientName: "Wali Kelas {$homeroomUser->name}",
                category: 'bolos_mapel_homeroom_alert',
                message: "[VokaLearn] Info Wali Kelas: {$student->user->name} ({$student->currentClass?->name}) terdeteksi hadir gerbang namun Bolos Mapel {$subjectName} pada {$dateStr}."
            );
        }
    }

    public function reconcileDailyStatus(
        Student $student,
        Carbon $date,
        bool $endOfDayFinalize = false,
        ?int $preloadedScheduledCount = null,
        ?SchoolAttendance $preloadedAttendance = null,
        ?Collection $preloadedClassSessions = null,
        ?bool $preloadedEarlyDismissal = null
    ): SchoolAttendance {
        $dateStr = $date->toDateString();

        if ($student->is_on_pkl) {
            return $this->markOnPkl($student, $date);
        }

        $attendance = $preloadedAttendance ?? $this->whereOnDate(
            SchoolAttendance::where('school_id', $student->school_id)->where('student_id', $student->id),
            'attendance_date',
            $date
        )->first();

        if (! $attendance) {
            $attendance = SchoolAttendance::create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'attendance_date' => $dateStr,
                'gate_status' => 'alfa',
                'final_status' => 'alfa',
            ]);
        }

        // Approved or pending izin / sakit overrides Auto-Alfa until reviewed by Homeroom Teacher
        if (in_array($attendance->gate_status, ['izin', 'sakit'], true) && in_array($attendance->approval_status, ['approved', 'pending'], true)) {
            $attendance->update(['final_status' => $attendance->gate_status]);

            return $attendance->fresh();
        }

        $classSessionsToday = $preloadedClassSessions ?? ClassAttendance::where('student_id', $student->id)
            ->whereHas('session', fn ($q) => $this->whereOnDate($q, 'session_date', $date))
            ->get();

        $scheduledCount = $preloadedScheduledCount ?? 0;
        if ($preloadedScheduledCount === null && $student->current_class_id) {
            $activeYearId = AcademicYear::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('is_active', true)
                ->value('id');

            $scheduledCount = ClassSchedule::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->whereHas('courseClass', fn ($q) => $q->where('class_id', $student->current_class_id)
                    ->when($activeYearId, fn ($y) => $y->where('academic_year_id', $activeYearId)))
                ->count();
        }

        $totalSessions = max($classSessionsToday->count(), $scheduledCount);
        $attendedSessions = $classSessionsToday->whereIn('status', ['hadir', 'dispen'])->count();
        $hasBolos = $classSessionsToday->where('status', 'bolos_mapel')->isNotEmpty();

        $hasEarlyDismissal = $preloadedEarlyDismissal ?? ($endOfDayFinalize && $this->whereOnDate(
            GatePass::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->id)
                ->where('type', 'pulang_awal'),
            'pass_date',
            $date
        )->exists());

        if (! $attendance->checkin_at) {
            $finalStatus = 'alfa';
        } elseif ($hasBolos) {
            $finalStatus = 'bolos_mapel';
        } elseif ($endOfDayFinalize && ! $attendance->checkout_at && ! $hasEarlyDismissal) {
            $finalStatus = 'tidak_checkout';
        } elseif ($attendance->gate_status === 'terlambat') {
            $finalStatus = 'terlambat';
        } else {
            $finalStatus = 'hadir_penuh';
        }

        $attendance->update([
            'attended_sessions_count' => $attendedSessions,
            'total_sessions_count' => $totalSessions,
            'final_status' => $finalStatus,
        ]);

        return $attendance->fresh();
    }

    public function markOnPkl(Student $student, Carbon $date): SchoolAttendance
    {
        $existing = $this->whereOnDate(
            SchoolAttendance::where('school_id', $student->school_id)->where('student_id', $student->id),
            'attendance_date',
            $date
        )->first();

        if ($existing) {
            $existing->update([
                'gate_status' => 'sedang_pkl',
                'final_status' => 'sedang_pkl',
            ]);

            return $existing->fresh();
        }

        return SchoolAttendance::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'attendance_date' => $date->toDateString(),
            'gate_status' => 'sedang_pkl',
            'final_status' => 'sedang_pkl',
        ]);
    }

    public function evaluateSchoolDaily(School $school, Carbon $date, bool $endOfDay = false): int
    {
        $dateStr = $date->toDateString();

        // Skip Sunday (and Saturday if school operates 5 school days) and school holidays
        if ($date->isSunday()) {
            return 0;
        }
        if ($date->isSaturday() && (string) $school->setting('school_days', '6') === '5') {
            return 0;
        }

        $isHoliday = $this->whereOnDate(
            AcademicHoliday::withoutGlobalScopes()->where('school_id', $school->id),
            'holiday_date',
            $date
        )->exists();

        if ($isHoliday) {
            return 0;
        }

        $activeYearId = AcademicYear::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->value('id');

        $scheduledByClassId = ClassSchedule::withoutGlobalScopes()
            ->join('course_classes', 'course_classes.id', '=', 'class_schedules.course_class_id')
            ->where('class_schedules.school_id', $school->id)
            ->where('class_schedules.day_of_week', $date->dayOfWeekIso)
            ->when($activeYearId, fn ($q) => $q->where('course_classes.academic_year_id', $activeYearId))
            ->selectRaw('course_classes.class_id as class_id, COUNT(*) as cnt')
            ->groupBy('course_classes.class_id')
            ->pluck('cnt', 'class_id');

        $processed = 0;

        Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('status', 'aktif')
            ->with('user')
            ->chunkById(100, function ($students) use ($school, $date, $endOfDay, $scheduledByClassId, &$processed) {
                $studentIds = $students->pluck('id');

                $attMap = $this->whereOnDate(
                    SchoolAttendance::withoutGlobalScopes()->where('school_id', $school->id)->whereIn('student_id', $studentIds),
                    'attendance_date',
                    $date
                )->get()->keyBy('student_id');

                $classAttByStudent = ClassAttendance::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->whereIn('student_id', $studentIds)
                    ->whereHas('session', fn ($q) => $this->whereOnDate($q->withoutGlobalScopes(), 'session_date', $date))
                    ->get()
                    ->groupBy('student_id');

                $earlyDismissalSet = $endOfDay
                    ? $this->whereOnDate(
                        GatePass::withoutGlobalScopes()
                            ->where('school_id', $school->id)
                            ->whereIn('student_id', $studentIds)
                            ->where('type', 'pulang_awal'),
                        'pass_date',
                        $date
                    )->pluck('student_id')->flip()
                    : collect();

                foreach ($students as $student) {
                    $schedCount = $student->current_class_id
                        ? (int) ($scheduledByClassId->get($student->current_class_id) ?? 0)
                        : 0;

                    $result = $this->reconcileDailyStatus(
                        student: $student,
                        date: $date,
                        endOfDayFinalize: $endOfDay,
                        preloadedScheduledCount: $schedCount,
                        preloadedAttendance: $attMap->get($student->id),
                        preloadedClassSessions: $classAttByStudent->get($student->id, collect()),
                        preloadedEarlyDismissal: $endOfDay ? $earlyDismissalSet->has($student->id) : false
                    );

                    if ($result->final_status === 'alfa' && ! $endOfDay && $student->parent_phone_wa) {
                        $this->whatsapp->queueMessage(
                            schoolId: $student->school_id,
                            phone: $student->parent_phone_wa,
                            recipientName: "Orang Tua {$student->user->name}",
                            category: 'auto_alfa_alert',
                            message: "[VokaLearn] Yth. Orang Tua/Wali dari {$student->user->name}, ananda belum melakukan presensi masuk sekolah hingga batas waktu pada {$date->format('d/m/Y')} (Status: Alfa).",
                            dedupKey: "auto_alfa:{$student->id}:{$date->toDateString()}"
                        );
                    }

                    $processed++;
                }
            });

        return $processed;
    }

    /**
     * Index-friendly SARGable date filter compatible with both MySQL DATE and SQLite TEXT/DATETIME columns.
     */
    protected function whereOnDate($query, string $column, Carbon $date)
    {
        $start = $date->toDateString();
        $nextDay = $date->copy()->addDay()->toDateString();

        return $query->where($column, '>=', $start)->where($column, '<', $nextDay);
    }
}
