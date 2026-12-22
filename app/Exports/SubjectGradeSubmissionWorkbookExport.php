<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SubjectGradeSubmissionWorkbookExport implements WithMultipleSheets
{
    /**
     * @param  Collection<int, array{subject: string, teacher: string, total_students: int, locked_count: int, average: float|null, status: string}>  $summaryRows
     * @param  array<int, SubjectGradeSheetTemplateExport>  $subjectSheets
     */
    public function __construct(
        protected string $className,
        protected string $academicYearName,
        protected string $semester,
        protected Collection $summaryRows,
        protected array $subjectSheets,
        protected string $schoolName = 'SMK',
    ) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return array_merge(
            [
                new SubjectGradeSubmissionSummaryExport(
                    className: $this->className,
                    academicYearName: $this->academicYearName,
                    semester: $this->semester,
                    summaryRows: $this->summaryRows,
                    schoolName: $this->schoolName,
                ),
            ],
            $this->subjectSheets
        );
    }
}
