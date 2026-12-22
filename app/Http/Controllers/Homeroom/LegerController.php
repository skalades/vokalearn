<?php

namespace App\Http\Controllers\Homeroom;

use App\Exports\HomeroomCohortLegerExport;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\HomeroomLegerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class LegerController extends Controller
{
    public function index(Request $request, HomeroomLegerService $service): View
    {
        $user = auth()->user();
        $homeroomClasses = $service->resolveAccessibleClasses($user);

        $selectedClass = $request->filled('class_id')
            ? $homeroomClasses->firstWhere('id', $request->integer('class_id'))
            : $homeroomClasses->first();

        if ($request->filled('class_id') && ! $selectedClass) {
            abort(403, 'Anda tidak berwenang mengakses buku leger rombel tersebut.');
        }

        if ($selectedClass) {
            $this->authorize('manageHomeroom', $selectedClass);
        }

        $workbook = $service->buildWorkbookData(
            user: $user,
            selectedClass: $selectedClass,
            accessibleClasses: $homeroomClasses,
            requestedSheet: $request->query('sheet'),
            requestedSemester: $request->query('semester'),
            requestedYearId: $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null
        );

        return view('homeroom.leger.index', array_merge($workbook, [
            'homeroomClasses' => $homeroomClasses,
        ]));
    }

    public function update(Request $request, HomeroomLegerService $service): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'academic_year_id' => ['required', $this->tenantExists('academic_years')],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'reason' => ['required', 'string', 'max:500'],
            'grades' => ['nullable', 'array'],
            'descriptions' => ['nullable', 'array'],
            'attendance' => ['nullable', 'array'],
            'decisions' => ['nullable', 'array'],
        ]);

        $selectedClass = SchoolClass::with('major')->findOrFail($data['class_id']);
        $this->authorize('manageHomeroom', $selectedClass);

        $academicYear = AcademicYear::findOrFail($data['academic_year_id']);

        $stats = $service->saveBatchLegerUpdates(
            selectedClass: $selectedClass,
            academicYear: $academicYear,
            targetGradeLevel: (int) $data['grade_level'],
            payload: $data,
            actor: auth()->user()
        );

        $totalChanges = $stats['grades_updated'] + $stats['grades_created'] + $stats['descriptions_updated'] + $stats['report_cards_updated'];

        $redirectParams = [
            'class_id' => $selectedClass->id,
            'sheet' => (string) $data['grade_level'],
            'academic_year_id' => $academicYear->id,
        ];

        if ($totalChanges === 0) {
            return redirect()
                ->route('homeroom.leger.index', $redirectParams)
                ->with('info', 'Tidak ada perubahan nilai atau kehadiran baru yang disimpan.');
        }

        $parts = [];
        if ($stats['grades_updated'] > 0) {
            $parts[] = "{$stats['grades_updated']} nilai diperbarui";
        }
        if ($stats['grades_created'] > 0) {
            $parts[] = "{$stats['grades_created']} nilai baru ditambahkan";
        }
        if ($stats['descriptions_updated'] > 0) {
            $parts[] = "{$stats['descriptions_updated']} deskripsi capaian diperbarui";
        }
        if ($stats['report_cards_updated'] > 0) {
            $parts[] = "{$stats['report_cards_updated']} data kehadiran/keputusan diperbarui";
        }

        return redirect()
            ->route('homeroom.leger.index', $redirectParams)
            ->with('success', 'Buku leger berhasil disimpan ('.implode(', ', $parts).') dan tercatat di Audit Log.');
    }

    public function addSubjectColumn(Request $request, HomeroomLegerService $service): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'academic_year_id' => ['required', $this->tenantExists('academic_years')],
            'grade_level' => ['required', 'integer', 'in:10,11,12,13'],
            'subject_id' => ['required', $this->tenantExists('subjects')],
        ]);

        $selectedClass = SchoolClass::with('major')->findOrFail($data['class_id']);
        $this->authorize('manageHomeroom', $selectedClass);

        $academicYear = AcademicYear::findOrFail($data['academic_year_id']);
        $subject = Subject::findOrFail($data['subject_id']);

        $service->addCurriculumSubjectColumn(
            selectedClass: $selectedClass,
            academicYear: $academicYear,
            targetGradeLevel: (int) $data['grade_level'],
            subject: $subject,
            actor: auth()->user()
        );

        return redirect()
            ->route('homeroom.leger.index', [
                'class_id' => $selectedClass->id,
                'sheet' => (string) $data['grade_level'],
                'academic_year_id' => $academicYear->id,
            ])
            ->with('success', "Kolom mata pelajaran {$subject->name} ditambahkan ke buku leger.");
    }

    public function exportExcel(Request $request, HomeroomLegerService $service): Response
    {
        $user = auth()->user();
        $homeroomClasses = $service->resolveAccessibleClasses($user);

        $selectedClass = $request->filled('class_id')
            ? $homeroomClasses->firstWhere('id', $request->integer('class_id'))
            : $homeroomClasses->first();

        if (! $selectedClass) {
            abort(403, 'Kelas perwalian tidak ditemukan.');
        }

        $this->authorize('manageHomeroom', $selectedClass);

        $tmpDir = storage_path('framework/cache/laravel-excel');
        File::ensureDirectoryExists($tmpDir);
        config(['excel.temporary_files.local_path' => $tmpDir]);

        $slug = Str::slug($selectedClass->name);
        $filename = "buku-leger-{$slug}-".now()->format('Ymd-His').'.xlsx';
        $rawBinary = Excel::raw(
            new HomeroomCohortLegerExport($user, $selectedClass, $service),
            ExcelWriter::XLSX
        );

        return response($rawBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
