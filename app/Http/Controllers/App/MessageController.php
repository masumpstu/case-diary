<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\MessageLog;
use App\Rules\BdMobile;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\SmsGateway;
use App\Services\Messaging\WhatsAppCloud;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    public function __construct(protected MessageService $service)
    {
    }

    public function index(Request $request)
    {
        $logs = MessageLog::with('client', 'legalCase')
            ->where('type', '!=', 'otp')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->query('channel')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->latest('scheduled_at')->latest('id')
            ->paginate(30)->withQueryString();
        $chamber = Tenant::get();
        $gateway = SmsGateway::forChamber($chamber);
        $wa = WhatsAppCloud::forChamber($chamber);
        $stats = MessageLog::where('type', '!=', 'otp')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('app.messages.index', compact('logs', 'chamber', 'gateway', 'wa', 'stats'));
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('chamber_id', Tenant::id())],
            'to' => ['required_without:client_id', 'nullable', 'string', new BdMobile],
            'channel' => ['required', Rule::in(['sms', 'whatsapp'])],
            'message' => ['required', 'string', 'max:1000'],
            'legal_case_id' => ['nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
        ]);
        $client = isset($data['client_id']) ? Client::find($data['client_id']) : null;
        $log = $this->service->queue(Tenant::get(), $client, $data['channel'], 'manual', $data['message'], $data['legal_case_id'] ?? null, null, $data['to'] ?? null);
        $log->refresh();
        if ($log->status === 'failed' && $log->channel === 'whatsapp') {
            return back()->with('error', __('WhatsApp API failed').': '.$log->error)->with('wa_link', $log->waLink());
        }

        return back()->with($log->status === 'failed' ? 'error' : 'success', $log->status === 'failed' ? __('Sending failed').': '.$log->error : __('Message sent.'));
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(['hearing_date', 'running', 'selected'])],
            'hearing_date' => ['required_if:audience,hearing_date', 'nullable', 'date'],
            'client_ids' => ['required_if:audience,selected', 'array'],
            'client_ids.*' => ['integer'],
            'channel' => ['required', Rule::in(['sms', 'whatsapp'])],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);
        $chamber = Tenant::get();
        $count = 0;
        if ($data['audience'] === 'hearing_date') {
            $hearings = Hearing::scheduled()->whereDate('hearing_date', $data['hearing_date'])->with('legalCase.client', 'legalCase.court')->get();
            foreach ($hearings as $h) {
                $client = $h->legalCase?->client;
                if (! $client || ($data['channel'] === 'sms' ? ! $client->sms_enabled : ! $client->whatsapp_enabled)) {
                    continue;
                }
                $text = MessageService::render($data['message'] ?: MessageService::template($chamber, 'reminder_before'), MessageService::vars($h));
                $this->service->queue($chamber, $client, $data['channel'], 'bulk', $text, $h->legal_case_id, $h->id);
                $count++;
            }
        } else {
            $request->validate(['message' => ['required']]);
            $clients = $data['audience'] === 'running'
                ? Client::whereHas('cases', fn ($q) => $q->where('status', 'running'))->get()
                : Client::whereIn('id', $data['client_ids'] ?? [])->get();
            foreach ($clients as $client) {
                if ($data['channel'] === 'sms' ? ! $client->sms_enabled : ! $client->whatsapp_enabled) {
                    continue;
                }
                $text = MessageService::render($data['message'], ['client_name' => $client->name, 'chamber' => $chamber->name, 'chamber_phone' => (string) $chamber->phone]);
                $this->service->queue($chamber, $client, $data['channel'], 'bulk', $text);
                $count++;
            }
        }

        return back()->with('success', __(':count messages queued.', ['count' => num($count)]));
    }

    public function retry(MessageLog $message)
    {
        abort_unless($message->status === 'failed', 400);
        $message->update(['status' => 'pending', 'error' => null, 'scheduled_at' => now()]);
        $this->service->deliver($message->fresh());

        return back()->with('success', __('Message re-sent.'));
    }

    public function remindNow(Hearing $hearing)
    {
        $hearing->load('legalCase.client', 'legalCase.court', 'legalCase.chamber');
        $client = $hearing->legalCase?->client;
        abort_unless($client, 404);
        $chamber = Tenant::get();
        $text = MessageService::render(MessageService::template($chamber, 'reminder_before'), MessageService::vars($hearing));
        $log = $this->service->queue($chamber, $client, request('channel') === 'whatsapp' ? 'whatsapp' : 'sms', 'manual', $text, $hearing->legal_case_id, $hearing->id);
        $log->refresh();

        return back()->with($log->status === 'failed' ? 'error' : 'success', $log->status === 'failed' ? __('Sending failed').': '.$log->error : __('Reminder sent to the client.'))
            ->with('wa_link', MessageService::waLink($client->whatsappNumber(), $text));
    }
}
