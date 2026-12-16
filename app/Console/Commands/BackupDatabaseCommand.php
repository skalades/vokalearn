<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'db:backup {--keep=14 : Number of daily backups to retain}';

    protected $description = 'Backup database VokaLearn ke storage/app/backups secara terjadwal.';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");
        $driver = (string) ($cfg['driver'] ?? '');
        $stamp = now()->format('Ymd-His');

        if ($driver === 'sqlite') {
            $source = $cfg['database'] ?? null;
            if (! $source || $source === ':memory:' || ! File::exists($source)) {
                $this->warn('Database SQLite tidak ditemukan atau berjalan di memory.');

                return self::SUCCESS;
            }

            $target = "{$dir}/vokalearn-{$stamp}.sqlite";
            try {
                // Atomic online snapshot safe under WAL mode
                $escaped = str_replace("'", "''", $target);
                DB::connection($connection)->statement("VACUUM INTO '{$escaped}'");
            } catch (\Throwable) {
                File::copy($source, $target);
            }

            @chmod($target, 0600);
            $this->pruneOldBackups($dir, (int) $this->option('keep'));
            $this->info("Backup SQLite selesai: {$target}");

            return self::SUCCESS;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $rawTarget = "{$dir}/vokalearn-{$stamp}.sql";
            $result = Process::env([
                'MYSQL_PWD' => (string) ($cfg['password'] ?? ''),
            ])->run([
                'mysqldump',
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
                '-P', (string) ($cfg['port'] ?? '3306'),
                '-u', (string) ($cfg['username'] ?? 'root'),
                "--result-file={$rawTarget}",
                (string) ($cfg['database'] ?? ''),
            ]);

            if ($result->successful() && File::exists($rawTarget)) {
                $finalPath = $this->compressIfPossible($rawTarget);
                @chmod($finalPath, 0600);
                $this->pruneOldBackups($dir, (int) $this->option('keep'));
                $this->info("Backup {$driver} selesai: {$finalPath}");

                return self::SUCCESS;
            }

            if (File::exists($rawTarget)) {
                File::delete($rawTarget);
            }

            $this->error("Backup {$driver} gagal: ".$result->errorOutput());

            return self::FAILURE;
        }

        $this->warn("Driver database [{$connection}] belum didukung untuk backup otomatis.");

        return self::SUCCESS;
    }

    protected function compressIfPossible(string $filePath): string
    {
        if (! function_exists('gzopen')) {
            return $filePath;
        }

        $gzPath = "{$filePath}.gz";
        $in = @fopen($filePath, 'rb');
        $out = @gzopen($gzPath, 'wb6');
        if (! $in || ! $out) {
            if ($in) {
                fclose($in);
            }
            if ($out) {
                gzclose($out);
            }

            return $filePath;
        }

        while (! feof($in)) {
            $chunk = fread($in, 512 * 1024);
            if ($chunk !== false && $chunk !== '') {
                gzwrite($out, $chunk);
            }
        }

        fclose($in);
        gzclose($out);
        File::delete($filePath);

        return $gzPath;
    }

    protected function pruneOldBackups(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        foreach ($files->slice(max(1, $keep)) as $old) {
            File::delete($old->getPathname());
        }
    }
}
