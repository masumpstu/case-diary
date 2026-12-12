<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:190'],
        ]);
        $login = trim($data['email']);
        $user = User::where('email', $login)->orWhere(fn ($q) => $q->whereNotNull('phone')->where('phone', $login))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['email' => __('These credentials do not match our records.')])->onlyInput('email');
        }
        if (! $user->is_active) {
            return back()->withErrors(['email' => __('Your account is disabled.')])->onlyInput('email');
        }
        if ($user->hasTwoFactor()) {
            $request->session()->put('login.2fa', ['id' => $user->id, 'remember' => $request->boolean('remember')]);

            return redirect()->route('two-factor.challenge');
        }

        return $this->complete($request, $user, $request->boolean('remember'));
    }

    public function twoFactor(Request $request)
    {
        abort_unless($request->session()->has('login.2fa'), 404);

        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request)
    {
        $pending = $request->session()->get('login.2fa');
        abort_unless($pending, 404);
        $request->validate(['code' => ['required', 'string', 'max:30']]);
        $user = User::findOrFail($pending['id']);
        $code = preg_replace('/\s/', '', $request->input('code'));

        $valid = (new Google2FA)->verifyKey((string) $user->two_factor_secret, $code, 2);
        if (! $valid) {
            $codes = (array) $user->two_factor_recovery_codes;
            if (in_array($code, $codes, true)) {
                $user->two_factor_recovery_codes = array_values(array_diff($codes, [$code]));
                $user->save();
                $valid = true;
            }
        }
        if (! $valid) {
            return back()->withErrors(['code' => __('The code is invalid.')]);
        }
        $request->session()->forget('login.2fa');

        return $this->complete($request, $user, (bool) $pending['remember']);
    }

    protected function complete(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('login', $user, __('Logged in').': '.$user->name);

        return redirect()->intended($user->isSuperAdmin() ? route('admin.dashboard') : route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
