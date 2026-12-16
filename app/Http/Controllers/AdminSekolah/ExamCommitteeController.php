<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\ExamCommitteeService;
use App\Services\ExamProctorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamCommitteeController extends Controller
{
    public function index(Request $request, ExamCommitteeService $committee): View
    {
        $data = $committee->buildDashboard([
            'exam_type' => $request->query('exam_type', 'asas_asts'),
            'major_id' => $request->query('major_id'),
            'grade_level' => $request->query('grade_level'),
            'status' => $request->query('status', 'all'),
            'search' => $request->query('search', ''),
        ]);

        return view('admin.exams.committee', $data);
    }

    public function togglePublish(Exam $exam, ExamCommitteeService $committee): RedirectResponse
    {
        $this->authorize('manage', $exam->courseClass);
        $updated = $committee->togglePublish($exam);

        return back()->with(
            'success',
            $updated->is_published
                ? "Ujian \"{$updated->title}\" dibuka untuk peserta."
                : "Ujian \"{$updated->title}\" ditutup dari peserta."
        );
    }

    public function updateToken(Request $request, Exam $exam, ExamCommitteeService $committee): RedirectResponse
    {
        $this->authorize('manage', $exam->courseClass);

        if ($request->boolean('regenerate')) {
            $updated = $committee->updateToken($exam, null);
        } else {
            $data = $request->validate([
                'token' => ['required', 'string', 'alpha_num', 'min:4', 'max:6'],
            ]);
            $updated = $committee->updateToken($exam, $data['token']);
        }

        return back()->with('success', "Token ujian \"{$updated->title}\" diperbarui menjadi: {$updated->token}");
    }

    public function bulkAction(Request $request, ExamCommitteeService $committee): RedirectResponse
    {
        $data = $request->validate([
            'exam_ids' => ['required', 'array', 'min:1'],
            'exam_ids.*' => ['integer', $this->tenantExists('exams')],
            'action' => ['required', 'in:publish,unpublish,regenerate_tokens,sync_token'],
            'shared_token' => ['nullable', 'string', 'alpha_num', 'min:4', 'max:6'],
        ]);

        $count = $committee->bulkAction($data['exam_ids'], $data['action'], $data['shared_token'] ?? null);
        if ($count === 0) {
            return back()->with('error', 'Tidak ada ujian yang valid untuk diproses.');
        }

        $label = match ($data['action']) {
            'publish' => "{$count} ujian berhasil dibuka serentak.",
            'unpublish' => "{$count} ujian berhasil ditutup serentak.",
            'regenerate_tokens' => "Token {$count} ujian berhasil diacak ulang.",
            'sync_token' => "Token {$count} ujian berhasil disamakan.",
        };

        return back()->with('success', $label);
    }

    public function monitor(Exam $exam): View
    {
        $this->authorize('manage', $exam->courseClass);
        $exam->load(['courseClass.schoolClass', 'courseClass.subject']);

        return view('admin.exams.monitor', compact('exam'));
    }

    public function export(Request $request, Exam $exam, ExamProctorService $proctor): BinaryFileResponse
    {
        $this->authorize('manage', $exam->courseClass);

        return $proctor->downloadResultsExport($exam, (string) $request->query('format', 'xlsx'));
    }
}
