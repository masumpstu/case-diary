<?php

use Illuminate\Support\Facades\Schedule;

// One cPanel cron line runs everything:  * * * * * php /home/USER/case-diary/artisan schedule:run >> /dev/null 2>&1
// (or call https://your-domain/cron/{token} from cPanel / any uptime pinger every few minutes)
Schedule::command('messages:send-due')->everyMinute()->withoutOverlapping(10);
Schedule::command('app:daily-tasks')->everyMinute()->withoutOverlapping(10);
Schedule::command('queue:work --stop-when-empty --max-time=40 --tries=2')->everyMinute()->withoutOverlapping(5);
Schedule::command('queue:prune-failed --hours=168')->daily();
