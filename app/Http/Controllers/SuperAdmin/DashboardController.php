<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\SchoolStorageService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SchoolStorageService $storage): View
    {
        $schools = School::withCount(['students', 'teachers', 'users'])->latest()->get()->map(function (School $school) use ($storage) {
            $school->used_storage_mb = $storage->usedMegabytes($school->id);

            return $school;
        });

        $stats = [
            'total_schools' => School::count(),
            'active_schools' => School::where('is_active', true)->count(),
            'total_students' => Student::withoutGlobalScopes()->count(),
            'total_teachers' => Teacher::withoutGlobalScopes()->count(),
        ];

        $recentAudits = AuditLog::with(['actor', 'school'])->latest('created_at')->limit(10)->get();

        return view('super-admin.dashboard', compact('schools', 'stats', 'recentAudits'));
    }
}
