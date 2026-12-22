<?php

namespace App\Services;

use App\Jobs\SendWhatsappNotificationJob;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappGatewayService
{
    public function queueMessage(
        ?int $schoolId,
        ?string $phone,
        string $recipientName,
        string $category,
        string $message,
        ?string $dedupKey = null
    ): ?WhatsappLog {
        if (! $phone || ! config('vokalearn.whatsapp.enabled')) {
            return null;
        }

        if ($dedupKey !== null) {
            $alreadyQueued = WhatsappLog::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('dedup_key', $dedupKey)
                ->exists();
            if ($alreadyQueued) {
                return null;
            }
        }

        $log = WhatsappLog::create([
            'school_id' => $schoolId,
            'recipient_phone' => $this->normalizePhone($phone),
            'recipient_name' => $recipientName,
            'category' => $category,
            'dedup_key' => $dedupKey,
            'message' => $message,
            'status' => 'queued',
        ]);

        SendWhatsappNotificationJob::dispatch($log->id);

        return $log;
    }

    public function dispatchNow(WhatsappLog $log, bool $throwOnFailure = false): void
    {
        $provider = config('vokalearn.whatsapp.provider', 'log');

        if ($provider === 'webhook' && config('vokalearn.whatsapp.url')) {
            try {
                $response = Http::timeout(8)
                    ->withToken((string) config('vokalearn.whatsapp.token'))
                    ->post(config('vokalearn.whatsapp.url'), [
                        'to' => $log->recipient_phone,
                        'message' => $log->message,
                        'category' => $log->category,
                    ]);

                $log->update([
                    'status' => $response->successful() ? 'sent' : 'failed',
                    'provider_response' => $response->body(),
                    'sent_at' => $response->successful() ? now() : null,
                ]);

                if (! $response->successful() && $throwOnFailure) {
                    throw new \RuntimeException('WhatsApp gateway returned HTTP '.$response->status());
                }

                return;
            } catch (\Throwable $e) {
                $log->update([
                    'status' => 'failed',
                    'provider_response' => $e->getMessage(),
                ]);

                if ($throwOnFailure) {
                    throw $e;
                }

                return;
            }
        }

        Log::info("[WA-Gateway:{$log->category}] To {$log->recipient_phone} ({$log->recipient_name}): {$log->message}");

        $log->update([
            'status' => 'sent',
            'provider_response' => 'Logged via local log provider',
            'sent_at' => now(),
        ]);
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
