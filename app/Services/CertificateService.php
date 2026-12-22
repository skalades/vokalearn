<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

class CertificateService
{
    public function __construct(
        protected QrCodeService $qr,
        protected SchoolStorageService $storage
    ) {}

    public function renderPdfResponse(Certificate $certificate)
    {
        $downloadName = "Sertifikat-{$certificate->verification_token}.pdf";
        $fallbackName = str_replace('%', '', Str::ascii($downloadName));

        if ($certificate->file_path) {
            $disk = $this->storage->diskFor($certificate->file_path);
            if ($disk && Storage::disk($disk)->exists($certificate->file_path)) {
                $cachedBinary = (string) Storage::disk($disk)->get($certificate->file_path);
                if ($cachedBinary !== '') {
                    return new Response($cachedBinary, 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $downloadName, $fallbackName),
                        'Content-Length' => strlen($cachedBinary),
                    ]);
                }
            }
        }

        $certificate->load(['school', 'student.user', 'major', 'kajurApprover']);
        $verifyUrl = route('public.verify.search', ['token' => $certificate->verification_token]);
        $qrDataUri = $this->qr->dataUri($verifyUrl, 96);
        $logoDataUri = $this->qr->publicImageDataUri($certificate->school?->logo_path);
        $stampDataUri = $this->qr->publicImageDataUri($certificate->school?->stamp_path);
        $signatureDataUri = $this->qr->publicImageDataUri($certificate->school?->headmaster_signature_path);

        $pdf = Pdf::loadView('pdf.certificate', compact(
            'certificate',
            'verifyUrl',
            'qrDataUri',
            'logoDataUri',
            'stampDataUri',
            'signatureDataUri'
        ))->setPaper('a4', 'landscape');

        $binary = $pdf->output();
        $storagePath = "schools/{$certificate->school_id}/certificates/{$certificate->verification_token}.pdf";
        $this->storage->putContent($storagePath, $binary, $certificate->school_id);
        if ($certificate->file_path !== $storagePath) {
            $certificate->update(['file_path' => $storagePath]);
        }

        return new Response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $downloadName, $fallbackName),
            'Content-Length' => strlen($binary),
        ]);
    }
}
