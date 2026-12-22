<?php

namespace App\Jobs;

use App\Models\WhatsappLog;
use App\Services\WhatsappGatewayService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public int $timeout = 30;

    public function __construct(public int $whatsappLogId) {}

    public function handle(WhatsappGatewayService $gateway): void
    {
        $log = WhatsappLog::withoutGlobalScopes()->find($this->whatsappLogId);
        if (! $log || $log->status === 'sent') {
            return;
        }

        $gateway->dispatchNow($log, throwOnFailure: true);
    }
}
