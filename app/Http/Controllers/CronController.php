<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    public static function token(): string
    {
        return (string) (Settings::get('cron_token') ?: env('CRON_TOKEN', ''));
    }

    public function run(string $token)
    {
        $expected = static::token();
        abort_if($expected === '' || ! hash_equals($expected, $token), 403);
        @set_time_limit(120);
        @ignore_user_abort(true);
        Artisan::call('schedule:run');
        Settings::set('cron_last_run', now()->toDateTimeString());

        return response('OK '.now()->toDateTimeString(), 200, ['Content-Type' => 'text/plain']);
    }
}
