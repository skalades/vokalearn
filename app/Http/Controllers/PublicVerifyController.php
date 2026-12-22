<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ReportCard;
use App\Models\Student;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicVerifyController extends Controller
{
    public function search(Request $request): View
    {
        $token = trim((string) $request->query('token', ''));

        $certificate = $token !== ''
            ? Certificate::withoutGlobalScopes()
                ->with(['school', 'student.user', 'major', 'kajurApprover'])
                ->where('verification_token', $token)
                ->whereHas('school', fn ($q) => $q->where('is_active', true))
                ->first()
            : null;

        $reportCard = (! $certificate && $token !== '')
            ? ReportCard::withoutGlobalScopes()
                ->with(['school', 'academicYear', 'student.user', 'schoolClass'])
                ->where('verification_token', $token)
                ->whereHas('school', fn ($q) => $q->where('is_active', true))
                ->first()
            : null;

        return view('public.verify', compact('token', 'certificate', 'reportCard'));
    }

    public function portfolio(string $nisn, QrCodeService $qr): View
    {
        $student = Student::withoutGlobalScopes()
            ->with(['school', 'user', 'major', 'currentClass'])
            ->where('nisn', $nisn)
            ->whereHas('school', fn ($q) => $q->where('is_active', true))
            ->firstOrFail();

        $portfolios = AssignmentSubmission::withoutGlobalScopes()
            ->with('assignment.module.courseClass.subject')
            ->where('student_id', $student->id)
            ->where('is_portfolio', true)
            ->latest('graded_at')
            ->get();

        $certificates = Certificate::withoutGlobalScopes()
            ->with('major')
            ->where('student_id', $student->id)
            ->latest('issued_at')
            ->get();

        $pklReport = ReportCard::withoutGlobalScopes()
            ->with('academicYear')
            ->where('student_id', $student->id)
            ->whereNotNull('pkl_summary')
            ->released()
            ->chronologicalDesc()
            ->first();

        $portfolioQrDataUri = $qr->dataUri(route('public.portfolio', $student->nisn), 96);

        return view('public.portfolio', compact('student', 'portfolios', 'certificates', 'pklReport', 'portfolioQrDataUri'));
    }
}
