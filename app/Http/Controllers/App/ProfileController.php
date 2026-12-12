<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FA\Google2FA;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $qr = self::qrFor($user);

        return view('app.profile', compact('user', 'qr'));
    }

    public static function qrFor(\App\Models\User $user): ?string
    {
        if (! $user->two_factor_secret || $user->two_factor_confirmed_at) {
            return null;
        }
        $url = (new Google2FA)->getQRCodeUrl(setting('site.name', 'Case Diary'), $user->email, $user->two_factor_secret);

        return (new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd)))->writeString($url);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'designation' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'max:3072'],
        ]);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }
        $user->update(collect($data)->filter(fn ($v, $k) => $k !== 'avatar' || $v)->all());

        return back()->with('success', __('Profile updated.'));
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('success', __('Password changed.'));
    }

    public function enableTwoFactor(Request $request)
    {
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => (new Google2FA)->generateSecretKey(32), 'two_factor_confirmed_at' => null])->save();

        return back()->with('success', __('Scan the QR code with an authenticator app and enter the code to confirm.'));
    }

    public function confirmTwoFactor(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        abort_unless($user->two_factor_secret, 400);
        if (! (new Google2FA)->verifyKey((string) $user->two_factor_secret, preg_replace('/\s/', '', $request->input('code')), 2)) {
            return back()->withErrors(['code' => __('The code is invalid.')]);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes])->save();

        return back()->with('success', __('Two-factor authentication is on.'))->with('recovery_codes', $codes);
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate(['password' => ['required']]);
        abort_unless(Hash::check($request->input('password'), $request->user()->password), 422, __('Wrong password.'));
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();

        return back()->with('success', __('Two-factor authentication is off.'));
    }
}
