<?php

namespace App\Http\Controllers\Kajur;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ExamAttempt;
use App\Models\LearningObjective;
use App\Models\Major;
use App\Models\QuestionBank;
use App\Models\RemedialRecord;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $teacher = auth()->user()->teacher;
        $majors = $teacher
            ? Major::withCount(['classes', 'students'])->where('head_teacher_id', $teacher->id)->get()
            : collect();

        $majorIds = $majors->pluck('id');

        $remedialCount = RemedialRecord::where('status', 'perlu_remedial')
            ->whereHas('student', fn ($q) => $q->whereIn('major_id', $majorIds))
            ->count();

        $avgGrade = SubjectFinalGrade::whereHas('student', fn ($q) => $q->whereIn('major_id', $majorIds))
            ->avg('numeric_score');

        $pendingReviewCount = QuestionBank::where('review_status', 'draft')
            ->whereHas('subject', fn ($q) => $q->where('category', 'kejuruan')->where(fn ($sq) => $sq->whereNull('major_id')->orWhereIn('major_id', $majorIds)))
            ->count();

        $issuedCertificatesCount = Certificate::whereIn('major_id', $majorIds)->count();
        $recentCertificates = Certificate::with(['student.user', 'major'])
            ->whereIn('major_id', $majorIds)
            ->latest('issued_at')
            ->limit(5)
            ->get();

        $recentRemedials = RemedialRecord::with(['student.user', 'courseClass.subject'])
            ->where('status', 'perlu_remedial')
            ->whereHas('student', fn ($q) => $q->whereIn('major_id', $majorIds))
            ->latest()
            ->limit(5)
            ->get();

        $practiceAvg = AssignmentSubmission::whereNotNull('final_score')
            ->whereHas('assignment', fn ($q) => $q->where('type', 'praktik'))
            ->whereHas('student', fn ($q) => $q->whereIn('major_id', $majorIds))
            ->avg('final_score');

        $ukkAvg = ExamAttempt::whereNotNull('score')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', 'ukk'))
            ->whereHas('student', fn ($q) => $q->whereIn('major_id', $majorIds))
            ->avg('score');

        $recentPracticeSubmissions = AssignmentSubmission::with(['student.user', 'assignment.module.courseClass.subject'])
            ->whereNotNull('final_score')
            ->whereHas('assignment', fn ($q) => $q->where('type', 'praktik'))
            ->whereHas('student', fn ($q) => $q->whereIn('major_id', $majorIds))
            ->latest('graded_at')
            ->limit(6)
            ->get();

        $objectives = LearningObjective::with('subject')
            ->whereHas('subject', fn ($q) => $q->where('category', 'kejuruan')->where(fn ($sq) => $sq->whereNull('major_id')->orWhereIn('major_id', $majorIds)))
            ->orderBy('code')
            ->limit(8)
            ->get();

        $subjectAvgMap = $objectives->isEmpty()
            ? collect()
            : SubjectFinalGrade::join('course_classes', 'subject_final_grades.course_class_id', '=', 'course_classes.id')
                ->join('students', 'subject_final_grades.student_id', '=', 'students.id')
                ->whereIn('course_classes.subject_id', $objectives->pluck('subject_id')->unique())
                ->whereIn('students.major_id', $majorIds)
                ->selectRaw('course_classes.subject_id, AVG(subject_final_grades.numeric_score) as avg_score')
                ->groupBy('course_classes.subject_id')
                ->pluck('avg_score', 'subject_id');

        $cpTpStats = $objectives->map(function (LearningObjective $obj) use ($subjectAvgMap) {
            $avgObj = $subjectAvgMap->get($obj->subject_id);
            $kktp = (float) ($obj->subject?->kktp ?? 75);

            return [
                'code' => $obj->code,
                'title' => $obj->title,
                'type' => $obj->type,
                'subject' => $obj->subject?->name ?? '-',
                'avg_score' => $avgObj !== null ? round((float) $avgObj, 1) : null,
                'kktp' => $kktp,
                'achieved' => $avgObj !== null ? ((float) $avgObj >= $kktp) : null,
            ];
        });

        return view('kajur.dashboard', compact(
            'majors',
            'remedialCount',
            'avgGrade',
            'pendingReviewCount',
            'issuedCertificatesCount',
            'recentCertificates',
            'recentRemedials',
            'practiceAvg',
            'ukkAvg',
            'recentPracticeSubmissions',
            'cpTpStats'
        ));
    }

    public function certificates(): View
    {
        $teacher = auth()->user()->teacher;
        $majors = $teacher
            ? Major::where('head_teacher_id', $teacher->id)->orderBy('name')->get()
            : collect();
        $majorIds = $majors->pluck('id');

        $students = Student::with(['user', 'major', 'currentClass'])
            ->where('status', 'aktif')
            ->whereIn('major_id', $majorIds)
            ->get();
        $certificates = Certificate::with(['student.user', 'major'])
            ->whereIn('major_id', $majorIds)
            ->latest('issued_at')
            ->get();
        $questions = QuestionBank::with(['subject', 'teacher.user'])
            ->whereHas('subject', fn ($q) => $q->where('category', 'kejuruan')->where(fn ($sq) => $sq->whereNull('major_id')->orWhereIn('major_id', $majorIds)))
            ->orderByRaw("CASE WHEN review_status = 'draft' THEN 0 WHEN review_status = 'revision' THEN 1 ELSE 2 END")
            ->latest('id')
            ->limit(25)
            ->get();

        return view('kajur.certificates', compact('majors', 'students', 'certificates', 'questions'));
    }

    public function issueCertificate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', $this->tenantExists('students')],
            'title' => ['required', 'string', 'max:180'],
            'competency_unit' => ['nullable', 'string', 'max:200'],
            'predicate' => ['required', 'in:Kompeten,Sangat Kompeten'],
        ]);

        $student = Student::with('major')->findOrFail($data['student_id']);
        $teacherId = auth()->user()->teacher?->id;
        if (auth()->user()->role !== 'admin-sekolah' && ($teacherId === null || ! $student->major || (int) $student->major->head_teacher_id !== (int) $teacherId)) {
            abort(403, 'Anda hanya dapat menerbitkan E-Sertifikat untuk siswa di jurusan Anda.');
        }

        $cert = Certificate::create([
            'student_id' => $student->id,
            'major_id' => $student->major_id,
            'title' => $data['title'],
            'competency_unit' => $data['competency_unit'] ?? null,
            'predicate' => $data['predicate'],
            'issued_by' => auth()->id(),
            'approved_by_kajur' => auth()->id(),
            'verification_token' => 'CERT-'.Str::upper(Str::random(10)),
            'issued_at' => now(),
        ]);

        return back()->with('success', "E-Sertifikat kompetensi diterbitkan (Token QR: {$cert->verification_token}).");
    }

    public function reviewQuestion(Request $request, QuestionBank $question): RedirectResponse
    {
        $this->authorize('review', $question);
        $data = $request->validate([
            'review_status' => ['required', 'in:approved,revision'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);
        $question->update([
            'review_status' => $data['review_status'],
            'review_notes' => $data['review_status'] === 'revision' ? ($data['review_notes'] ?? null) : null,
        ]);

        return back()->with('success', 'Status review soal kejuruan diperbarui.');
    }

    public function storeObjective(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', $this->tenantExists('subjects')],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:CP,TP'],
            'parent_id' => ['nullable', $this->tenantExists('learning_objectives')],
        ]);

        $subject = Subject::with('major')->findOrFail($data['subject_id']);
        $teacherId = auth()->user()->teacher?->id;
        if (auth()->user()->role !== 'admin-sekolah' && ($teacherId === null || ! $subject->major || (int) $subject->major->head_teacher_id !== (int) $teacherId)) {
            abort(403, 'Anda hanya dapat menambah CP/TP untuk mapel kejuruan di jurusan Anda.');
        }

        LearningObjective::create([
            'subject_id' => $subject->id,
            'grade_level' => $data['grade_level'],
            'code' => strtoupper($data['code']),
            'title' => $data['title'],
            'type' => $data['type'],
            'parent_id' => $data['type'] === 'TP' ? ($data['parent_id'] ?? null) : null,
        ]);

        return back()->with('success', "{$data['type']} {$data['code']} berhasil ditambahkan.");
    }
}
