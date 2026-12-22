<?php

namespace App\Exports;

use App\Exports\Sheets\CleanRaportAuditSheet;
use App\Exports\Sheets\CleanRaportLegerSheet;
use App\Exports\Sheets\CleanRaportStudentsSheet;
use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CleanRaportWorkbookExport implements WithMultipleSheets
{
    public function __construct(
        protected School $school,
        protected ?int $classId = null,
        protected ?int $majorId = null,
        protected array $auditNotes = [],
        protected bool $onlyImportedCohort = false
    ) {}

    public function sheets(): array
    {
        $sheets = [
            new CleanRaportStudentsSheet($this->school, $this->classId, $this->majorId, $this->onlyImportedCohort),
        ];

        $yearIds = ReportCard::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->when($this->classId, fn ($q) => $q->where('class_id', $this->classId))
            ->when($this->majorId, fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('major_id', $this->majorId)))
            ->distinct()
            ->pluck('academic_year_id');

        $years = AcademicYear::withoutGlobalScopes()
            ->whereIn('id', $yearIds)
            ->orderBy('name')
            ->orderByRaw("CASE WHEN semester = 'ganjil' THEN 1 ELSE 2 END")
            ->get();

        $semIndex = 0;
        foreach ($years as $year) {
            $classIds = ReportCard::withoutGlobalScopes()
                ->where('school_id', $this->school->id)
                ->where('academic_year_id', $year->id)
                ->when($this->classId, fn ($q) => $q->where('class_id', $this->classId))
                ->when($this->majorId, fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('major_id', $this->majorId)))
                ->distinct()
                ->pluck('class_id');

            foreach ($classIds as $cid) {
                $cls = SchoolClass::withoutGlobalScopes()->find($cid);
                if (! $cls) {
                    continue;
                }
                $semIndex++;
                $sheets[] = new CleanRaportLegerSheet($this->school, $year, $cls, $semIndex);
            }
        }

        if (! empty($this->auditNotes)) {
            $sheets[] = new CleanRaportAuditSheet($this->auditNotes);
        }

        return $sheets;
    }
}
