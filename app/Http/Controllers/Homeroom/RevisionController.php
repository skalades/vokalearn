<?php

namespace App\Http\Controllers\Homeroom;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentRevisionRequest;
use App\Services\StudentRevisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RevisionController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $teacher = $user->teacher;
        $statusFilter = in_array($request->input('status'), ['pending', 'approved', 'rejected', 'all'], true)
            ? $request->input('status')
            : 'pending';

        $homeroomClasses = $user->role === 'admin-sekolah'
            ? SchoolClass::with('major')->get()
            : ($teacher ? SchoolClass::with('major')->where('homeroom_teacher_id', $teacher->id)->get() : collect());

        $classIds = $homeroomClasses->pluck('id');
        $studentIds = Student::whereIn('current_class_id', $classIds)->pluck('id');

        $baseQuery = StudentRevisionRequest::with([
            'student.user',
            'student.currentClass',
            'academicYear',
            'schoolClass',
            'subjectFinalGrade.courseClass.subject',
            'reviewer',
        ])->whereIn('student_id', $studentIds);

        $counts = [
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'all' => (clone $baseQuery)->count(),
        ];

        $revisions = (clone $baseQuery)
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('homeroom.revisions.index', compact(
            'homeroomClasses',
            'revisions',
            'statusFilter',
            'counts'
        ));
    }

    public function approve(
        Request $request,
        StudentRevisionRequest $revision,
        StudentRevisionService $service
    ): RedirectResponse {
        $revision->loadMissing('student.currentClass');
        $this->authorize('reviewRevisions', $revision->student);

        $data = $request->validate([
            'approved_value' => ['nullable', 'string', 'max:500'],
            'reviewer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service->approve(
            revision: $revision,
            reviewer: auth()->user(),
            approvedValue: $data['approved_value'] ?? null,
            reviewerNotes: $data['reviewer_notes'] ?? null
        );

        $typeLabel = $revision->request_type === 'grade' ? 'nilai historis' : 'biodata';

        return back()->with('success', "Perbaikan {$typeLabel} milik {$revision->student->user->name} disetujui, diterapkan, dan dicatat di Audit Log.");
    }

    public function reject(
        Request $request,
        StudentRevisionRequest $revision,
        StudentRevisionService $service
    ): RedirectResponse {
        $revision->loadMissing('student.currentClass');
        $this->authorize('reviewRevisions', $revision->student);

        $data = $request->validate([
            'reviewer_notes' => ['required', 'string', 'max:500'],
        ]);

        $service->reject(
            revision: $revision,
            reviewer: auth()->user(),
            reviewerNotes: $data['reviewer_notes']
        );

        return back()->with('success', "Pengajuan perbaikan milik {$revision->student->user->name} telah ditolak.");
    }

    public function approveBatch(Request $request, StudentRevisionService $service): RedirectResponse
    {
        $data = $request->validate([
            'revision_ids' => ['required', 'array', 'min:1'],
            'revision_ids.*' => ['integer'],
            'approved_values' => ['nullable', 'array'],
            'approved_values.*' => ['nullable', 'string', 'max:500'],
            'reviewer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $revisions = StudentRevisionRequest::with('student.currentClass')
            ->whereIn('id', $data['revision_ids'])
            ->where('status', 'pending')
            ->get();

        if ($revisions->isEmpty()) {
            return back()->with('error', 'Tidak ada pengajuan berstatus menunggu yang dipilih.');
        }

        foreach ($revisions as $revision) {
            $this->authorize('reviewRevisions', $revision->student);
        }

        $count = $service->approveBatch(
            revisions: $revisions,
            reviewer: auth()->user(),
            approvedValues: $data['approved_values'] ?? [],
            reviewerNotes: $data['reviewer_notes'] ?? null
        );

        return back()->with('success', "{$count} pengajuan perbaikan berhasil disetujui dan langsung diterapkan sekaligus.");
    }
}
