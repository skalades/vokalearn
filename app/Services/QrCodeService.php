<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    public function dataUri(string $payload, int $size = 140): string
    {
        $svg = (string) QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->generate($payload);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function publicImageDataUri(?string $storagePath): ?string
    {
        if (! $storagePath) {
            return null;
        }

        $diskName = app(SchoolStorageService::class)->diskFor($storagePath);
        if (! $diskName) {
            return null;
        }

        $fullPath = Storage::disk($diskName)->path($storagePath);
        $raw = @file_get_contents($fullPath);
        if ($raw === false) {
            return null;
        }

        $mime = @mime_content_type($fullPath) ?: 'image/png';

        return "data:{$mime};base64,".base64_encode($raw);
    }
}
