<?php

namespace App\Services;

use App\Models\School;
use App\Models\User;

class TenantContext
{
    protected ?int $schoolId = null;

    protected ?School $school = null;

    public function setSchool(?School $school): void
    {
        $this->school = $school;
        $this->schoolId = $school?->id;
        $this->applySchoolTimezone($school);
    }

    public function applySchoolTimezone(?School $school = null): void
    {
        $tz = ($school ?? $this->school)?->timezone;
        if (in_array($tz, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true)) {
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
        }
    }

    public function setSchoolId(?int $schoolId): void
    {
        $this->schoolId = $schoolId;
        $this->school = null;
    }

    public function schoolId(): ?int
    {
        if ($this->schoolId !== null) {
            return $this->schoolId;
        }

        if (auth()->check()) {
            /** @var User $user */
            $user = auth()->user();

            if (! $user->isSuperAdmin() && $user->school_id) {
                return (int) $user->school_id;
            }
        }

        return null;
    }

    public function school(): ?School
    {
        if ($this->school !== null) {
            return $this->school;
        }

        $id = $this->schoolId();

        if (! $id) {
            return null;
        }

        return $this->school = School::find($id);
    }

    public function clear(): void
    {
        $this->schoolId = null;
        $this->school = null;
    }
}
