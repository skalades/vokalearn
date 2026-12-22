<?php

namespace App\Services;

use App\Models\Major;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VokaTrackIntegrationService
{
    public function buildMasterPayload(School $school): array
    {
        $majors = Major::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->get()
            ->map(fn (Major $m) => [
                'code' => $m->code,
                'name' => $m->name,
                'program_duration_years' => $m->program_duration_years,
            ])->values();

        $classes = SchoolClass::withoutGlobalScopes()
            ->with('major')
            ->where('school_id', $school->id)
            ->get()
            ->map(fn (SchoolClass $c) => [
                'name' => $c->name,
                'grade_level' => $c->grade_level,
                'major_code' => $c->major?->code,
            ])->values();

        $teachers = Teacher::withoutGlobalScopes()
            ->with('user')
            ->where('school_id', $school->id)
            ->get()
            ->map(fn (Teacher $t) => [
                'nip' => $t->nip,
                'nuptk' => $t->nuptk,
                'name' => $t->user?->name,
                'email' => $t->user?->email,
                'phone_wa' => $t->user?->phone_wa,
                'specialization' => $t->specialization,
            ])->values();

        $studentRecords = Student::withoutGlobalScopes()
            ->with(['user', 'major', 'currentClass'])
            ->where('school_id', $school->id)
            ->where('status', 'aktif')
            ->get();

        $studentIds = $studentRecords->pluck('id');

        $attendanceAgg = $studentIds->isEmpty()
            ? collect()
            : SchoolAttendance::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereIn('student_id', $studentIds)
                ->selectRaw("student_id, COUNT(*) as total_att, SUM(CASE WHEN final_status IN ('hadir_penuh','terlambat','sedang_pkl') THEN 1 ELSE 0 END) as hadir_att")
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id');

        $vocationalAgg = $studentIds->isEmpty()
            ? collect()
            : SubjectFinalGrade::withoutGlobalScopes()
                ->join('course_classes', 'subject_final_grades.course_class_id', '=', 'course_classes.id')
                ->join('subjects', 'course_classes.subject_id', '=', 'subjects.id')
                ->where('subject_final_grades.school_id', $school->id)
                ->whereIn('subject_final_grades.student_id', $studentIds)
                ->where('subjects.category', 'kejuruan')
                ->selectRaw('subject_final_grades.student_id, AVG(subject_final_grades.numeric_score) as avg_vocational')
                ->groupBy('subject_final_grades.student_id')
                ->pluck('avg_vocational', 'student_id');

        $students = $studentRecords->map(function (Student $student) use ($attendanceAgg, $vocationalAgg) {
            $attRow = $attendanceAgg->get($student->id);
            $totalAtt = (int) ($attRow->total_att ?? 0);
            $hadirAtt = (int) ($attRow->hadir_att ?? 0);

            $attendanceRate = $totalAtt > 0 ? round(($hadirAtt / $totalAtt) * 100, 1) : 100.0;
            $avgVocational = round((float) ($vocationalAgg->get($student->id) ?? 80), 1);
            $readinessScore = round(($attendanceRate * 0.4) + ($avgVocational * 0.6), 1);

            return [
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'name' => $student->user?->name,
                'email' => $student->user?->email,
                'major_code' => $student->major?->code,
                'major_name' => $student->major?->name,
                'program_duration_years' => $student->major?->program_duration_years,
                'class_name' => $student->currentClass?->name,
                'grade_level' => $student->currentClass?->grade_level,
                'pkl_readiness_score' => $readinessScore,
                'attendance_rate' => $attendanceRate,
            ];
        })->values();

        return [
            'school' => [
                'npsn' => $school->npsn,
                'name' => $school->name,
                'timezone' => $school->timezone,
            ],
            'majors' => $majors,
            'classes' => $classes,
            'teachers' => $teachers,
            'students' => $students,
        ];
    }

    /**
     * Push master data & PKL readiness to VokaTrack endpoint when configured.
     *
     * @return array{ok: bool, message: string}
     */
    public function pushMasterToVokaTrack(School $school): array
    {
        $apiUrl = rtrim((string) config('vokalearn.vokatrack.api_url'), '/');
        if ($apiUrl === '') {
            return [
                'ok' => false,
                'message' => 'URL VokaTrack (VOKATRACK_API_URL) belum dikonfigurasi pada .env. Endpoint pull VokaLearn tetap aktif.',
            ];
        }

        $payload = $this->buildMasterPayload($school);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}';
        $secret = (string) config('vokalearn.vokatrack.webhook_secret');
        $signature = $secret !== '' ? hash_hmac('sha256', $json, $secret) : '';

        try {
            $response = Http::timeout(10)
                ->withToken((string) config('vokalearn.vokatrack.api_token'))
                ->withHeaders(['X-VokaLearn-Signature' => $signature])
                ->withBody($json, 'application/json')
                ->post("{$apiUrl}/api/vokalearn/sync-master");

            return [
                'ok' => $response->successful(),
                'message' => $response->successful()
                    ? 'Sinkronisasi master data & skor kesiapan PKL ke VokaTrack berhasil.'
                    : 'VokaTrack merespons status '.$response->status().'.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi VokaTrack: '.$e->getMessage(),
            ];
        }
    }

    public function generateSsoToken(User $user, int $ttlSeconds = 60): string
    {
        $secret = $this->ssoSecret();
        if ($secret === '') {
            throw new \RuntimeException('VOKATRACK_SSO_SECRET belum dikonfigurasi.');
        }

        $payload = [
            'jti' => bin2hex(random_bytes(16)),
            'email' => $user->email,
            'npsn' => $user->school?->npsn,
            'exp' => now()->addSeconds($ttlSeconds)->timestamp,
        ];

        $encoded = rtrim(strtr(base64_encode((string) json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, $secret);

        return "{$encoded}.{$sig}";
    }

    public function consumeSsoToken(string $token): ?User
    {
        $secret = $this->ssoSecret();
        if ($secret === '') {
            return null;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$encoded, $sig] = $parts;
        $expected = hash_hmac('sha256', $encoded, $secret);
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $padded = str_pad(strtr($encoded, '-_', '+/'), strlen($encoded) % 4 === 0 ? strlen($encoded) : strlen($encoded) + 4 - strlen($encoded) % 4, '=');
        $data = json_decode((string) base64_decode($padded), true);
        if (! is_array($data) || empty($data['email']) || empty($data['exp']) || empty($data['jti']) || now()->timestamp > (int) $data['exp']) {
            return null;
        }

        $remainingTtl = max(1, (int) $data['exp'] - now()->timestamp);
        if (! Cache::add("vokalearn:sso:jti:{$data['jti']}", true, $remainingTtl)) {
            return null;
        }

        $user = User::with('school')->where('email', $data['email'])->where('is_active', true)->first();
        if (! $user || $user->isSuperAdmin() || ! $user->school || ! $user->school->is_active) {
            return null;
        }

        if (empty($data['npsn']) || $user->school->npsn !== $data['npsn']) {
            return null;
        }

        return $user;
    }

    protected function ssoSecret(): string
    {
        return (string) config('vokalearn.vokatrack.sso_secret', '');
    }
}
