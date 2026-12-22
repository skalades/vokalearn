<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Services\AttendanceReconciliationService;
use App\Services\VokaTrackIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VokaTrackIntegrationController extends Controller
{
    /**
     * 1. Pra-PKL (VokaLearn -> VokaTrack):
     * Export master school, majors (3/4 tahun), classes, teachers, students, and PKL readiness score.
     */
    public function exportMasterAndReadiness(string $npsn, VokaTrackIntegrationService $vokaTrack): JsonResponse
    {
        $school = School::where('npsn', $npsn)->firstOrFail();

        return response()->json($vokaTrack->buildMasterPayload($school));
    }

    /**
     * 2. Selama Masa PKL (VokaTrack -> VokaLearn):
     * Set student is_on_pkl flag so Auto-Alfa & parent bolos alert are bypassed.
     */
    public function syncPklStatus(Request $request, AttendanceReconciliationService $attendanceService): JsonResponse
    {
        $data = $request->validate([
            'npsn' => ['nullable', 'string'],
            'nisn' => ['required', 'string'],
            'is_on_pkl' => ['required', 'boolean'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date'],
        ]);

        $student = $this->resolveStudentByNisn($data['nisn'], $data['npsn'] ?? null);

        $student->update([
            'is_on_pkl' => $data['is_on_pkl'],
            'pkl_company_name' => $data['company_name'] ?? $student->pkl_company_name,
            'pkl_started_at' => $data['started_at'] ?? $student->pkl_started_at,
            'pkl_ended_at' => $data['ended_at'] ?? $student->pkl_ended_at,
        ]);

        if ($data['is_on_pkl']) {
            $student->loadMissing('school');
            $attendanceService->markOnPkl($student, now($student->school?->timezone ?: 'Asia/Jakarta'));
        }

        return response()->json([
            'status' => 'synced',
            'nisn' => $student->nisn,
            'is_on_pkl' => $student->is_on_pkl,
        ]);
    }

    /**
     * 3. Pasca-PKL (VokaTrack -> VokaLearn):
     * Push final PKL assessment & e-certificate link into VokaLearn report card.
     */
    public function syncPklResult(Request $request): JsonResponse
    {
        $data = $request->validate([
            'npsn' => ['nullable', 'string'],
            'nisn' => ['required', 'string'],
            'company_name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:12'],
            'final_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'predicate' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:1000'],
            'certificate_url' => ['nullable', 'url:http,https'],
        ]);

        $student = $this->resolveStudentByNisn($data['nisn'], $data['npsn'] ?? null);

        $pklSummary = [
            'company' => $data['company_name'],
            'location' => $data['location'] ?? '-',
            'duration_months' => $data['duration_months'],
            'score' => $data['final_score'],
            'predicate' => $data['predicate'],
            'description' => $data['description'] ?? null,
            'certificate_url' => $data['certificate_url'] ?? null,
            'synced_at' => now()->toIso8601String(),
        ];

        $student->update(['pkl_result_summary' => $pklSummary]);

        $student->loadMissing('school');
        $activeYearId = $student->school?->activeAcademicYear()?->id;

        $reportCard = ReportCard::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('student_id', $student->id)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->chronologicalDesc()
            ->first();

        if (! $reportCard && $activeYearId) {
            $reportCard = ReportCard::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->id)
                ->chronologicalDesc()
                ->first();
        }

        if ($reportCard) {
            $reportCard->update([
                'pkl_summary' => $pklSummary,
                'pdf_path' => null,
            ]);
        }

        return response()->json([
            'status' => 'updated',
            'nisn' => $student->nisn,
            'report_card_id' => $reportCard?->id,
            'stored_on_student' => true,
        ]);
    }

    protected function resolveStudentByNisn(string $nisn, ?string $npsn = null): Student
    {
        $query = Student::withoutGlobalScopes()->where('nisn', $nisn);
        if ($npsn !== null && trim($npsn) !== '') {
            $school = School::where('npsn', trim($npsn))->firstOrFail();
            $query->where('school_id', $school->id);
        }

        return $query->firstOrFail();
    }
}
