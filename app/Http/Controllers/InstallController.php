<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WebPushService;
use App\Support\Installer;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Throwable;

class InstallController extends Controller
{
    public function requirements(): array
    {
        $checks = [
            'PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>='),
        ];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'gd', 'zip', 'fileinfo', 'curl', 'xml', 'tokenizer', 'ctype', 'json'] as $ext) {
            $checks['PHP extension: '.$ext] = extension_loaded($ext);
        }
        foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache', 'public/uploads'] as $dir) {
            $path = base_path($dir);
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            $checks['Writable: '.$dir] = is_writable($path);
        }
        $checks['Writable: .env'] = is_writable(base_path('.env')) || (! file_exists(base_path('.env')) && is_writable(base_path()));

        return $checks;
    }

    public function welcome()
    {
        $checks = $this->requirements();

        return view('install.welcome', ['checks' => $checks, 'ok' => ! in_array(false, $checks, true)]);
    }

    public function database()
    {
        return view('install.database');
    }

    public function saveDatabase(Request $request)
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url'],
            'db_host' => ['required', 'string', 'max:190'],
            'db_port' => ['required', 'integer'],
            'db_database' => ['required', 'string', 'max:190'],
            'db_username' => ['required', 'string', 'max:190'],
            'db_password' => ['nullable', 'string', 'max:190'],
        ]);
        try {
            $pdo = new PDO("mysql:host={$data['db_host']};port={$data['db_port']};dbname={$data['db_database']}", $data['db_username'], $data['db_password'] ?? '', [PDO::ATTR_TIMEOUT => 8]);
            $pdo->query('SELECT 1');
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['db_host' => __('Could not connect to the database').': '.$e->getMessage()]);
        }

        static::writeEnv([
            'APP_NAME' => '"'.str_replace('"', '', $data['app_name']).'"',
            'APP_URL' => rtrim($data['app_url'], '/'),
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => '"'.str_replace('"', '\"', (string) ($data['db_password'] ?? '')).'"',
            'CRON_TOKEN' => Str::random(40),
        ]);
        @Artisan::call('config:clear');

        return redirect()->route('install.migrate');
    }

    public function migrate()
    {
        try {
            DB::connection()->getPdo();
            $connected = true;
        } catch (Throwable $e) {
            $connected = false;
        }

        return view('install.migrate', compact('connected'));
    }

    public function runMigrations(Request $request)
    {
        @set_time_limit(300);
        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\BaseSeeder', '--force' => true]);
            if ($request->boolean('demo')) {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
                Settings::set('portal_demo_otp', true);
            }
            Settings::set(['site' => array_merge(['name' => config('app.name'), 'registration_open' => true, 'landing_enabled' => true], (array) Settings::get('site', [])), 'cron_token' => env('CRON_TOKEN') ?: Str::random(40)]);
            WebPushService::ensureKeys();
            try {
                Artisan::call('storage:link');
            } catch (Throwable) {
                // uploads are served from public/uploads; the link is optional
            }
        } catch (Throwable $e) {
            return back()->withErrors(['migrate' => $e->getMessage()]);
        }

        return redirect()->route('install.admin');
    }

    public function admin()
    {
        return view('install.admin');
    }

    public function saveAdmin(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);
        User::updateOrCreate(['email' => $data['email']], [
            'name' => $data['name'],
            'password' => $data['password'],
            'role' => 'super_admin',
            'chamber_id' => null,
            'is_active' => true,
        ]);
        Installer::markInstalled();
        @Artisan::call('config:clear');
        @Artisan::call('view:clear');

        return view('install.finish', [
            'cronUrl' => url('/cron/'.Settings::get('cron_token')),
            'cronLine' => '* * * * * php '.base_path('artisan').' schedule:run >> /dev/null 2>&1',
            'demo' => Settings::get('portal_demo_otp', false),
        ]);
    }

    public static function writeEnv(array $values): void
    {
        $path = base_path('.env');
        if (! file_exists($path)) {
            copy(base_path('.env.example'), $path);
        }
        $env = file_get_contents($path);
        foreach ($values as $key => $value) {
            $line = $key.'='.$value;
            if (preg_match('/^'.preg_quote($key, '/').'=.*$/m', $env)) {
                $env = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $env);
            } else {
                $env .= PHP_EOL.$line;
            }
        }
        if (! preg_match('/^APP_KEY=base64:.+$/m', $env)) {
            $key = 'base64:'.base64_encode(random_bytes(32));
            $env = preg_match('/^APP_KEY=.*$/m', $env) ? preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $env) : $env.PHP_EOL.'APP_KEY='.$key;
        }
        file_put_contents($path, $env);
    }
}
