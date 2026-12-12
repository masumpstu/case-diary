<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        \App\Support\Tenant::set(null);
        $isInstallRoute = $request->is('install') || $request->is('install/*');
        if (! Installer::isInstalled() && ! $isInstallRoute) {
            return redirect('/install');
        }
        if (Installer::isInstalled() && $isInstallRoute) {
            abort(404);
        }

        return $next($request);
    }
}
