<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\LegalCase;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ChamberController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $chambers = Chamber::with('plan', 'owner')
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->query('status')))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.chambers.index', compact('chambers', 'q'));
    }

    public function create()
    {
        return view('admin.chambers.create', ['plans' => Plan::where('is_active', true)->orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'plan_id' => ['required', 'exists:plans,id'],
        ]);
        DB::transaction(function () use ($data) {
            $chamber = Chamber::create(['name' => $data['name'], 'owner_name' => $data['owner_name'], 'phone' => $data['phone'], 'email' => $data['email'], 'status' => 'trial']);
            $chamber->applyPlan(Plan::find($data['plan_id']));
            User::create(['chamber_id' => $chamber->id, 'name' => $data['owner_name'], 'email' => $data['email'], 'phone' => $data['phone'], 'role' => 'owner', 'password' => $data['password']]);
        });

        return redirect()->route('admin.chambers.index')->with('success', __('Chamber created.'));
    }

    public function show(Chamber $chamber)
    {
        $chamber->load('plan', 'users', 'payments.plan');
        $stats = [
            'cases' => LegalCase::withoutGlobalScopes()->where('chamber_id', $chamber->id)->count(),
            'clients' => DB::table('clients')->where('chamber_id', $chamber->id)->count(),
            'hearings' => DB::table('hearings')->where('chamber_id', $chamber->id)->count(),
            'sms_sent' => DB::table('message_logs')->where('chamber_id', $chamber->id)->where('status', 'sent')->sum('segments'),
        ];
        $plans = Plan::orderBy('sort')->get();

        return view('admin.chambers.show', compact('chamber', 'stats', 'plans'));
    }

    public function edit(Chamber $chamber)
    {
        return view('admin.chambers.edit', ['chamber' => $chamber, 'plans' => Plan::orderBy('sort')->get()]);
    }

    public function update(Request $request, Chamber $chamber)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string', 'max:500'],
            'bar_association' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in(['trial', 'active', 'suspended', 'expired'])],
            'subscription_ends_at' => ['nullable', 'date'],
            'sms_balance' => ['required', 'integer'],
        ]);
        $chamber->update($data);

        return redirect()->route('admin.chambers.show', $chamber)->with('success', __('Saved.'));
    }

    public function status(Request $request, Chamber $chamber)
    {
        $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $chamber->update(['status' => $request->input('status')]);

        return back()->with('success', $request->input('status') === 'active' ? __('Chamber activated.') : __('Chamber suspended.'));
    }

    public function addSms(Request $request, Chamber $chamber)
    {
        $request->validate(['credits' => ['required', 'integer', 'min:-100000', 'max:1000000']]);
        $chamber->increment('sms_balance', (int) $request->input('credits'));

        return back()->with('success', __('SMS balance updated.'));
    }

    public function changePlan(Request $request, Chamber $chamber)
    {
        $request->validate(['plan_id' => ['required', 'exists:plans,id']]);
        $chamber->applyPlan(Plan::find($request->input('plan_id')));

        return back()->with('success', __('Package applied.'));
    }

    public function destroy(Request $request, Chamber $chamber)
    {
        $request->validate(['confirm' => ['required', 'in:'.$chamber->id]]);
        Storage::disk('local')->deleteDirectory('chambers/'.$chamber->id);
        $chamber->delete();

        return redirect()->route('admin.chambers.index')->with('success', __('Chamber deleted.'));
    }
}
