<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function edit()
    {
        return view('admin.site', ['s' => (array) Settings::get('site', [])]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:190'],
            'map_embed' => ['nullable', 'string', 'max:3000'],
            'social' => ['nullable', 'array'],
            'social.*' => ['nullable', 'url', 'max:300'],
            'payment_info' => ['nullable', 'string', 'max:2000'],
            'footer_text' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,svg', 'max:512'],
            'header_image' => ['nullable', 'image', 'max:5120'],
            'default_locale' => ['required', 'in:bn,en'],
        ]);
        $site = (array) Settings::get('site', []);
        foreach (['logo', 'favicon', 'header_image'] as $file) {
            if ($request->hasFile($file)) {
                $site[$file] = $request->file($file)->store('site', 'public');
            } elseif ($request->boolean('remove_'.$file)) {
                $site[$file] = null;
            }
            unset($data[$file]);
        }
        if (! empty($data['map_embed']) && preg_match('/src="([^"]+)"/', $data['map_embed'], $m)) {
            $data['map_embed'] = $m[1];
        }
        if (! empty($data['map_embed']) && ! str_starts_with($data['map_embed'], 'https://')) {
            $data['map_embed'] = null;
        }
        $defaultLocale = $data['default_locale'];
        unset($data['default_locale']);
        $site = array_merge($site, $data, [
            'registration_open' => $request->boolean('registration_open'),
            'landing_enabled' => $request->boolean('landing_enabled'),
        ]);
        if ($request->hasFile('logo')) {
            $site = array_merge($site, $this->makeIcons(public_path('uploads/'.$site['logo'])));
        }
        Settings::set(['site' => $site, 'default_locale' => $defaultLocale]);

        return back()->with('success', __('Site settings saved.'));
    }

    /** Build square PWA icons from the uploaded logo. */
    protected function makeIcons(string $path): array
    {
        if (! function_exists('imagecreatefromstring') || str_ends_with($path, '.svg')) {
            return [];
        }
        $src = @imagecreatefromstring((string) file_get_contents($path));
        if (! $src) {
            return [];
        }
        $out = [];
        foreach ([192, 512] as $size) {
            $img = imagecreatetruecolor($size, $size);
            $white = imagecolorallocate($img, 255, 255, 255);
            imagefill($img, 0, 0, $white);
            $w = imagesx($src);
            $h = imagesy($src);
            $scale = min(($size * 0.8) / $w, ($size * 0.8) / $h);
            $nw = (int) ($w * $scale);
            $nh = (int) ($h * $scale);
            imagecopyresampled($img, $src, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
            $rel = 'site/icon-'.$size.'-'.time().'.png';
            @mkdir(public_path('uploads/site'), 0775, true);
            imagepng($img, public_path('uploads/'.$rel));
            imagedestroy($img);
            $out['icon_'.$size] = $rel;
        }
        imagedestroy($src);

        return $out;
    }
}
