<?php

namespace App\Http\Controllers;

use App\Models\MessageLog;
use App\Support\Settings;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function whatsappVerify(Request $request)
    {
        $token = (string) Settings::get('whatsapp.verify_token', '');
        if ($token !== '' && $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200);
        }
        abort(403);
    }

    public function whatsapp(Request $request)
    {
        $secret = (string) Settings::get('whatsapp.app_secret', '');
        if ($secret !== '') {
            $sig = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            abort_unless(hash_equals($sig, (string) $request->header('X-Hub-Signature-256')), 403);
        }
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) data_get($change, 'value.statuses', []) as $status) {
                    $this->updateStatus($status['id'] ?? null, $status['status'] ?? null, data_get($status, 'errors.0.title'));
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    public function sms(Request $request, string $token)
    {
        $expected = (string) Settings::get('sms_gateway.webhook_token', '');
        abort_if($expected === '' || ! hash_equals($expected, $token), 403);
        $id = $request->input('message_id', $request->input('id', $request->input('csms_id')));
        $this->updateStatus($id, strtolower((string) $request->input('status', 'delivered')));

        return response()->json(['ok' => true]);
    }

    protected function updateStatus(?string $id, ?string $status, ?string $error = null): void
    {
        if (! $id || ! $status) {
            return;
        }
        $map = ['delivered' => 'delivered', 'read' => 'delivered', 'sent' => 'sent', 'failed' => 'failed', 'undelivered' => 'failed'];
        if (! isset($map[$status])) {
            return;
        }
        MessageLog::withoutGlobalScopes()->where('provider_message_id', $id)->update(array_filter([
            'status' => $map[$status],
            'error' => $error,
        ]));
    }
}
