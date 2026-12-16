<?php

namespace App\Jobs;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateClassReportCardsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public int $schoolClassId,
        public int $academicYearId,
        public int $schoolId
    ) {}

    public function handle(ReportCardService $service, TenantContext $tenant): void
    {
        try {
            $schoolClass = SchoolClass::withoutGlobalScopes()->with(['major', 'school'])->find($this->schoolClassId);
            $academicYear = AcademicYear::withoutGlobalScopes()->find($this->academicYearId);

            if (! $schoolClass || ! $academicYear) {
                return;
            }

            if ($schoolClass->school) {
                $tenant->setSchool($schoolClass->school);
            }

            $service->pullGradesAndGenerateForClass($schoolClass, $academicYear);
        } finally {
            $tenant->clear();
        }
    }
}
