<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientOtp;
use App\Rules\BdMobile;
use App\Services\Messaging\MessageService;
use App\Support\Bangla;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function show()
    {
        return view('portal.login');
    }

    /** Clients whose portal access is enabled for this mobile, across chambers. */
    protected function clientsFor(string $mobile)
    {
        $local = Bangla::localMobile($mobile);

        return Client::withoutGlobalScopes()->whereNull('deleted_at')->where('portal_enabled', true)
            ->where(fn ($q) => $q->where('mobile', $local)->orWhere('whatsapp', $local))
            ->with('chamber')->get()
            ->filter(fn ($c) => $c->chamber && $c->chamber->isUsable());
    }

    public function sendOtp(Request $request, MessageService $messages)
    {
        $request->validate(['mobile' => ['required', new BdMobile]]);
        $mobile = Bangla::localMobile($request->input('mobile'));
        $clients = $this->clientsFor($mobile);
        $request->session()->put('portal.mobile', $mobile);
        $request->session()->forget('portal.demo_code');

        // Same response whether or not the number is registered, so numbers can't be probed.
        if ($clients->isNotEmpty()) {
            $code = (string) random_int(100000, 999999);
            ClientOtp::where('mobile', $mobile)->delete();
            ClientOtp::create(['mobile' => $mobile, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(5)]);
            $result = $messages->sendOtp($mobile, $code, $clients->first()->chamber);
            if (! $result['ok'] && Settings::get('portal_demo_otp', false)) {
                $request->session()->put('portal.demo_code', $code);
            }
        }

        return redirect()->route('portal.verify')->with('success', __('If this number is registered, a 6-digit code has been sent.'));
    }

    public function verifyForm(Request $request)
    {
        if (! $request->session()->has('portal.mobile')) {
            return redirect()->route('portal.login');
        }

        return view('portal.verify', [
            'mobile' => $request->session()->get('portal.mobile'),
            'demoCode' => $request->session()->get('portal.demo_code'),
            'choices' => $request->session()->has('portal.verified') ? $this->clientsFor($request->session()->get('portal.mobile')) : null,
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $mobile = $request->session()->get('portal.mobile');
        $otp = $mobile ? ClientOtp::where('mobile', $mobile)->latest()->first() : null;
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) {
            return back()->withErrors(['code' => __('The code has expired. Please request a new one.')]);
        }
        if (! Hash::check($request->input('code'), $otp->code_hash)) {
            $otp->increment('attempts');

            return back()->withErrors(['code' => __('The code is incorrect.')]);
        }
        $otp->delete();
        $clients = $this->clientsFor($mobile);
        if ($clients->isEmpty()) {
            return redirect()->route('portal.login')->withErrors(['mobile' => __('Portal access is not enabled for this number.')]);
        }
        if ($clients->count() > 1) {
            $request->session()->put('portal.verified', true);

            return redirect()->route('portal.verify');
        }

        return $this->loginClient($request, $clients->first());
    }

    public function choose(Request $request)
    {
        abort_unless($request->session()->get('portal.verified'), 403);
        $client = $this->clientsFor($request->session()->get('portal.mobile'))->firstWhere('id', (int) $request->input('client_id'));
        abort_unless($client, 404);

        return $this->loginClient($request, $client);
    }

    protected function loginClient(Request $request, Client $client)
    {
        $request->session()->forget(['portal.mobile', 'portal.verified', 'portal.demo_code']);
        Auth::guard('client')->login($client);
        $request->session()->regenerate();

        return redirect()->route('portal.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('client')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
