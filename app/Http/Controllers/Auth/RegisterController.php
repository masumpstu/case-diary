<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\Plan;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show()
    {
        abort_unless(Settings::get('site.registration_open', true), 404);

        return view('auth.register');
    }

    public function register(Request $request)
    {
        abort_unless(Settings::get('site.registration_open', true), 404);
        $data = $request->validate([
            'chamber_name' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'bar_association' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $chamber = Chamber::create([
                'name' => $data['chamber_name'],
                'owner_name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'bar_association' => $data['bar_association'] ?? null,
                'status' => 'trial',
            ]);
            if ($trial = Plan::defaultTrial()) {
                $chamber->applyPlan($trial);
            }

            return User::create([
                'chamber_id' => $chamber->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => 'owner',
                'designation' => 'Advocate',
                'password' => $data['password'],
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('Welcome! Your free trial has started.'));
    }
}
