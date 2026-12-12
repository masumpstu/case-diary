<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientPortal
{
    public function handle(Request $request, Closure $next)
    {
        $client = Auth::guard('client')->user();
        if (! $client || ! $client->portal_enabled || ! $client->chamber) {
            Auth::guard('client')->logout();

            return redirect()->route('portal.login');
        }
        Tenant::set($client->chamber);

        return $next($request);
    }
}
