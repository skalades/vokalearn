<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class CheckProductionReadinessCommand extends Command
{
    protected $signature = 'vokalearn:check-production {--strict : Exit with failure code if production warnings exist}';

    protected $description = 'Audit kesiapan lingkungan, database, storage, queue, scheduler, dan integrasi VokaLearn untuk produksi.';

    public function handle(): int
    {
        $rows = [];
        $hasFailure = false;
        $hasWarning = false;

        $record = function (string $item, string $status, string $detail) use (&$rows, &$hasFailure, &$hasWarning) {
            if ($status === 'FAIL') {
                $hasFailure = true;
            } elseif ($status === 'WARN') {
                $hasWarning = true;
            }
            $rows[] = [$item, $status, $detail];
        };

        // 1. APP_KEY
        $appKey = (string) config('app.key', '');
        $record(
            'APP_KEY',
            $appKey !== '' ? 'OK' : 'FAIL',
            $appKey !== '' ? 'Terkonfigurasi' : 'APP_KEY kosong (jalankan php artisan key:generate)'
        );

        // 2. APP_ENV & APP_DEBUG
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        $record(
            'APP_ENV / APP_DEBUG',
            ($env === 'production' && ! $debug) ? 'OK' : 'WARN',
            "env={$env}, debug=".($debug ? 'true' : 'false').(($env !== 'production' || $debug) ? ' (untuk produksi set APP_ENV=production & APP_DEBUG=false)' : '')
        );

        // 3. Timezone
        $tz = (string) config('app.timezone');
        $record(
            'APP_TIMEZONE',
            in_array($tz, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true) ? 'OK' : 'WARN',
            "timezone={$tz}"
        );

        // 4. Database connection & core tables
        try {
            DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $hasJobsTable = Schema::hasTable('jobs');
            $hasSchoolsTable = Schema::hasTable('schools');

            $record(
                'Database',
                ($hasJobsTable && $hasSchoolsTable) ? 'OK' : 'FAIL',
                "driver={$driver}, tabel inti=".($hasSchoolsTable ? 'ada' : 'belum migrasi').', jobs='.($hasJobsTable ? 'ada' : 'belum ada')
            );
        } catch (\Throwable $e) {
            $record('Database', 'FAIL', 'Koneksi gagal: '.$e->getMessage());
        }

        // 5. Storage symlink & writability
        $storageLinkExists = File::exists(public_path('storage'));
        $publicStorageWritable = File::isWritable(storage_path('app/public'));
        $record(
            'Storage & Symlink',
            ($storageLinkExists && $publicStorageWritable) ? 'OK' : 'WARN',
            'public/storage='.($storageLinkExists ? 'tersedia' : 'belum ada (jalankan php artisan storage:link)').', writable='.($publicStorageWritable ? 'ya' : 'tidak')
        );

        // 6. Queue driver
        $queueConn = (string) config('queue.default');
        $record(
            'Queue Driver',
            $queueConn !== 'sync' ? 'OK' : 'WARN',
            "driver={$queueConn}".($queueConn === 'sync' ? ' (gunakan database/redis + queue:work di produksi)' : '')
        );

        // 7. WhatsApp & VokaTrack Integration
        $waProvider = (string) config('vokalearn.whatsapp.provider', 'log');
        $waUrl = (string) config('vokalearn.whatsapp.url', '');
        $waStatus = ($waProvider === 'webhook' && $waUrl === '') ? 'FAIL' : ($waProvider === 'log' ? 'WARN' : 'OK');
        $record(
            'WhatsApp Gateway',
            $waStatus,
            "provider={$waProvider}".($waProvider === 'log' ? ' (mode log lokal)' : ($waUrl !== '' ? ' (webhook siap)' : ' (WHATSAPP_GATEWAY_URL kosong!)'))
        );

        $vtUrl = (string) config('vokalearn.vokatrack.api_url', '');
        $vtToken = (string) config('vokalearn.vokatrack.api_token', '');
        $vtStatus = ($vtUrl !== '' && $vtToken === '') ? 'FAIL' : (($vtUrl === '' && $vtToken === '') ? 'WARN' : 'OK');
        $record(
            'Integrasi VokaTrack',
            $vtStatus,
            $vtToken !== '' ? 'API token terkonfigurasi' : 'VOKATRACK_API_TOKEN belum diisi'
        );

        $this->table(['Komponen', 'Status', 'Keterangan'], $rows);

        if ($hasFailure || ($this->option('strict') && $hasWarning)) {
            $this->error('Audit kesiapan produksi menemukan masalah yang perlu ditindaklanjuti.');

            return self::FAILURE;
        }

        $this->info('Audit kesiapan produksi selesai.');

        return self::SUCCESS;
    }
}
