<?php

namespace App\Console\Commands;

use App\Services\Messaging\MessageService;
use Illuminate\Console\Command;

class SendDueMessages extends Command
{
    protected $signature = 'messages:send-due {--limit=200}';

    protected $description = 'Send scheduled SMS / WhatsApp reminders that are due';

    public function handle(MessageService $service): int
    {
        $count = $service->sendDue((int) $this->option('limit'));
        $this->info("Processed {$count} messages.");

        return self::SUCCESS;
    }
}
