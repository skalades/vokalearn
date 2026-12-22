<?php

namespace App\Console\Commands;

use App\Exports\CleanRaportWorkbookExport;
use App\Models\Major;
use App\Models\School;
use App\Services\RaportLegerImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ImportRaportLegerCommand extends Command
{
    protected $signature = 'rapor:import-leger
        {file=RAPORT FINAL.xlsx : Path ke file Excel leger rapor}
        {--npsn=20209203 : NPSN sekolah target}
        {--major=GP : Kode jurusan target}
        {--backup-out=RAPORT FINAL BERSIH BACKUP.xlsx : Path output file Excel bersih hasil backup}';

    protected $description = 'Bersihkan anomali file Excel leger rapor SMK, impor ke database VokaLearn, dan buat file Excel backup bersih.';

    public function handle(RaportLegerImportService $importer): int
    {
        $inputArg = (string) $this->argument('file');
        $filePath = File::exists($inputArg) ? $inputArg : base_path($inputArg);

        if (! File::exists($filePath)) {
            $this->error("Berkas Excel tidak ditemukan: {$filePath}");

            return self::FAILURE;
        }

        $npsn = (string) $this->option('npsn');
        $school = School::where('npsn', $npsn)->first();
        if (! $school) {
            $this->error("Sekolah dengan NPSN {$npsn} belum terdaftar di database.");

            return self::FAILURE;
        }

        $majorCode = (string) $this->option('major');
        $major = Major::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('code', $majorCode)
            ->first();

        // 1. Archive raw Excel copy inside storage/app/backups
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);
        $rawArchive = "{$backupDir}/raport-raw-".now()->format('Ymd-His').'.xlsx';
        File::copy($filePath, $rawArchive);
        $this->info("Salinan arsip mentah disimpan ke: {$rawArchive}");

        // 2. Clean & import into database
        $stats = $importer->importToDatabase($filePath, $school, $major);

        $this->info("Impor selesai untuk {$school->name}:");
        $this->line(" - Siswa baru dibuat     : {$stats['students_created']}");
        $this->line(" - Siswa diperbarui      : {$stats['students_updated']}");
        $this->line(" - Baris dummy dilewati  : {$stats['students_skipped']}");
        $this->line(" - Mapel tersinkronisasi : {$stats['subjects_synced']}");
        $this->line(' - Semester diimpor      : '.implode(', ', $stats['semesters_imported']));
        $this->line(" - Nilai mapel masuk     : {$stats['grades_imported']}");
        $this->line(" - Rapor semester masuk  : {$stats['report_cards_imported']}");

        // 3. Generate Clean Excel Backup (.xlsx) both in requested path and storage/app/backups
        $outOption = (string) $this->option('backup-out');
        $cleanTargetPath = str_contains($outOption, ':') || str_starts_with($outOption, '/')
            ? $outOption
            : base_path($outOption);

        $export = new CleanRaportWorkbookExport(
            school: $school,
            majorId: $major?->id,
            auditNotes: $stats['cleaning_notes'],
            onlyImportedCohort: true
        );

        $rawBinary = Excel::raw($export, ExcelWriter::XLSX);
        File::ensureDirectoryExists(dirname($cleanTargetPath));
        File::put($cleanTargetPath, $rawBinary);

        $storageCleanCopy = "{$backupDir}/raport-leger-bersih-".now()->format('Ymd-His').'.xlsx';
        File::put($storageCleanCopy, $rawBinary);

        $this->info("File Excel backup bersih dibuat: {$cleanTargetPath}");
        $this->info("Salinan backup bersih di storage: {$storageCleanCopy}");

        return self::SUCCESS;
    }
}
