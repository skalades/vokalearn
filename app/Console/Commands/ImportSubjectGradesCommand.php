<?php

namespace App\Console\Commands;

use App\Exports\CleanRaportWorkbookExport;
use App\Models\Major;
use App\Models\School;
use App\Services\SubjectGradeSheetImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ImportSubjectGradesCommand extends Command
{
    protected $signature = 'rapor:import-nilai-mapel
        {files?* : Satu atau beberapa path file Excel Daftar Nilai Mapel / Ekstrakurikuler}
        {--dir= : Folder berisi kumpulan file .xlsx yang akan diimpor sekaligus}
        {--npsn=20209203 : NPSN sekolah target}
        {--major=GP : Kode jurusan utama untuk ekspor backup bersih}
        {--activate-latest : Jadikan semester terbaru yang diimpor sebagai tahun ajaran aktif sekolah}
        {--backup-out=RAPORT FINAL BERSIH BACKUP.xlsx : Path output file Excel backup bersih}';

    protected $description = 'Bersihkan anomali dan impor kumpulan file Excel Daftar Nilai Capaian Hasil Belajar & Ekstrakurikuler ke database VokaLearn.';

    public function handle(SubjectGradeSheetImportService $importer): int
    {
        $fileSpecs = [];

        $dirOption = (string) $this->option('dir');
        if ($dirOption !== '') {
            $dirPath = File::isDirectory($dirOption) ? $dirOption : base_path($dirOption);
            if (! File::isDirectory($dirPath)) {
                $this->error("Direktori tidak ditemukan: {$dirPath}");

                return self::FAILURE;
            }
            foreach (File::files($dirPath) as $f) {
                if (in_array(strtolower($f->getExtension()), ['xlsx', 'xls'], true)) {
                    $fileSpecs[] = [
                        'path' => $f->getPathname(),
                        'original_name' => $f->getFilename(),
                    ];
                }
            }
        }

        foreach ((array) $this->argument('files') as $arg) {
            $resolved = File::exists((string) $arg) ? (string) $arg : base_path((string) $arg);
            if (! File::exists($resolved)) {
                $this->error("Berkas Excel tidak ditemukan: {$resolved}");

                return self::FAILURE;
            }
            $fileSpecs[] = [
                'path' => $resolved,
                'original_name' => basename($resolved),
            ];
        }

        if (empty($fileSpecs)) {
            $this->error('Harap sertakan minimal 1 path berkas Excel atau opsi --dir=...');

            return self::FAILURE;
        }

        $npsn = (string) $this->option('npsn');
        $school = School::where('npsn', $npsn)->first();
        if (! $school) {
            $this->error("Sekolah dengan NPSN {$npsn} belum terdaftar di database.");

            return self::FAILURE;
        }

        $stats = $importer->importFilesToDatabase(
            fileSpecs: $fileSpecs,
            school: $school,
            activateLatestAcademicYear: (bool) $this->option('activate-latest')
        );

        $this->info("Impor selesai untuk {$school->name}:");
        $this->line(" - Berkas Excel diproses          : {$stats['files_processed']}");
        $this->line(" - Sheet nilai mapel masuk        : {$stats['subject_sheets_scored']}");
        $this->line(" - Sheet daftar siswa disinkron   : {$stats['roster_templates_synced']}");
        $this->line(" - Kelas disinkronisasi           : {$stats['classes_synced']}");
        $this->line(" - Guru mapel disinkronisasi      : {$stats['teachers_synced']}");
        $this->line(" - Mata pelajaran disinkronisasi  : {$stats['subjects_synced']}");
        $this->line(" - Siswa baru terdaftar           : {$stats['students_created']}");
        $this->line(" - Siswa eksisting diperbarui     : {$stats['students_updated']}");
        $this->line(" - Siswa keluar/nonaktif          : {$stats['students_marked_left']}");
        $this->line(" - Nilai akhir mapel terkunci     : {$stats['grades_imported']}");
        $this->line(" - Rapor semester tersinkronisasi : {$stats['report_cards_synced']}");
        $this->line(" - Baris ekskul dibaca / cocok    : {$stats['ekskul_rows_parsed']} / {$stats['ekskul_matched']}");
        $this->line(' - Periode tahun ajaran           : '.implode(', ', $stats['academic_years_touched']));

        if (! empty($stats['cleaning_notes'])) {
            $this->newLine();
            $this->info('Catatan Pembersihan Data Otomatis:');
            foreach ($stats['cleaning_notes'] as $note) {
                $this->line(" * {$note}");
            }
        }

        $majorCode = (string) $this->option('major');
        $major = Major::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('code', $majorCode)
            ->first();

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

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

        $storageCleanCopy = "{$backupDir}/raport-gabungan-bersih-".now()->format('Ymd-His').'.xlsx';
        File::put($storageCleanCopy, $rawBinary);

        $this->newLine();
        $this->info("File Excel backup bersih diperbarui: {$cleanTargetPath}");
        $this->info("Salinan arsip backup di storage    : {$storageCleanCopy}");

        return self::SUCCESS;
    }
}
