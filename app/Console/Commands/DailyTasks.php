<?php

namespace App\Console\Commands;

use App\Support\Settings;
use Illuminate\Console\Command;

/** Runs once-per-day jobs safely even when the cron fires at irregular times. */
class DailyTasks extends Command
{
    protected $signature = 'app:daily-tasks {--force}';

    protected $description = 'Run daily jobs (subscription check, morning hearing summary) once per day';

    public function handle(): int
    {
        $today = today()->toDateString();
        if ($this->option('force') || Settings::get('daily.subscriptions') !== $today) {
            $this->call('subscriptions:check');
            Settings::set('daily.subscriptions', $today);
        }
        $summaryTime = (string) Settings::get('morning_summary_time', '07:30');
        if ($this->option('force') || (Settings::get('daily.summary') !== $today && now()->format('H:i') >= $summaryTime)) {
            $this->call('hearings:morning-summary');
            Settings::set('daily.summary', $today);
        }

        return self::SUCCESS;
    }
}
