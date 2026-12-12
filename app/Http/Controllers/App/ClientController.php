<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use App\Models\MessageLog;
use App\Models\Payment;
use App\Support\Bangla;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $clients = Client::query()
            ->withCount('cases')
            ->when($q !== '', function ($query) use ($q) {
                $en = Bangla::toEn($q);
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$en}%")
                    ->orWhere('nid', 'like', "%{$en}%")
                    ->orWhere('address', 'like', "%{$q}%"));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('app.clients.index', compact('clients', 'q'));
    }

    public function lookup(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $en = Bangla::toEn($q);
        $clients = Client::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('mobile', 'like', "%{$en}%")))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'mobile']);

        return response()->json($clients->map(fn ($c) => ['id' => $c->id, 'label' => $c->name.' — '.num($c->mobile)]));
    }

    public function create()
    {
        return view('app.clients.form', ['client' => new Client(['sms_enabled' => true, 'whatsapp_enabled' => true, 'portal_enabled' => true])]);
    }

    public function store(ClientRequest $request)
    {
        $data = $request->payload();
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('clients', 'public');
        }
        $client = Client::create($data);
        if ($request->expectsJson()) {
            return response()->json(['id' => $client->id, 'label' => $client->name.' — '.num($client->mobile)]);
        }

        return redirect()->route('clients.show', $client)->with('success', __('Client saved.'));
    }

    public function show(Client $client)
    {
        $client->load(['cases' => fn ($q) => $q->with('court')->latest()]);
        $payments = Payment::where('client_id', $client->id)->with('legalCase')->latest('paid_at')->limit(20)->get();
        $messages = MessageLog::where('client_id', $client->id)->latest()->limit(15)->get();
        $documents = $client->documents()->latest()->limit(20)->get();
        $fee = (float) $client->cases->sum('agreed_fee');
        $paid = (float) Payment::where('client_id', $client->id)->sum('amount');

        return view('app.clients.show', compact('client', 'payments', 'messages', 'documents', 'fee', 'paid'));
    }

    public function edit(Client $client)
    {
        return view('app.clients.form', compact('client'));
    }

    public function update(ClientRequest $request, Client $client)
    {
        $data = $request->payload();
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('clients', 'public');
        }
        $client->update($data);

        return redirect()->route('clients.show', $client)->with('success', __('Client updated.'));
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return redirect()->route('clients.index')->with('success', __('Client deleted.'));
    }
}
