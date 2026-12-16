<?php

use App\Http\Controllers\Api\VokaTrackIntegrationController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::connection()->getPdo();

        return response()->json([
            'status' => 'ok',
            'app' => config('vokalearn.name', 'VokaLearn'),
            'database' => 'connected',
            'timestamp' => now()->toIso8601String(),
        ]);
    } catch (Throwable) {
        return response()->json([
            'status' => 'degraded',
            'app' => config('vokalearn.name', 'VokaLearn'),
            'database' => 'unreachable',
            'timestamp' => now()->toIso8601String(),
        ], 503);
    }
});

Route::middleware(['throttle:60,1', 'vokatrack.api'])->prefix('vokatrack')->name('api.vokatrack.')->group(function () {
    Route::get('/schools/{npsn}/master', [VokaTrackIntegrationController::class, 'exportMasterAndReadiness'])->name('master');
    Route::post('/pkl-status', [VokaTrackIntegrationController::class, 'syncPklStatus'])->name('status');
    Route::post('/pkl-result', [VokaTrackIntegrationController::class, 'syncPklResult'])->name('result');
});
