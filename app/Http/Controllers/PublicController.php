<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home(Request $request)
    {
        if ($request->user()) {
            return redirect($request->user()->isSuperAdmin() ? route('admin.dashboard') : route('dashboard'));
        }
        if (! Settings::get('site.landing_enabled', true)) {
            return redirect()->route('login');
        }
        $plans = Plan::where('is_active', true)->orderBy('sort')->orderBy('price')->get();

        return view('public.home', compact('plans'));
    }

    public function manifest()
    {
        $name = Settings::get('site.name', 'Case Diary');
        $theme = Theme::current();
        $icon192 = Settings::get('site.icon_192') ? public_upload_url(Settings::get('site.icon_192')) : asset('icons/icon-192.png');
        $icon512 = Settings::get('site.icon_512') ? public_upload_url(Settings::get('site.icon_512')) : asset('icons/icon-512.png');

        return response()->json([
            'name' => $name,
            'short_name' => mb_substr($name, 0, 14),
            'start_url' => '/dashboard',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $theme['background'],
            'theme_color' => $theme['primary'],
            'lang' => 'bn',
            'icons' => [
                ['src' => $icon192, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
                ['src' => $icon512, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function themeCss()
    {
        return response(view('partials.theme-css', ['theme' => Theme::current()])->render(), 200, ['Content-Type' => 'text/css']);
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(in_array($locale, ['bn', 'en'], true), 404);

        return back(fallback: '/')->withCookie(cookie()->forever('locale', $locale));
    }

    public function numerals(Request $request, string $mode)
    {
        abort_unless(in_array($mode, ['bn', 'en'], true), 404);

        return back(fallback: '/')->withCookie(cookie()->forever('numerals', $mode));
    }

    public function offline()
    {
        return view('public.offline');
    }
}
