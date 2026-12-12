<?php

namespace App\Http\Middleware;

use App\Support\Bangla;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->cookie('locale') ?: Settings::get('default_locale', 'bn');
        if (! in_array($locale, ['bn', 'en'], true)) {
            $locale = 'bn';
        }
        app()->setLocale($locale);
        Bangla::setNumerals(null);

        return $next($request);
    }
}
