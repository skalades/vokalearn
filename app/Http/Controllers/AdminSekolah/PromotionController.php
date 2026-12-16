<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AcademicPromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function index(Request $request): View
    {
        $classes = SchoolClass::with('major')->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $selectedClass = $request->integer('source_class_id')
            ? SchoolClass::with(['major', 'students' => fn ($q) => $q->where('status', 'aktif')->with('user')])->find($request->integer('source_class_id'))
            : null;

        return view('admin.promotions.index', [
            'academicYears' => AcademicYear::orderByDesc('id')->get(),
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'alumniCount' => Student::where('status', 'lulus')->count(),
        ]);
    }

    public function process(Request $request, AcademicPromotionService $promotionService): RedirectResponse
    {
        $data = $request->validate([
            'target_academic_year_id' => ['required', $this->tenantExists('academic_years')],
            'source_class_id' => ['required', $this->tenantExists('classes')],
            'target_class_id' => ['nullable', $this->tenantExists('classes')],
            'decisions' => ['nullable', 'array'],
        ]);

        $targetYear = AcademicYear::findOrFail($data['target_academic_year_id']);
        $sourceClass = SchoolClass::with('major')->findOrFail($data['source_class_id']);
        $targetClass = ! empty($data['target_class_id']) ? SchoolClass::findOrFail($data['target_class_id']) : null;

        $summary = $promotionService->processClassPromotion(
            targetYear: $targetYear,
            sourceClass: $sourceClass,
            targetClass: $targetClass,
            decisions: $data['decisions'] ?? []
        );

        return redirect()->route('admin.promotions.index')
            ->with('success', "Proses kenaikan kelas selesai — Naik: {$summary['promoted']}, Tinggal: {$summary['retained']}, Lulus/Alumni: {$summary['graduated']}, Mutasi: {$summary['mutated']}.");
    }

    public function cloneSchedules(Request $request, AcademicPromotionService $promotionService): RedirectResponse
    {
        $data = $request->validate([
            'source_academic_year_id' => ['required', $this->tenantExists('academic_years')],
            'target_academic_year_id' => ['required', $this->tenantExists('academic_years')],
        ]);

        $sourceYear = AcademicYear::findOrFail($data['source_academic_year_id']);
        $targetYear = AcademicYear::findOrFail($data['target_academic_year_id']);

        $stats = $promotionService->cloneScheduleStructure($sourceYear, $targetYear);

        return redirect()->route('admin.promotions.index')
            ->with('success', "Clone struktur selesai: {$stats['courses']} kelas mapel dan {$stats['schedules']} slot jadwal disalin ke {$targetYear->label}.");
    }
}
