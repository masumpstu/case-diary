<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DailyNote;
use App\Models\Hearing;
use App\Models\Lawyer;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Models\Task;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $todayHearings = Hearing::scheduled()->whereDate('hearing_date', today())->with('legalCase.client', 'legalCase.court')->orderBy('hearing_time')->limit(20)->get();
        $pending = Hearing::updatePending()->with('legalCase.client')->orderByDesc('hearing_date')->limit(8)->get();
        $tasks = Task::where('is_done', false)
            ->when(! $request->user()->isOwner(), fn ($q) => $q->where(fn ($q) => $q->where('assigned_to', $request->user()->id)->orWhereNull('assigned_to')))
            ->orderByRaw('due_date is null')->orderBy('due_date')->limit(6)->with('assignee')->get();

        return view('app.dashboard', compact('todayHearings', 'pending', 'tasks'));
    }

    public static function stats(): array
    {
        $paid = Payment::query()->whereNotNull('legal_case_id')->selectRaw('legal_case_id, SUM(amount) as paid')->groupBy('legal_case_id');
        $dues = (float) LegalCase::query()
            ->leftJoinSub($paid, 'p', 'p.legal_case_id', '=', 'legal_cases.id')
            ->selectRaw('SUM(CASE WHEN legal_cases.agreed_fee > COALESCE(p.paid, 0) THEN legal_cases.agreed_fee - COALESCE(p.paid, 0) ELSE 0 END) as due')
            ->value('due');

        return [
            'clients' => Client::count(),
            'running' => LegalCase::where('status', 'running')->count(),
            'pending' => Hearing::updatePending()->count(),
            'notes' => DailyNote::whereDate('note_date', today())->count(),
            'today' => Hearing::scheduled()->whereDate('hearing_date', today())->count(),
            'tomorrow' => Hearing::scheduled()->whereDate('hearing_date', today()->addDay())->count(),
            'upcoming' => Hearing::scheduled()->whereDate('hearing_date', '>', today()->addDay())->count(),
            'cases' => LegalCase::count(),
            'order' => LegalCase::where('status', 'order')->count(),
            'month' => Hearing::whereBetween('hearing_date', [today()->startOfMonth(), today()->endOfMonth()])->count(),
            'dues' => $dues,
            'lawyers' => Lawyer::count(),
        ];
    }

    public function statsJson()
    {
        $s = static::stats();
        $formatted = collect($s)->map(fn ($v, $k) => $k === 'dues' ? money($v) : num($v));

        return response()->json(['raw' => $s, 'formatted' => $formatted]);
    }

    public function more()
    {
        return view('app.more');
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $cases = collect();
        $clients = collect();
        if (mb_strlen($q) >= 2) {
            $en = \App\Support\Bangla::toEn($q);
            $cases = LegalCase::with('client')->where(fn ($w) => $w->where('case_no', 'like', "%{$q}%")->orWhere('case_no', 'like', "%{$en}%")->orWhere('first_party', 'like', "%{$q}%")->orWhere('second_party', 'like', "%{$q}%"))->limit(15)->get();
            $clients = Client::where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('mobile', 'like', "%{$en}%"))->limit(15)->get();
        }
        if ($request->expectsJson()) {
            return response()->json([
                'cases' => $cases->map(fn ($c) => ['id' => $c->id, 'label' => $c->case_no.' — '.$c->client?->name, 'url' => route('cases.show', $c)]),
                'clients' => $clients->map(fn ($c) => ['label' => $c->name.' ('.$c->mobile.')', 'url' => route('clients.show', $c)]),
            ]);
        }

        return view('app.search', compact('q', 'cases', 'clients'));
    }
}
