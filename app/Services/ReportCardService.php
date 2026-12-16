<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class ReportCardService
{
    public function __construct(
        protected QrCodeService $qr,
        protected SchoolStorageService $storage
    ) {}

    public function pullGradesAndGenerateForClass(SchoolClass $schoolClass, AcademicYear $academicYear): int
    {
        $count = 0;

        Student::where('current_class_id', $schoolClass->id)
            ->where('status', 'aktif')
            ->chunkById(50, function ($students) use ($schoolClass, $academicYear, &$count) {
                $studentIds = $students->pluck('id');

                $attAgg = SchoolAttendance::whereIn('student_id', $studentIds)
                    ->when($academicYear->start_date, fn ($q) => $q->whereDate('attendance_date', '>=', $academicYear->start_date->toDateString()))
                    ->when($academicYear->end_date, fn ($q) => $q->whereDate('attendance_date', '<=', $academicYear->end_date->toDateString()))
                    ->selectRaw("student_id, SUM(CASE WHEN final_status = 'sakit' THEN 1 ELSE 0 END) as sick_cnt, SUM(CASE WHEN final_status = 'izin' THEN 1 ELSE 0 END) as perm_cnt, SUM(CASE WHEN final_status IN ('alfa','bolos_mapel') THEN 1 ELSE 0 END) as absent_cnt")
                    ->groupBy('student_id')
                    ->get()
                    ->keyBy('student_id');

                $existingMap = ReportCard::where('academic_year_id', $academicYear->id)
                    ->whereIn('student_id', $studentIds)
                    ->get()
                    ->keyBy('student_id');

                foreach ($students as $student) {
                    $attRow = $attAgg->get($student->id);
                    $sakit = (int) ($attRow->sick_cnt ?? 0);
                    $izin = (int) ($attRow->perm_cnt ?? 0);
                    $alfa = (int) ($attRow->absent_cnt ?? 0);

                    $pklSummary = null;
                    if ($student->is_on_pkl || $student->pkl_company_name) {
                        $pklSummary = [
                            'company' => $student->pkl_company_name ?? 'Mitra Industri DU/DI',
                            'started_at' => $student->pkl_started_at?->format('Y-m-d'),
                            'ended_at' => $student->pkl_ended_at?->format('Y-m-d'),
                            'predicate' => 'Sedang Berjalan',
                            'score' => null,
                        ];
                    }

                    $existing = $existingMap->get($student->id);

                    ReportCard::updateOrCreate(
                        [
                            'academic_year_id' => $academicYear->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'school_id' => $schoolClass->school_id,
                            'class_id' => $schoolClass->id,
                            'homeroom_teacher_id' => $schoolClass->homeroom_teacher_id,
                            'phase' => $schoolClass->phase,
                            'sick_days' => $sakit,
                            'permission_days' => $izin,
                            'absent_days' => $alfa,
                            'pkl_summary' => $existing?->pkl_summary ?? $student->pkl_result_summary ?? $pklSummary,
                            'extracurriculars' => $existing?->extracurriculars ?? [],
                            'homeroom_notes' => $existing?->homeroom_notes ?? 'Terus tingkatkan kedisiplinan dan kompetensi kejuruan.',
                            'promotion_decision' => $existing?->promotion_decision ?? $this->defaultDecision($schoolClass, $academicYear),
                            'verification_token' => $existing?->verification_token ?? Str::upper(Str::random(16)),
                        ]
                    );

                    $count++;
                }
            });

        return $count;
    }

    public function getGroupedGradesForReportCard(ReportCard $reportCard): array
    {
        $grades = SubjectFinalGrade::with(['courseClass.subject'])
            ->where('academic_year_id', $reportCard->academic_year_id)
            ->where('student_id', $reportCard->student_id)
            ->where('status', 'locked')
            ->get();

        return [
            'umum' => $grades->filter(fn ($g) => $g->courseClass?->subject?->category === 'umum')->values(),
            'kejuruan' => $grades->filter(fn ($g) => $g->courseClass?->subject?->category === 'kejuruan')->values(),
        ];
    }

    public function renderPdfResponse(ReportCard $reportCard, ?string $filename = null)
    {
        $reportCard->load(['school', 'academicYear', 'student.user', 'student.major', 'schoolClass', 'homeroomTeacher.user']);
        $groupedGrades = $this->getGroupedGradesForReportCard($reportCard);
        $verifyUrl = route('public.verify.search', ['token' => $reportCard->verification_token]);
        $qrDataUri = $this->qr->dataUri($verifyUrl, 96);
        $logoDataUri = $this->qr->publicImageDataUri($reportCard->school?->logo_path);
        $stampDataUri = $this->qr->publicImageDataUri($reportCard->school?->stamp_path);
        $signatureDataUri = $this->qr->publicImageDataUri($reportCard->school?->headmaster_signature_path);

        $pdf = Pdf::loadView('pdf.report-card', compact(
            'reportCard',
            'groupedGrades',
            'verifyUrl',
            'qrDataUri',
            'logoDataUri',
            'stampDataUri',
            'signatureDataUri'
        ));

        $storagePath = "schools/{$reportCard->school_id}/rapor/rapor-{$reportCard->student->nisn}-{$reportCard->academic_year_id}.pdf";
        $this->storage->putContent($storagePath, $pdf->output(), $reportCard->school_id);
        if ($reportCard->pdf_path !== $storagePath) {
            $reportCard->update(['pdf_path' => $storagePath]);
        }

        return $pdf->download($filename ?? "Rapor-{$reportCard->student->nisn}.pdf");
    }

    protected function defaultDecision(SchoolClass $schoolClass, AcademicYear $academicYear): string
    {
        if ($academicYear->semester === 'ganjil') {
            return 'lanjut_semester';
        }

        $schoolClass->loadMissing('major');
        $maxGrade = $schoolClass->major->maxGradeLevel();

        return (int) $schoolClass->grade_level >= $maxGrade ? 'lulus' : 'naik_kelas';
    }
}
