<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Http\Controllers\Controller;
use App\Jobs\SyncVokaTrackMasterJob;
use App\Models\AcademicHoliday;
use App\Models\Announcement;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\WhatsappLog;
use App\Services\SchoolStorageService;
use App\Services\TenantContext;
use App\Services\VokaTrackIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolSettingsController extends Controller
{
    public function index(): View
    {
        $school = app(TenantContext::class)->school();

        return view('admin.settings.index', [
            'school' => $school,
            'holidays' => AcademicHoliday::orderBy('holiday_date')->get(),
            'announcements' => Announcement::latest('published_at')->get(),
            'whatsappLogs' => WhatsappLog::latest()->limit(25)->get(),
        ]);
    }

    public function updateProfile(Request $request, SchoolStorageService $storage): RedirectResponse
    {
        $school = app(TenantContext::class)->school();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'headmaster_name' => ['nullable', 'string', 'max:120'],
            'headmaster_nip' => ['nullable', 'string', 'max:40'],
            'timezone' => ['required', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'geofence_radius_meters' => ['required', 'integer', 'min:20', 'max:2000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'stamp' => ['nullable', 'image', 'max:2048'],
            'headmaster_signature' => ['nullable', 'image', 'max:2048'],
            'checkin_start' => ['nullable', 'date_format:H:i'],
            'checkin_late' => ['nullable', 'date_format:H:i'],
            'alfa_cutoff' => ['nullable', 'date_format:H:i'],
            'checkout_start' => ['nullable', 'date_format:H:i'],
            'checkout_end' => ['nullable', 'date_format:H:i'],
            'geofence_enabled' => ['nullable', 'boolean'],
            'face_recognition_enabled' => ['nullable', 'boolean'],
            'school_days' => ['nullable', 'in:5,6'],
        ]);

        if (
            $request->boolean('face_recognition_enabled')
            && app()->isProduction()
            && trim((string) config('vokalearn.face_recognition.sidecar_url')) === ''
        ) {
            return back()->with('error', 'Pengenalan wajah AI belum dapat diaktifkan di produksi sebelum layanan FACE_RECOGNITION_SIDECAR_URL terkonfigurasi.');
        }

        if ($request->hasFile('logo')) {
            $newLogo = $storage->storeFile($request->file('logo'), $school->id, 'branding', public: true);
            $storage->deleteFile($school->logo_path);
            $data['logo_path'] = $newLogo;
        }
        if ($request->hasFile('stamp')) {
            $newStamp = $storage->storeFile($request->file('stamp'), $school->id, 'branding', public: false);
            $storage->deleteFile($school->stamp_path);
            $data['stamp_path'] = $newStamp;
        }
        if ($request->hasFile('headmaster_signature')) {
            $newSig = $storage->storeFile($request->file('headmaster_signature'), $school->id, 'branding', public: false);
            $storage->deleteFile($school->headmaster_signature_path);
            $data['headmaster_signature_path'] = $newSig;
        }

        $settingKeys = ['checkin_start', 'checkin_late', 'alfa_cutoff', 'checkout_start', 'checkout_end', 'school_days'];
        $school->update(collect($data)->except(array_merge(['logo', 'stamp', 'headmaster_signature', 'geofence_enabled', 'face_recognition_enabled'], $settingKeys))->all());

        if ($request->hasFile('logo') || $request->hasFile('stamp') || $request->hasFile('headmaster_signature') || isset($data['headmaster_name']) || isset($data['headmaster_nip'])) {
            ReportCard::where('school_id', $school->id)->whereNotNull('pdf_path')->update(['pdf_path' => null]);
        }

        foreach ($settingKeys as $key) {
            if (! empty($data[$key])) {
                SchoolSetting::updateOrCreate(['school_id' => $school->id, 'key' => $key], ['value' => $data[$key]]);
            }
        }

        SchoolSetting::updateOrCreate(
            ['school_id' => $school->id, 'key' => 'geofence_enabled'],
            ['value' => $request->boolean('geofence_enabled') ? '1' : '0']
        );
        SchoolSetting::updateOrCreate(
            ['school_id' => $school->id, 'key' => 'face_recognition_enabled'],
            ['value' => $request->boolean('face_recognition_enabled') ? '1' : '0']
        );

        School::flushSettingsMemo($school->id);

        return back()->with('success', 'Pengaturan sekolah berhasil diperbarui.');
    }

    public function destroyHoliday(AcademicHoliday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', 'Hari libur akademik dihapus.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pengumuman dihapus.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:libur_nasional,libur_sekolah,ujian'],
        ]);

        AcademicHoliday::updateOrCreate(
            ['school_id' => app(TenantContext::class)->schoolId(), 'holiday_date' => $data['holiday_date']],
            $data
        );

        return back()->with('success', 'Hari libur akademik ditambahkan (dikecualikan dari Auto-Alfa).');
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        Announcement::create([
            'created_by' => auth()->id(),
            'title' => $data['title'],
            'body' => $data['body'],
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => now(),
        ]);

        return back()->with('success', 'Pengumuman sekolah dipublikasikan.');
    }

    public function syncVokaTrack(VokaTrackIntegrationService $vokaTrack): RedirectResponse
    {
        $school = app(TenantContext::class)->school();
        if (Student::where('status', 'aktif')->count() > 100 && rtrim((string) config('vokalearn.vokatrack.api_url'), '/') !== '') {
            SyncVokaTrackMasterJob::dispatch($school->id);

            return back()->with('success', 'Sinkronisasi master data & kesiapan PKL ke VokaTrack dijadwalkan di antrean latar belakang.');
        }

        $result = $vokaTrack->pushMasterToVokaTrack($school);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
