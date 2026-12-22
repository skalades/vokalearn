<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

class ReportCardService
{
    public function __construct(
        protected QrCodeService $qr,
        protected SchoolStorageService $storage
    ) {}

    public function pullGradesAndGenerateForClass(SchoolClass $schoolClass, AcademicYear $academicYear): int
    {
        $schoolClass->loadMissing('school');
        $count = 0;

        $enrolledIds = StudentEnrollment::where('academic_year_id', $academicYear->id)
            ->where('class_id', $schoolClass->id)
            ->pluck('student_id');

        $studentQuery = Student::query()
            ->whereIn('status', ['aktif', 'lulus'])
            ->whereHas('user', fn ($u) => $u->where('is_active', true));
        if ($academicYear->is_active) {
            $studentQuery->where(function ($q) use ($schoolClass, $enrolledIds) {
                $q->where(function ($sub) use ($schoolClass) {
                    $sub->where('current_class_id', $schoolClass->id)->active();
                });
                if ($enrolledIds->isNotEmpty()) {
                    $q->orWhereIn('id', $enrolledIds);
                }
            });
        } elseif ($enrolledIds->isNotEmpty()) {
            $studentQuery->whereIn('id', $enrolledIds);
        } else {
            // Historical academic year with no students enrolled in this class:
            // never pull/overwrite another historical class's report cards using current_class_id.
            return 0;
        }

        $studentQuery->chunkById(50, function ($students) use ($schoolClass, $academicYear, &$count) {
            $studentIds = $students->pluck('id');

            $attAgg = SchoolAttendance::whereIn('student_id', $studentIds)
                ->when($academicYear->start_date, fn ($q) => $q->whereDate('attendance_date', '>=', $academicYear->start_date->toDateString()))
                ->when($academicYear->end_date, fn ($q) => $q->whereDate('attendance_date', '<=', $academicYear->end_date->toDateString()))
                ->selectRaw("student_id, COUNT(*) as total_cnt, SUM(CASE WHEN final_status = 'sakit' THEN 1 ELSE 0 END) as sick_cnt, SUM(CASE WHEN final_status = 'izin' THEN 1 ELSE 0 END) as perm_cnt, SUM(CASE WHEN final_status IN ('alfa','bolos_mapel') THEN 1 ELSE 0 END) as absent_cnt")
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id');

            $existingMap = ReportCard::where('academic_year_id', $academicYear->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

            foreach ($students as $student) {
                $existing = $existingMap->get($student->id);
                $attRow = $attAgg->get($student->id);
                $hasAttendanceLogs = $attRow && (int) $attRow->total_cnt > 0;

                // Protect historical imported S/I/A counts when no live attendance logs exist for that period
                $sakit = $hasAttendanceLogs ? (int) $attRow->sick_cnt : (int) ($existing?->sick_days ?? 0);
                $izin = $hasAttendanceLogs ? (int) $attRow->perm_cnt : (int) ($existing?->permission_days ?? 0);
                $alfa = $hasAttendanceLogs ? (int) $attRow->absent_cnt : (int) ($existing?->absent_days ?? 0);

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

                ReportCard::updateOrCreate(
                    [
                        'academic_year_id' => $academicYear->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'school_id' => $schoolClass->school_id,
                        'class_id' => $existing?->class_id ?? $schoolClass->id,
                        'homeroom_teacher_id' => $existing?->homeroom_teacher_id ?? $schoolClass->homeroom_teacher_id,
                        'headmaster_title' => $existing?->headmaster_title ?? 'Kepala Sekolah',
                        'headmaster_name' => $existing?->headmaster_name ?? $schoolClass->school?->headmaster_name,
                        'headmaster_nip' => $existing?->headmaster_nip ?? $schoolClass->school?->headmaster_nip,
                        'phase' => $existing?->phase ?? $schoolClass->phase,
                        'sick_days' => $sakit,
                        'permission_days' => $izin,
                        'absent_days' => $alfa,
                        'pkl_summary' => $existing?->pkl_summary ?? $student->pkl_result_summary ?? $pklSummary,
                        'extracurriculars' => $existing?->extracurriculars ?? [],
                        'achievements' => $existing?->achievements ?? [],
                        'homeroom_notes' => $existing?->homeroom_notes ?? 'Terus tingkatkan kedisiplinan dan kompetensi kejuruan.',
                        'promotion_decision' => $existing?->promotion_decision ?? $this->defaultDecision($schoolClass, $academicYear),
                        'issued_place' => $existing?->issued_place ?? 'Garut',
                        'issued_date' => $existing?->issued_date?->format('Y-m-d'),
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
            ->orderBy('course_class_id')
            ->get();

        return [
            'umum' => $grades
                ->filter(fn ($g) => $g->courseClass?->subject?->category === 'umum')
                ->sortBy(fn ($g) => $this->subjectSortWeight($g->courseClass->subject, 'umum'))
                ->values(),
            'kejuruan' => $grades
                ->filter(fn ($g) => $g->courseClass?->subject?->category === 'kejuruan')
                ->sortBy(fn ($g) => $this->subjectSortWeight($g->courseClass->subject, 'kejuruan'))
                ->values(),
        ];
    }

    /**
     * Build clean presentation metadata for official SMK Kurikulum Merdeka PDF report card.
     *
     * @return array<string, mixed>
     */
    public function buildPdfReportMetadata(ReportCard $reportCard): array
    {
        $gradeLevel = max(10, (int) ($reportCard->schoolClass?->grade_level ?? 10));
        $isEven = $reportCard->academicYear?->semester === 'genap';
        $semNumber = (($gradeLevel - 10) * 2) + ($isEven ? 2 : 1);
        $semWords = [
            1 => 'Satu', 2 => 'Dua', 3 => 'Tiga', 4 => 'Empat',
            5 => 'Lima', 6 => 'Enam', 7 => 'Tujuh', 8 => 'Delapan',
        ];
        $semesterLabel = $semNumber.' ('.($semWords[$semNumber] ?? (string) $semNumber).')';

        $romanMap = [10 => 'X', 11 => 'XI', 12 => 'XII', 13 => 'XIII'];
        $currRoman = $romanMap[$gradeLevel] ?? (string) $gradeLevel;
        $nextRoman = $romanMap[$gradeLevel + 1] ?? (string) ($gradeLevel + 1);

        $decision = (string) ($reportCard->promotion_decision ?? '');
        $promotionText = match ($decision) {
            'naik_kelas' => "Naik ke Kelas {$nextRoman}",
            'tinggal_kelas' => "Tinggal di Kelas {$currRoman}",
            'lulus' => 'Lulus dari '.($reportCard->school?->name ?? 'Satuan Pendidikan'),
            default => '',
        };

        $issuedDate = $reportCard->issued_date
            ?? ($isEven ? $reportCard->academicYear?->end_date : null);

        return [
            'student_name' => $reportCard->student?->user?->name ?? '-',
            'nis' => $reportCard->student?->nis ?: '-',
            'nisn' => $reportCard->student?->nisn ?: '-',
            'school_name' => $reportCard->school?->name ?? '-',
            'school_address' => $reportCard->school?->address ?: '-',
            'class_name' => $reportCard->schoolClass?->name ?? '-',
            'phase' => $reportCard->phase ?: ($reportCard->schoolClass?->phase ?? '-'),
            'semester_number' => $semNumber,
            'semester_label' => $semesterLabel,
            'academic_year' => $reportCard->academicYear?->name ?? '-',
            'is_even_semester' => $isEven,
            'show_promotion_box' => $isEven || in_array($decision, ['naik_kelas', 'tinggal_kelas', 'lulus'], true),
            'promotion_heading' => $decision === 'lulus' ? 'Kelulusan' : 'Kenaikan Kelas',
            'promotion_text' => $promotionText,
            'issued_place' => $reportCard->issued_place ?: $this->inferSchoolCity($reportCard->school),
            'issued_date_label' => $issuedDate?->locale('id')->translatedFormat('d F Y'),
            'homeroom_name' => $reportCard->homeroomTeacher?->user?->name ?? '....................................',
            'homeroom_nip' => $reportCard->homeroomTeacher?->nip,
            'headmaster_title' => $reportCard->headmaster_title ?: 'Kepala Sekolah',
            'headmaster_name' => $reportCard->headmaster_name ?: ($reportCard->school?->headmaster_name ?? '....................................'),
            'headmaster_nip' => $reportCard->headmaster_nip ?: $reportCard->school?->headmaster_nip,
        ];
    }

    public function raporSubjectLabel(?Subject $subject): string
    {
        if (! $subject) {
            return '-';
        }

        $code = strtoupper((string) $subject->code);
        if (str_starts_with($code, 'UMM-PKN-')) {
            return 'Pendidikan Pancasila dan Kewarganegaraan';
        }
        if (str_starts_with($code, 'UMM-PJOK-')) {
            return 'Pendidikan Jasmani, Olahraga dan Kesehatan';
        }
        if (str_contains($code, '-DDPK-')) {
            return 'Dasar-Dasar Program Keahlian';
        }
        if (str_contains($code, '-KK-')) {
            return 'Konsentrasi Keahlian';
        }
        if (str_contains($code, '-MPP-')) {
            return 'Mata Pelajaran Pilihan';
        }

        return $subject->name;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function splitCompetencyDescriptions(SubjectFinalGrade $grade): array
    {
        $strength = $this->normalizePdfText($grade->competency_strength);
        $guidance = $this->normalizePdfText($grade->competency_guidance);

        if ($strength !== '' || $guidance !== '') {
            return [$strength, $guidance];
        }

        $combined = $this->normalizePdfText($grade->competency_description);
        if ($combined === '') {
            return ['', ''];
        }

        if (preg_match('/^(.*?)\s+(Perlu\s+(?:bantuan|bimbingan|memahami|pendampingan).*)$/iu', $combined, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [$combined, ''];
    }

    public function renderPdfResponse(ReportCard $reportCard, ?string $filename = null)
    {
        $reportCard->load(['school', 'academicYear', 'student.user', 'student.major', 'schoolClass', 'homeroomTeacher.user']);
        $downloadName = $filename ?? "Rapor-{$reportCard->student->nisn}.pdf";
        $fallbackName = str_replace('%', '', Str::ascii($downloadName));

        if ($reportCard->pdf_path) {
            $disk = $this->storage->diskFor($reportCard->pdf_path);
            if ($disk && Storage::disk($disk)->exists($reportCard->pdf_path)) {
                $cachedBinary = (string) Storage::disk($disk)->get($reportCard->pdf_path);
                if ($cachedBinary !== '') {
                    return new Response($cachedBinary, 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $downloadName, $fallbackName),
                        'Content-Length' => strlen($cachedBinary),
                    ]);
                }
            }
        }

        $groupedGrades = $this->getGroupedGradesForReportCard($reportCard);
        $meta = $this->buildPdfReportMetadata($reportCard);
        $service = $this;
        $verifyUrl = route('public.verify.search', ['token' => $reportCard->verification_token]);
        $qrDataUri = $this->qr->dataUri($verifyUrl, 96);
        $logoDataUri = $this->qr->publicImageDataUri($reportCard->school?->logo_path);
        $stampDataUri = $this->qr->publicImageDataUri($reportCard->school?->stamp_path);

        $hmSigPath = $reportCard->headmaster_signature_path;
        if (! $hmSigPath) {
            $sameHeadmaster = ! $reportCard->headmaster_name
                || ! $reportCard->school?->headmaster_name
                || strcasecmp(trim($reportCard->headmaster_name), trim($reportCard->school->headmaster_name)) === 0;
            $hmSigPath = $sameHeadmaster ? $reportCard->school?->headmaster_signature_path : null;
        }
        $signatureDataUri = $this->qr->publicImageDataUri($hmSigPath);
        $homeroomSignatureDataUri = $this->qr->publicImageDataUri($reportCard->homeroomTeacher?->signature_path);

        $pdf = Pdf::loadView('pdf.report-card', compact(
            'reportCard',
            'groupedGrades',
            'meta',
            'service',
            'verifyUrl',
            'qrDataUri',
            'logoDataUri',
            'stampDataUri',
            'signatureDataUri',
            'homeroomSignatureDataUri'
        ))->setPaper('a4', 'portrait');

        $binary = $pdf->output();
        $storagePath = "schools/{$reportCard->school_id}/rapor/rapor-{$reportCard->student->nisn}-{$reportCard->academic_year_id}.pdf";
        $this->storage->putContent($storagePath, $binary, $reportCard->school_id);
        if ($reportCard->pdf_path !== $storagePath) {
            $reportCard->update(['pdf_path' => $storagePath]);
        }

        return new Response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $downloadName, $fallbackName),
            'Content-Length' => strlen($binary),
        ]);
    }

    protected function inferSchoolCity(?School $school): string
    {
        $address = trim((string) ($school?->address ?? ''));
        if ($address !== '' && preg_match('/(?:Kab\.|Kabupaten|Kota)\s+([A-Za-z\s]+?)(?:,|\d|$)/iu', $address, $m)) {
            return trim($m[1]);
        }
        if ($address !== '' && str_contains($address, ',')) {
            $last = trim((string) collect(explode(',', $address))->last());
            $cleaned = trim((string) preg_replace('/\b\d{5}\b/', '', $last));
            if ($cleaned !== '' && mb_strlen($cleaned) <= 40) {
                return $cleaned;
            }
        }

        return 'Garut';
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

    protected function subjectSortWeight(Subject $subject, string $group): int
    {
        $code = strtoupper((string) $subject->code);
        $name = strtolower((string) $subject->name);

        if ($group === 'umum') {
            if (str_contains($code, '-PAI-') || str_contains($name, 'agama')) {
                return 10;
            }
            if (str_contains($code, '-PKN-') || str_contains($name, 'pancasila')) {
                return 20;
            }
            if (str_contains($code, '-BIND-') || str_contains($name, 'indonesia')) {
                return 30;
            }
            if (str_contains($code, '-PJOK-') || str_contains($name, 'jasmani')) {
                return 40;
            }
            if (str_contains($code, '-SEJ-') || str_contains($name, 'sejarah')) {
                return 50;
            }
            if (str_contains($code, '-SBD-') || str_contains($name, 'seni')) {
                return 60;
            }
            if (str_contains($code, '-BJER-') || str_contains($code, '-BJEP-') || str_contains($name, 'jerman') || str_contains($name, 'jepang')) {
                return 70;
            }
            if (str_contains($code, '-BSUN-') || str_contains($name, 'sunda') || str_contains($name, 'muatan lokal')) {
                return 80;
            }

            return 900 + (int) $subject->id;
        }

        if (str_contains($code, '-MTK-') || str_contains($name, 'matematika')) {
            return 10;
        }
        if (str_contains($code, '-BING-') || str_contains($name, 'inggris')) {
            return 20;
        }
        if (str_contains($code, '-INF-') || str_contains($name, 'informatika')) {
            return 30;
        }
        if (str_contains($code, '-IPAS-') || str_contains($name, 'ilmu pengetahuan alam')) {
            return 40;
        }
        if (str_contains($code, '-DDPK-') || str_contains($name, 'dasar-dasar program keahlian')) {
            return 50;
        }
        if (str_contains($code, '-KK-') || str_contains($name, 'konsentrasi keahlian')) {
            return 60;
        }
        if (str_contains($code, '-PKK-') || str_contains($name, 'kreatif dan kewirausahaan')) {
            return 70;
        }
        if (str_contains($code, '-PKL-') || str_contains($name, 'praktik kerja lapangan')) {
            return 80;
        }
        if (str_contains($code, '-MPP-') || str_contains($name, 'pilihan')) {
            return 90;
        }

        return 900 + (int) $subject->id;
    }

    protected function normalizePdfText(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        $clean = str_replace(
            ["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{2013}", "\u{2014}", "\u{2026}"],
            ["'", "'", '"', '"', '-', '-', '...'],
            $text
        );

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }
}
