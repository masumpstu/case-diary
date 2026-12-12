<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Notifications\SimpleNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = SubscriptionPayment::with('chamber', 'plan')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.payments', [
            'payments' => $payments,
            'chambers' => Chamber::orderBy('name')->get(['id', 'name']),
            'plans' => Plan::where('is_active', true)->orderBy('sort')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'chamber_id' => ['required', 'exists:chambers,id'],
            'plan_id' => ['required', 'exists:plans,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'method' => ['required', 'string', 'max:30'],
            'trx_id' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $payment = SubscriptionPayment::create($data + ['status' => 'pending', 'paid_at' => now(), 'sms_credits' => Plan::find($data['plan_id'])->sms_credits]);
        $this->approvePayment($payment, $request->user()->id);

        return back()->with('success', __('Payment recorded and package extended.'));
    }

    public function approve(Request $request, SubscriptionPayment $payment)
    {
        abort_unless($payment->status === 'pending', 400);
        $this->approvePayment($payment, $request->user()->id);

        return back()->with('success', __('Payment approved and package extended.'));
    }

    public function reject(SubscriptionPayment $payment)
    {
        $payment->update(['status' => 'rejected']);

        return back()->with('success', __('Payment rejected.'));
    }

    protected function approvePayment(SubscriptionPayment $payment, int $adminId): void
    {
        DB::transaction(function () use ($payment, $adminId) {
            $chamber = $payment->chamber;
            $start = $chamber->subscription_ends_at && $chamber->subscription_ends_at->isFuture() && $chamber->plan_id === $payment->plan_id ? $chamber->subscription_ends_at->copy() : today();
            $chamber->applyPlan($payment->plan);
            $payment->update([
                'status' => 'approved',
                'approved_by' => $adminId,
                'period_start' => $start,
                'period_end' => $chamber->fresh()->subscription_ends_at,
            ]);
            if ($owner = $chamber->owner) {
                $owner->notify(new SimpleNotice(__('Package activated'), $payment->plan->displayName().' — '.__('valid until').' '.bdate($chamber->fresh()->subscription_ends_at), route('subscription.show')));
            }
        });
    }
}
