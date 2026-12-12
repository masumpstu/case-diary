<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChamberContext
{
    protected array $allowedWhenInactive = ['subscription.*', 'logout', 'profile.*', 'locale.switch'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user instanceof \App\Models\User) {
            return redirect()->route('login');
        }
        if ($user->isSuperAdmin() || ! $user->chamber) {
            if ($user->isSuperAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            Auth::logout();

            return redirect()->route('login');
        }
        if (! $user->is_active) {
            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => __('Your account is disabled.')]);
        }
        Tenant::set($user->chamber);

        if (! $user->chamber->isUsable() && ! $request->routeIs(...$this->allowedWhenInactive)) {
            return redirect()->route('subscription.show')->with('error', __('Your subscription is inactive. Please renew to continue.'));
        }

        return $next($request);
    }
}
