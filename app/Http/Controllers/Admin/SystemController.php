<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CronController;
use App\Models\ActivityLog;
use App\Services\DocumentService;
use App\Services\WebPushService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use ZipArchive;

class SystemController extends Controller
{
    public function index(DocumentService $docs)
    {
        if (! CronController::token()) {
            Settings::set('cron_token', Str::random(40));
        }

        return view('admin.system', [
            'cronUrl' => url('/cron/'.CronController::token()),
            'cronLine' => '* * * * * php '.base_path('artisan').' schedule:run >> /dev/null 2>&1',
            'cronUrlLine' => '*/5 * * * * wget -q -O - '.url('/cron/'.CronController::token()).' >/dev/null 2>&1',
            'lastRun' => Settings::get('cron_last_run'),
            'pendingJobs' => DB::table('jobs')->count(),
            'failedJobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'vapid' => WebPushService::ensureKeys() !== null,
            'tesseract' => $docs->tesseractAvailable(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }

    public function regenerateCronToken()
    {
        Settings::set('cron_token', Str::random(40));

        return back()->with('success', __('New cron URL generated. Update your cron job.'));
    }

    public function runCron()
    {
        Artisan::call('schedule:run');
        Artisan::call('messages:send-due');
        Settings::set('cron_last_run', now()->toDateTimeString());

        return back()->with('success', __('Scheduled jobs ran.'));
    }

    public function clearCache()
    {
        Artisan::call('optimize:clear');
        Settings::flush();

        return back()->with('success', __('Cache cleared.'));
    }

    public function backup()
    {
        $path = tempnam(sys_get_temp_dir(), 'bak');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $skip = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'client_otps'];
        foreach (Schema::getTableListing() as $table) {
            $name = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
            if (in_array($name, $skip, true)) {
                continue;
            }
            $rows = DB::table($name)->get();
            if ($name === 'users') {
                $rows = $rows->map(fn ($r) => collect($r)->except(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token']));
            }
            $zip->addFromString($name.'.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $zip->close();

        return response()->download($path, 'case-diary-full-backup-'.now()->format('Y-m-d-His').'.zip')->deleteFileAfterSend();
    }

    public function activity()
    {
        $logs = ActivityLog::with('user', 'chamber')->latest()->paginate(50);

        return view('admin.activity', compact('logs'));
    }

    public function profile(Request $request)
    {
        return view('admin.profile', ['user' => $request->user(), 'qr' => \App\Http\Controllers\App\ProfileController::qrFor($request->user())]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('success', __('Profile updated.'));
    }
}
