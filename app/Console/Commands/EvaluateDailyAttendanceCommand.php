<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\AttendanceReconciliationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class EvaluateDailyAttendanceCommand extends Command
{
    protected $signature = 'attendance:evaluate-daily {--end-of-day : Finalize tidak_checkout status} {--force : Ignore per-school cutoff window}';

    protected $description = 'Evaluasi Auto-Alfa dan rekonsiliasi status presensi 2-lapis harian seluruh SMK aktif.';

    public function handle(AttendanceReconciliationService $service): int
    {
        $endOfDay = (bool) $this->option('end-of-day');
        $force = (bool) $this->option('force');
        $mode = $endOfDay ? 'eod' : 'alfa';
        $total = 0;

        School::where('is_active', true)->each(function (School $school) use ($service, $endOfDay, $force, $mode, &$total) {
            $tz = $school->timezone ?: 'Asia/Jakarta';
            $now = Carbon::now($tz);
            $date = $now->copy()->startOfDay();
            $dateStr = $date->toDateString();

            if (! $force) {
                $cutoffKey = $endOfDay ? 'checkout_end' : 'alfa_cutoff';
                $cutoffDefault = $endOfDay ? '18:00' : '09:00';
                $cutoffTime = (string) $school->setting($cutoffKey, $cutoffDefault);
                if ($now->format('H:i') < $cutoffTime) {
                    return;
                }

                $guardKey = "vokalearn:att_eval:{$school->id}:{$dateStr}:{$mode}";
                if (! Cache::add($guardKey, true, 86400)) {
                    return;
                }
            }

            $count = $service->evaluateSchoolDaily($school, $date, $endOfDay);
            $total += $count;
        });

        $this->info("Evaluasi presensi selesai untuk {$total} siswa aktif.");

        return self::SUCCESS;
    }
}
