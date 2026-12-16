<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\TenantContext;
use App\Services\VokaTrackIntegrationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncVokaTrackMasterJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [15, 60, 180];

    public function __construct(public int $schoolId) {}

    public function handle(VokaTrackIntegrationService $vokaTrack, TenantContext $tenant): void
    {
        $school = School::find($this->schoolId);
        if (! $school) {
            return;
        }

        $tenant->setSchool($school);

        try {
            $result = $vokaTrack->pushMasterToVokaTrack($school);
            if (! $result['ok']) {
                Log::warning("SyncVokaTrackMasterJob gagal untuk sekolah #{$school->id}: {$result['message']}");
            }
        } finally {
            $tenant->clear();
        }
    }
}
