<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// First run on shared hosting: create .env with a fresh key so the web installer can start.
$basePath = dirname(__DIR__);
if (! file_exists($basePath.'/.env') && file_exists($basePath.'/.env.example') && ! getenv('APP_ENV_TESTING')) {
    $env = file_get_contents($basePath.'/.env.example');
    $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $env);
    @file_put_contents($basePath.'/.env', $env);
}

return Application::configure(basePath: $basePath)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [\App\Http\Middleware\EnsureInstalled::class], append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->encryptCookies(except: ['locale', 'numerals']);
        $middleware->validateCsrfTokens(except: ['cron/*', 'webhooks/*']);
        $middleware->alias([
            'chamber' => \App\Http\Middleware\ChamberContext::class,
            'superadmin' => \App\Http\Middleware\SuperAdmin::class,
            'perm' => \App\Http\Middleware\RequirePermission::class,
            'portal' => \App\Http\Middleware\ClientPortal::class,
        ]);
        $middleware->prependToPriorityList(before: \Illuminate\Routing\Middleware\SubstituteBindings::class, prepend: \App\Http\Middleware\ChamberContext::class);
        $middleware->prependToPriorityList(before: \Illuminate\Routing\Middleware\SubstituteBindings::class, prepend: \App\Http\Middleware\ClientPortal::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('portal*') ? route('portal.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('portal*') ? route('portal.dashboard') : '/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
