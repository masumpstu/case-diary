<?php

namespace App\Console\Commands;

use App\Models\Chamber;
use Illuminate\Console\Command;

class CheckSubscriptions extends Command
{
    protected $signature = 'subscriptions:check';

    protected $description = 'Mark chambers whose subscription has ended as expired';

    public function handle(): int
    {
        $count = Chamber::whereIn('status', ['trial', 'active'])
            ->whereNotNull('subscription_ends_at')
            ->whereDate('subscription_ends_at', '<', today())
            ->update(['status' => 'expired']);
        $this->info("Expired {$count} chambers.");

        return self::SUCCESS;
    }
}
