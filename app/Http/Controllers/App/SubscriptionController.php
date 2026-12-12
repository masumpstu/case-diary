<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\LegalCase;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function show()
    {
        $chamber = Tenant::get()->load('plan');
        $plans = Plan::where('is_active', true)->where('type', '!=', 'trial')->orderBy('sort')->orderBy('price')->get();
        $payments = SubscriptionPayment::where('chamber_id', $chamber->id)->with('plan')->latest()->limit(20)->get();
        $usage = [
            'cases' => LegalCase::count(),
            'users' => $chamber->users()->count(),
            'storage' => $chamber->storage_used,
        ];

        return view('app.subscription', compact('chamber', 'plans', 'payments', 'usage'));
    }

    public function pay(Request $request)
    {
        abort_unless($request->user()->isOwner(), 403);
        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('is_active', true)],
            'method' => ['required', 'string', 'max:30'],
            'trx_id' => ['required', 'string', 'max:60'],
            'sender_number' => ['nullable', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);
        $plan = Plan::find($data['plan_id']);
        $payment = SubscriptionPayment::create($data + ['chamber_id' => Tenant::id(), 'status' => 'pending', 'paid_at' => now(), 'sms_credits' => $plan->sms_credits]);
        Notification::send(User::where('role', 'super_admin')->get(), new SimpleNotice(
            __('New subscription payment'),
            Tenant::get()->name.' — '.$plan->displayName().' — '.money($payment->amount).' ('.$payment->trx_id.')',
            route('admin.payments.index')
        ));

        return back()->with('success', __('Payment submitted. Your package will be activated after verification.'));
    }
}
