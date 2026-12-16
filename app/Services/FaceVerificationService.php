<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FaceVerificationService
{
    /**
     * Verify student selfie against external AI sidecar (if configured) or stored 64-d face descriptor.
     *
     * @param  array<int, float>|null  $capturedDescriptor
     */
    public function verify(
        Student $student,
        ?string $photoPath = null,
        ?array $capturedDescriptor = null,
        ?float $clientScore = null
    ): ?float {
        $sidecarUrl = (string) config('vokalearn.face_recognition.sidecar_url');
        $storage = app(SchoolStorageService::class);
        $diskName = $storage->diskFor($photoPath);

        if ($sidecarUrl !== '' && $photoPath && $diskName) {
            try {
                $response = Http::timeout(8)
                    ->attach('selfie', Storage::disk($diskName)->get($photoPath), basename($photoPath))
                    ->post($sidecarUrl, [
                        'student_id' => $student->id,
                        'nisn' => $student->nisn,
                        'reference_descriptor' => $student->face_descriptor,
                    ]);

                if ($response->successful()) {
                    $score = $response->json('score');
                    if (is_numeric($score)) {
                        return round((float) $score, 2);
                    }
                }
            } catch (\Throwable) {
                // In production, fail closed instead of trusting client-submitted face vectors.
                if (app()->isProduction()) {
                    return null;
                }
            }
        }

        // Fail closed in production when AI sidecar is unconfigured/unavailable
        if (app()->isProduction()) {
            return null;
        }

        if (is_array($capturedDescriptor) && count($capturedDescriptor) >= 16) {
            $normalized = array_map('floatval', $capturedDescriptor);
            $normSq = array_sum(array_map(fn (float $v) => $v * $v, $normalized));
            if ($normSq <= 0.0) {
                return 0.0;
            }

            if (empty($student->face_descriptor)) {
                if (! $photoPath) {
                    return null;
                }
                $student->update(['face_descriptor' => $normalized]);
                app(AuditService::class)->record(
                    action: 'student.face_enrolled',
                    model: $student,
                    newValues: ['descriptor_dims' => count($normalized)],
                    schoolId: $student->school_id
                );

                return 95.0;
            }

            return $this->cosineSimilarityPercent($student->face_descriptor, $normalized);
        }

        return null;
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public function cosineSimilarityPercent(array $a, array $b): float
    {
        $len = min(count($a), count($b));
        if ($len === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $va = (float) $a[$i];
            $vb = (float) $b[$i];
            $dot += $va * $vb;
            $normA += $va * $va;
            $normB += $vb * $vb;
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        $cos = max(0.0, min(1.0, $dot / (sqrt($normA) * sqrt($normB))));

        return round($cos * 100, 2);
    }
}
