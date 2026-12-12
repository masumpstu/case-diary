<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\LegalCase;
use App\Models\MessageLog;
use App\Models\SubscriptionPayment;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'chambers' => Chamber::count(),
            'active' => Chamber::where('status', 'active')->count(),
            'trial' => Chamber::where('status', 'trial')->count(),
            'expired' => Chamber::whereIn('status', ['expired', 'suspended'])->count(),
            'users' => User::whereNotNull('chamber_id')->count(),
            'cases' => LegalCase::withoutGlobalScopes()->count(),
            'sms_month' => MessageLog::withoutGlobalScopes()->where('channel', 'sms')->where('status', 'sent')->where('created_at', '>=', now()->startOfMonth())->sum('segments'),
            'revenue_month' => SubscriptionPayment::where('status', 'approved')->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
        ];
        $pending = SubscriptionPayment::with('chamber', 'plan')->where('status', 'pending')->latest()->limit(10)->get();
        $latest = Chamber::with('plan')->latest()->limit(8)->get();
        $expiring = Chamber::with('plan')->whereIn('status', ['trial', 'active'])->whereBetween('subscription_ends_at', [today(), today()->addDays(7)])->orderBy('subscription_ends_at')->get();

        return view('admin.dashboard', compact('stats', 'pending', 'latest', 'expiring'));
    }
}
