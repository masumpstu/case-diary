<?php

namespace App\Jobs;

use App\Models\MessageLog;
use App\Services\Messaging\MessageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $messageLogId)
    {
    }

    public function handle(MessageService $service): void
    {
        $log = MessageLog::withoutGlobalScopes()->find($this->messageLogId);
        if ($log) {
            $service->deliver($log);
        }
    }
}
