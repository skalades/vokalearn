<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SubjectFinalGrade;
use App\Services\StudentRevisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RevisionController extends Controller
{
    public function storeBiodata(Request $request, StudentRevisionService $service): RedirectResponse
    {
        $student = auth()->user()->student()->with('user')->firstOrFail();
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        if (is_array($request->input('biodata'))) {
            $data = $request->validate([
                'biodata' => ['required', 'array'],
                'biodata.*' => ['nullable', 'string', 'max:500'],
                'reason' => ['required', 'string', 'max:500'],
                'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            ]);

            $created = $service->submitBatchBiodataRevisions(
                student: $student,
                requester: auth()->user(),
                proposedFields: $data['biodata'],
                reason: $data['reason'],
                attachment: $request->file('attachment')
            );

            return redirect()
                ->route('student.portfolio', ['tab' => 'revisi', 'sub' => 'biodata'])
                ->with('success', "{$created->count()} perubahan biodata berhasil dikirim sekaligus dan menunggu persetujuan Wali Kelas.");
        }

        $allowedKeys = implode(',', array_keys(StudentRevisionService::BIODATA_FIELDS));
        $data = $request->validate([
            'target_field' => ['required', 'string', "in:{$allowedKeys}"],
            'proposed_value' => ['required', 'string', 'max:500'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $service->submitBiodataRevision(
            student: $student,
            requester: auth()->user(),
            field: $data['target_field'],
            proposedValue: $data['proposed_value'],
            reason: $data['reason'],
            attachment: $request->file('attachment')
        );

        return redirect()
            ->route('student.portfolio', ['tab' => 'revisi'])
            ->with('success', 'Pengajuan perbaikan biodata berhasil dikirim dan menunggu persetujuan Wali Kelas.');
    }

    public function storeGrade(Request $request, StudentRevisionService $service): RedirectResponse
    {
        $student = auth()->user()->student()->with('user')->firstOrFail();
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni bersifat read-only.');
        }

        if (is_array($request->input('grades'))) {
            $data = $request->validate([
                'grades' => ['required', 'array'],
                'grades.*' => ['nullable', 'string', 'max:20'],
                'reason' => ['required', 'string', 'max:500'],
                'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            ]);

            $nonEmptyIds = collect($data['grades'])
                ->filter(fn ($v) => trim((string) $v) !== '')
                ->keys()
                ->map(fn ($id) => (int) $id)
                ->values();

            $lockedGrades = SubjectFinalGrade::withoutGlobalScopes()
                ->with(['courseClass.subject', 'courseClass.schoolClass', 'academicYear'])
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->id)
                ->where('status', 'locked')
                ->whereIn('id', $nonEmptyIds)
                ->get()
                ->keyBy('id');

            $created = $service->submitBatchGradeRevisions(
                student: $student,
                requester: auth()->user(),
                lockedGradesById: $lockedGrades,
                proposedScores: $data['grades'],
                reason: $data['reason'],
                attachment: $request->file('attachment')
            );

            return redirect()
                ->route('student.portfolio', ['tab' => 'revisi', 'sub' => 'nilai'])
                ->with('success', "{$created->count()} pengajuan koreksi nilai berhasil dikirim sekaligus ke Wali Kelas.");
        }

        $data = $request->validate([
            'subject_final_grade_id' => ['required', 'integer', $this->tenantExists('subject_final_grades')],
            'target_field' => ['nullable', 'in:numeric_score,competency_strength,competency_guidance'],
            'proposed_value' => ['required', 'string', 'max:500'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $grade = SubjectFinalGrade::withoutGlobalScopes()
            ->where('id', $data['subject_final_grade_id'])
            ->where('student_id', $student->id)
            ->where('status', 'locked')
            ->firstOrFail();

        $service->submitGradeRevision(
            student: $student,
            requester: auth()->user(),
            grade: $grade,
            proposedValue: $data['proposed_value'],
            reason: $data['reason'],
            field: $data['target_field'] ?? 'numeric_score',
            attachment: $request->file('attachment')
        );

        return redirect()
            ->route('student.portfolio', ['tab' => 'revisi'])
            ->with('success', 'Pengajuan perbaikan nilai berhasil dikirim ke Wali Kelas untuk ditinjau.');
    }
}
