<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomFont;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AppearanceController extends Controller
{
    public function edit()
    {
        return view('admin.appearance', [
            'current' => Theme::current(),
            'presets' => Theme::PRESETS,
            'fonts' => array_merge(array_keys(Theme::FONTS), CustomFont::pluck('name')->all()),
            'customFonts' => CustomFont::all(),
        ]);
    }

    public function update(Request $request)
    {
        $fonts = array_merge(array_keys(Theme::FONTS), CustomFont::pluck('name')->all());
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'preset' => ['nullable', 'string', 'max:40'],
            'primary' => $hex, 'secondary' => $hex, 'accent' => $hex, 'background' => $hex, 'surface' => $hex, 'text' => $hex,
            'heading_font' => ['required', Rule::in($fonts)],
            'body_font' => ['required', Rule::in($fonts)],
            'font_size_desktop' => ['required', 'integer', 'min:12', 'max:24'],
            'font_size_mobile' => ['required', 'integer', 'min:12', 'max:22'],
            'line_height' => ['required', 'numeric', 'min:1.3', 'max:2.2'],
            'radius' => ['required', 'integer', 'min:0', 'max:28'],
            'numerals' => ['required', Rule::in(['bn', 'en'])],
            'dark_mode' => ['required', Rule::in(['light', 'dark', 'auto'])],
        ]);
        $data += [
            'show_font_controls' => $request->boolean('show_font_controls'),
            'bangla_calendar' => $request->boolean('bangla_calendar'),
            'show_dark_toggle' => $request->boolean('show_dark_toggle'),
        ];
        Settings::set('theme', array_merge(Theme::current(), $data));

        return back()->with('success', __('Appearance saved.'));
    }

    public function reset()
    {
        Settings::set('theme', Theme::defaults());

        return back()->with('success', __('Appearance reset to default.'));
    }

    public function fromLogo()
    {
        $logo = Settings::get('site.logo');
        $path = $logo ? public_path('uploads/'.$logo) : null;
        $colors = $path ? Theme::themeFromImage($path) : null;
        if (! $colors) {
            return back()->with('error', __('Upload a logo first (Site settings).'));
        }
        Settings::set('theme', array_merge(Theme::current(), $colors, ['preset' => 'logo']));

        return back()->with('success', __('Theme colours generated from the logo.'));
    }

    public function uploadFont(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:60', 'unique:custom_fonts,name'], 'file' => ['required', 'file', 'max:6144']]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        abort_unless(in_array($ext, ['ttf', 'otf', 'woff', 'woff2'], true), 422, __('Only TTF, OTF, WOFF or WOFF2 fonts are allowed.'));
        $path = $file->storeAs('fonts', \Illuminate\Support\Str::slug($request->input('name')).'-'.\Illuminate\Support\Str::random(6).'.'.$ext, 'public');
        $format = ['ttf' => 'truetype', 'otf' => 'opentype', 'woff' => 'woff', 'woff2' => 'woff2'][$ext];
        CustomFont::create(['name' => $request->input('name'), 'file' => $path, 'format' => $format]);

        return back()->with('success', __('Font uploaded.'));
    }

    public function deleteFont(CustomFont $font)
    {
        Storage::disk('public')->delete($font->file);
        $font->delete();

        return back()->with('success', __('Deleted.'));
    }
}
