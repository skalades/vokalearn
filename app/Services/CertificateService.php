<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;

class CertificateService
{
    public function __construct(
        protected QrCodeService $qr,
        protected SchoolStorageService $storage
    ) {}

    public function renderPdfResponse(Certificate $certificate)
    {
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

        $storagePath = "schools/{$certificate->school_id}/certificates/{$certificate->verification_token}.pdf";
        $this->storage->putContent($storagePath, $pdf->output(), $certificate->school_id);
        if ($certificate->file_path !== $storagePath) {
            $certificate->update(['file_path' => $storagePath]);
        }

        return $pdf->download("Sertifikat-{$certificate->verification_token}.pdf");
    }
}
