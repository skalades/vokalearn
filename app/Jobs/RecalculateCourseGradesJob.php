<?php

namespace App\Jobs;

use App\Models\CourseClass;
use App\Services\GradeCalculationService;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalculateCourseGradesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public int $courseClassId,
        public int $schoolId
    ) {}

    public function handle(GradeCalculationService $calc, TenantContext $tenant): void
    {
        try {
            $courseClass = CourseClass::withoutGlobalScopes()->with(['school', 'subject'])->find($this->courseClassId);
            if (! $courseClass) {
                return;
            }

            if ($courseClass->school) {
                $tenant->setSchool($courseClass->school);
            }

            $calc->recalculateForCourseClass($courseClass);
        } finally {
            $tenant->clear();
        }
    }
}
