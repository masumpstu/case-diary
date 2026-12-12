<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        foreach ($permissions as $permission) {
            if ($user && $user->hasPerm($permission)) {
                return $next($request);
            }
        }
        abort(403, __('You do not have permission for this action.'));
    }
}
