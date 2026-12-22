<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\RaportLegerSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SyncRaportLegerCommand extends Command
{
    protected $signature = 'rapor:sync-leger
        {file=RAPORT FINAL.xlsx : Path ke berkas Excel leger induk yang akan disinkronkan}
        {--npsn=20209203 : NPSN sekolah sumber data}
        {--backup-out=RAPORT FINAL BERSIH BACKUP.xlsx : Path berkas Excel backup bersih pendamping}';

    protected $description = 'Sinkronkan balik seluruh biodata siswa, nilai Semester 1-6, deskripsi bersih, dan rumus dari database VokaLearn ke RAPORT FINAL.xlsx.';

    public function handle(RaportLegerSyncService $syncService): int
    {
        $inputArg = (string) $this->argument('file');
        $filePath = File::exists($inputArg) ? $inputArg : base_path($inputArg);

        if (! File::exists($filePath)) {
            $this->error("Berkas Excel leger tidak ditemukan: {$filePath}");

            return self::FAILURE;
        }

        $npsn = (string) $this->option('npsn');
        $school = School::where('npsn', $npsn)->first();
        if (! $school) {
            $this->error("Sekolah dengan NPSN {$npsn} tidak ditemukan.");

            return self::FAILURE;
        }

        $outOption = (string) $this->option('backup-out');
        $cleanBackupPath = $outOption !== ''
            ? (str_contains($outOption, ':') || str_starts_with($outOption, '/') ? $outOption : base_path($outOption))
            : null;

        $stats = $syncService->syncDatabaseToWorkbook($school, $filePath, $cleanBackupPath);

        if (! empty($stats['deferred_due_to_lock'])) {
            $this->warn("Berkas '{$filePath}' sedang dibuka/dikunci oleh Microsoft Excel.");
            $this->info("Salinan lengkap yang sudah diperbarui disimpan ke: {$stats['fallback_path']}");
            $this->info('Begitu Excel ditutup, berkas utama akan otomatis diperbarui.');
        } else {
            $this->info("Sinkronisasi ke {$filePath} berhasil:");
        }
        $this->line(" - Siswa disinkronisasi      : {$stats['students_synced']}");
        $this->line(" - Baris dummy dibersihkan   : {$stats['dummy_rows_removed']}");
        $this->line(' - Semester tersinkronisasi  : '.implode(', ', $stats['semesters_synced']));
        $this->line(" - Sel nilai mapel ditulis   : {$stats['grades_written']}");
        $this->line(" - Baris leger rapor ditulis : {$stats['report_cards_written']}");

        if ($cleanBackupPath) {
            $this->info("Berkas backup bersih diperbarui: {$cleanBackupPath}");
        }

        return self::SUCCESS;
    }
}
