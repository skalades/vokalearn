<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SchoolStorageService
{
    public const PRIVATE_DISK = 'local';

    public const PUBLIC_DISK = 'public';

    public function storeFile(UploadedFile $file, int $schoolId, string $folder, bool $public = false): string
    {
        $incomingBytes = max(0, (int) $file->getSize());
        $this->assertQuotaAvailable($schoolId, $incomingBytes);

        $folder = trim($folder, '/');
        $baseDir = "schools/{$schoolId}/{$folder}";
        $disk = $public ? self::PUBLIC_DISK : self::PRIVATE_DISK;

        $storedPath = $file->store($baseDir, $disk);
        $storedBytes = Storage::disk($disk)->exists($storedPath)
            ? (int) Storage::disk($disk)->size($storedPath)
            : $incomingBytes;
        $this->adjustTrackedBytes($schoolId, $storedBytes);

        return $storedPath;
    }

    public function putContent(string $path, string $contents, int $schoolId, bool $public = false): string
    {
        $disk = $public ? self::PUBLIC_DISK : self::PRIVATE_DISK;
        $existingSize = Storage::disk($disk)->exists($path) ? (int) Storage::disk($disk)->size($path) : 0;
        $newSize = strlen($contents);
        $deltaBytes = $newSize - $existingSize;

        if ($deltaBytes > 0) {
            $this->assertQuotaAvailable($schoolId, $deltaBytes);
        }

        Storage::disk($disk)->put($path, $contents);
        if ($deltaBytes !== 0) {
            $this->adjustTrackedBytes($schoolId, $deltaBytes);
        }

        return $path;
    }

    public function deleteFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        $schoolId = $this->extractSchoolIdFromPath($path);
        $freedBytes = 0;

        foreach ([self::PRIVATE_DISK, self::PUBLIC_DISK] as $diskName) {
            $disk = Storage::disk($diskName);
            if ($disk->exists($path)) {
                $freedBytes += (int) $disk->size($path);
                $disk->delete($path);
            }
        }

        if ($schoolId && $freedBytes > 0) {
            $this->adjustTrackedBytes($schoolId, -$freedBytes);
        }
    }

    public function diskFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Storage::disk(self::PRIVATE_DISK)->exists($path)) {
            return self::PRIVATE_DISK;
        }

        if (Storage::disk(self::PUBLIC_DISK)->exists($path)) {
            return self::PUBLIC_DISK;
        }

        return null;
    }

    public function exists(?string $path): bool
    {
        return $this->diskFor($path) !== null;
    }

    public static function secureUrl(?string $path, bool $inline = false): ?string
    {
        if (! $path) {
            return null;
        }

        $params = ['path' => ltrim($path, '/')];
        if ($inline) {
            $params['inline'] = 1;
        }

        return route('files.show', $params);
    }

    public function usedBytes(int $schoolId): int
    {
        $tracked = (int) (School::where('id', $schoolId)->value('used_storage_bytes') ?? 0);
        if ($tracked > 0) {
            return $tracked;
        }

        return $this->recalculateUsedBytes($schoolId);
    }

    public function recalculateUsedBytes(int $schoolId): int
    {
        $dir = "schools/{$schoolId}";
        $total = 0;

        foreach ([self::PRIVATE_DISK, self::PUBLIC_DISK] as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($dir)) {
                continue;
            }

            foreach ($disk->allFiles($dir) as $path) {
                $total += (int) $disk->size($path);
            }
        }

        School::where('id', $schoolId)->update(['used_storage_bytes' => $total]);

        return $total;
    }

    public function usedMegabytes(int $schoolId): float
    {
        return round($this->usedBytes($schoolId) / (1024 * 1024), 2);
    }

    protected function assertQuotaAvailable(int $schoolId, int $incomingBytes): void
    {
        $school = School::findOrFail($schoolId);
        $usedBytes = $this->usedBytes($schoolId);
        $quotaBytes = $school->storage_quota_mb * 1024 * 1024;

        if (($usedBytes + $incomingBytes) > $quotaBytes) {
            throw ValidationException::withMessages([
                'file' => 'Kuota penyimpanan sekolah sudah penuh.',
            ]);
        }
    }

    protected function adjustTrackedBytes(int $schoolId, int $deltaBytes): void
    {
        if ($deltaBytes === 0) {
            return;
        }

        if ($deltaBytes > 0) {
            DB::table('schools')->where('id', $schoolId)->increment('used_storage_bytes', $deltaBytes);

            return;
        }

        $abs = abs($deltaBytes);
        DB::table('schools')->where('id', $schoolId)->update([
            'used_storage_bytes' => DB::raw("CASE WHEN used_storage_bytes >= {$abs} THEN used_storage_bytes - {$abs} ELSE 0 END"),
        ]);
    }

    protected function extractSchoolIdFromPath(string $path): ?int
    {
        if (preg_match('#^schools/(\d+)/#', ltrim($path, '/'), $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
