<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\RemedialRecord;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function index(): View
    {
        $student = auth()->user()->student;
        $activeYear = AcademicYear::where('is_active', true)->first();

        $courseIds = $student->current_class_id && ! $student->isAlumni()
            ? CourseClass::where('class_id', $student->current_class_id)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->pluck('id')
            : collect();

        $activeRemedialCourses = RemedialRecord::where('student_id', $student->id)
            ->whereIn('status', ['perlu_remedial', 'sedang_remedial'])
            ->get();

        $exams = Exam::with(['courseClass.subject', 'module', 'attempts' => fn ($q) => $q->where('student_id', $student->id)])
            ->whereIn('course_class_id', $courseIds)
            ->where('is_published', true)
            ->latest()
            ->get()
            ->filter(function (Exam $exam) use ($activeRemedialCourses) {
                if ($exam->exam_type !== 'remedial') {
                    return true;
                }

                if ($exam->attempts->isNotEmpty()) {
                    return true;
                }

                return $activeRemedialCourses->contains(
                    fn (RemedialRecord $r) => (int) $r->remedial_exam_id === (int) $exam->id
                        || ((int) $r->course_class_id === (int) $exam->course_class_id && $r->remedial_exam_id === null)
                );
            })
            ->values();

        return view('student.exams.index', compact('student', 'exams'));
    }

    public function start(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorize('viewAsStudent', $exam->courseClass);
        $student = auth()->user()->student;
        if ($student->isAlumni()) {
            return back()->with('error', 'Mode Alumni tidak dapat mengikuti ujian baru.');
        }

        if ($exam->module && ! $exam->module->isUnlockedFor($student)) {
            return back()->with('error', 'Modul prasyarat ujian ini masih terkunci. Selesaikan materi/kuis modul sebelumnya terlebih dahulu.');
        }

        if ($exam->exam_type === 'remedial') {
            $hasRemedialAccess = RemedialRecord::where('student_id', $student->id)
                ->where('course_class_id', $exam->course_class_id)
                ->where(fn ($q) => $q->where('remedial_exam_id', $exam->id)->orWhereNull('remedial_exam_id'))
                ->whereIn('status', ['perlu_remedial', 'sedang_remedial'])
                ->exists();

            $hasAttempt = ExamAttempt::where('exam_id', $exam->id)->where('student_id', $student->id)->exists();
            if (! $hasRemedialAccess && ! $hasAttempt) {
                return back()->with('error', 'Ujian remedial ini hanya tersedia bagi siswa yang berstatus perlu remedial.');
            }
        }

        $data = $request->validate(['token' => ['required', 'string']]);

        if (! hash_equals(strtoupper($exam->token), strtoupper(trim($data['token'])))) {
            return back()->with('error', 'Token ujian tidak sesuai.');
        }

        if (! $exam->isOpen()) {
            return back()->with('error', 'Ujian belum dibuka atau sudah berakhir.');
        }

        [$redirect, $errorMsg] = DB::transaction(function () use ($exam, $student) {
            Student::whereKey($student->id)->lockForUpdate()->first();

            $inProgress = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->where('status', 'in_progress')
                ->first();

            if ($inProgress) {
                return [redirect()->route('student.exams.attempt', $inProgress), null];
            }

            $attemptCount = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->count();

            if ($attemptCount >= $exam->max_attempts) {
                return [null, "Batas percobaan ujian ({$exam->max_attempts}x) sudah tercapai."];
            }

            $qIds = $exam->examQuestions()->pluck('question_bank_id')->all();
            if ($exam->shuffle_questions) {
                shuffle($qIds);
            }

            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'question_order' => $qIds,
                'started_at' => now(),
                'answers' => [],
                'tab_switch_count' => 0,
                'status' => 'in_progress',
            ]);

            return [redirect()->route('student.exams.attempt', $attempt), null];
        });

        if ($errorMsg !== null) {
            return back()->with('error', $errorMsg);
        }

        return $redirect;
    }

    public function attempt(ExamAttempt $attempt): View|RedirectResponse
    {
        $student = auth()->user()->student;
        if ((int) $attempt->student_id !== (int) $student->id) {
            abort(403);
        }
        if ($student->isAlumni()) {
            return redirect()->route('student.exams.index')
                ->with('error', 'Mode Alumni bersifat read-only dan tidak dapat mengerjakan ujian.');
        }
        $this->authorize('viewAsStudent', $attempt->exam->courseClass);

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('student.exams.index')
                ->with('info', 'Sesi ujian ini sudah dikumpulkan.');
        }

        return view('student.exams.attempt', compact('attempt'));
    }
}
