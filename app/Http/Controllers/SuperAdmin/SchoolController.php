<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ImpersonationService;
use App\Services\SchoolStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function index(SchoolStorageService $storage): View
    {
        $schools = School::withCount(['students', 'teachers'])->latest()->paginate(15);
        $schools->getCollection()->transform(function (School $school) use ($storage) {
            $school->used_storage_mb = $storage->usedMegabytes($school->id);

            return $school;
        });

        return view('super-admin.schools.index', compact('schools'));
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'npsn' => ['required', 'string', 'max:20', 'unique:schools,npsn'],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'max_students' => ['required', 'integer', 'min:50', 'max:10000'],
            'storage_quota_mb' => ['required', 'integer', 'min:500', 'max:102400'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:6'],
        ]);

        $school = DB::transaction(function () use ($data, $audit) {
            $adminEmail = strtolower(trim($data['admin_email']));
            $schoolEmail = ! empty($data['email']) ? strtolower(trim($data['email'])) : $adminEmail;

            $school = School::create([
                'npsn' => $data['npsn'],
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $schoolEmail,
                'timezone' => $data['timezone'],
                'max_students' => $data['max_students'],
                'storage_quota_mb' => $data['storage_quota_mb'],
                'is_active' => true,
            ]);

            foreach (config('vokalearn.default_school_settings') as $key => $val) {
                SchoolSetting::create([
                    'school_id' => $school->id,
                    'key' => $key,
                    'value' => $val,
                ]);
            }

            AcademicYear::create([
                'school_id' => $school->id,
                'name' => now()->year.'/'.(now()->year + 1),
                'semester' => 'ganjil',
                'is_active' => true,
            ]);

            User::create([
                'school_id' => $school->id,
                'name' => $data['admin_name'],
                'email' => $adminEmail,
                'password' => Hash::make($data['admin_password']),
                'role' => 'admin-sekolah',
                'is_active' => true,
            ]);

            $audit->record('school.created', $school, newValues: ['npsn' => $school->npsn, 'name' => $school->name], schoolId: $school->id);

            return $school;
        });

        return back()->with('success', "Sekolah {$school->name} berhasil didaftarkan beserta akun Admin Sekolah.");
    }

    public function toggleStatus(School $school, AuditService $audit): RedirectResponse
    {
        $old = $school->is_active;
        $school->update(['is_active' => ! $old]);
        $audit->record('school.status_toggled', $school, ['is_active' => $old], ['is_active' => $school->is_active], $school->id);

        return back()->with('success', "Status {$school->name} diperbarui.");
    }

    public function updateQuota(Request $request, School $school, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'max_students' => ['required', 'integer', 'min:50', 'max:20000'],
            'storage_quota_mb' => ['required', 'integer', 'min:500', 'max:204800'],
        ]);

        $old = ['max_students' => $school->max_students, 'storage_quota_mb' => $school->storage_quota_mb];
        $school->update($data);
        $audit->record('school.quota_updated', $school, $old, $data, $school->id);

        return back()->with('success', "Kuota {$school->name} berhasil diperbarui.");
    }

    public function update(Request $request, School $school, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
        ]);

        if (! empty($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }
        $old = $school->only(['name', 'address', 'phone', 'email', 'timezone']);
        $school->update($data);
        $audit->record('school.profile_updated', $school, $old, $data, $school->id);

        return back()->with('success', "Profil {$school->name} diperbarui.");
    }

    public function impersonate(School $school, ImpersonationService $impersonation): RedirectResponse
    {
        $targetAdmin = User::where('school_id', $school->id)
            ->where('role', 'admin-sekolah')
            ->where('is_active', true)
            ->first();

        if (! $targetAdmin) {
            return back()->with('error', 'Sekolah ini belum memiliki Admin Sekolah aktif.');
        }

        $impersonation->start(auth()->user(), $targetAdmin);

        return redirect()->route($targetAdmin->dashboardRouteName())
            ->with('success', "Anda masuk sebagai Admin Sekolah {$school->name}.");
    }
}
