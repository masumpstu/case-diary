<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeamController extends Controller
{
    public function index()
    {
        $users = User::where('chamber_id', Tenant::id())->orderByRaw("role = 'owner' desc")->orderBy('name')->get();

        return view('app.team', compact('users'));
    }

    public function store(Request $request)
    {
        if (! Tenant::get()->canAddUser()) {
            return back()->with('error', __('User limit of your package has been reached.'));
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'designation' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in(['junior', 'clerk', 'accountant'])],
            'password' => ['required', Password::min(8)],
        ]);
        User::create($data + ['chamber_id' => Tenant::id(), 'is_active' => true]);

        return back()->with('success', __('Team member added.'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->chamber_id === Tenant::id() && $user->role !== 'owner', 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'designation' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in(['junior', 'clerk', 'accountant'])],
            'password' => ['nullable', Password::min(8)],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', __('Saved.'));
    }

    public function destroy(User $user)
    {
        abort_unless($user->chamber_id === Tenant::id() && $user->role !== 'owner', 403);
        $user->delete();

        return back()->with('success', __('Deleted.'));
    }
}
