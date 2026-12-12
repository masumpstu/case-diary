<?php

namespace App\Services\Messaging;

use App\Models\Chamber;
use App\Support\Bangla;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SmsGateway
{
    /** Starting templates for popular Bangladeshi providers. Verify against your provider's docs. */
    public const PRESETS = [
        'bulksmsbd' => [
            'label' => 'BulkSMSBD',
            'method' => 'GET',
            'url' => 'http://bulksmsbd.net/api/smsapi',
            'params' => "api_key={api_key}\ntype=text\nnumber={number}\nsenderid={sender_id}\nmessage={message}",
            'success_keyword' => '202',
        ],
        'sslwireless' => [
            'label' => 'SSL Wireless (SMS Plus)',
            'method' => 'GET',
            'url' => 'https://smsplus.sslwireless.com/api/v3/send-sms',
            'params' => "api_token={api_key}\nsid={sender_id}\nmsisdn={number}\nsms={message}\ncsms_id={uid}",
            'success_keyword' => 'SUCCESS',
        ],
        'alpha' => [
            'label' => 'Alpha SMS (sms.net.bd)',
            'method' => 'GET',
            'url' => 'https://api.sms.net.bd/sendsms',
            'params' => "api_key={api_key}\nmsg={message}\nto={number}",
            'success_keyword' => '"error":0',
        ],
        'greenweb' => [
            'label' => 'Greenweb',
            'method' => 'POST',
            'url' => 'https://api.greenweb.com.bd/api.php',
            'params' => "token={api_key}\nto={number_local}\nmessage={message}",
            'success_keyword' => 'Ok',
        ],
        'elitbuzz' => [
            'label' => 'Elitbuzz',
            'method' => 'GET',
            'url' => 'https://msg.elitbuzz-bd.com/smsapi',
            'params' => "api_key={api_key}\ntype=unicode\ncontacts={number_local}\nsenderid={sender_id}\nmsg={message}",
            'success_keyword' => 'SMS SUBMITTED',
        ],
        'custom' => [
            'label' => 'Custom HTTP API',
            'method' => 'GET',
            'url' => '',
            'params' => "api_key={api_key}\nto={number}\nsender={sender_id}\nmessage={message}",
            'success_keyword' => '',
        ],
    ];

    public function __construct(public array $config, public bool $usesSystemGateway = true)
    {
    }

    public static function forChamber(?Chamber $chamber): self
    {
        if ($chamber && $chamber->setting('own_sms_gateway') && ! empty($chamber->setting('sms_gateway.url'))) {
            return new self((array) $chamber->setting('sms_gateway'), false);
        }

        return new self((array) Settings::get('sms_gateway', []), true);
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['url']) && ! empty($this->config['enabled'] ?? true);
    }

    public static function segments(string $message): int
    {
        $len = mb_strlen($message);
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $message);
        if ($unicode) {
            return $len <= 70 ? 1 : (int) ceil($len / 67);
        }

        return $len <= 160 ? 1 : (int) ceil($len / 153);
    }

    public static function parseLines(?string $lines): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\n|\r/', (string) $lines) as $line) {
            if (! str_contains($line, '=') && ! str_contains($line, ':')) {
                continue;
            }
            $sep = str_contains($line, '=') ? '=' : ':';
            [$k, $v] = array_map('trim', explode($sep, $line, 2));
            if ($k !== '') {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /** @return array{ok:bool,id:?string,response:string,error:?string} */
    public function send(string $to, string $message): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'id' => null, 'response' => '', 'error' => 'SMS gateway is not configured'];
        }
        $msisdn = Bangla::msisdn($to);
        if (! $msisdn) {
            return ['ok' => false, 'id' => null, 'response' => '', 'error' => 'Invalid mobile number'];
        }
        $uid = Str::upper(Str::random(12));
        $vars = [
            '{api_key}' => (string) ($this->config['api_key'] ?? ''),
            '{sender_id}' => (string) ($this->config['sender_id'] ?? ''),
            '{number}' => $msisdn,
            '{number_local}' => substr($msisdn, 2),
            '{message}' => $message,
            '{uid}' => $uid,
        ];
        $params = array_map(fn ($v) => strtr($v, $vars), static::parseLines($this->config['params'] ?? ''));
        $headers = array_map(fn ($v) => strtr($v, $vars), static::parseLines($this->config['headers'] ?? ''));
        $method = strtoupper($this->config['method'] ?? 'GET');

        try {
            $request = Http::timeout(20)->withHeaders($headers);
            $response = match ($method) {
                'POST' => $request->asForm()->post($this->config['url'], $params),
                'POST_JSON' => $request->asJson()->post($this->config['url'], $params),
                default => $request->get($this->config['url'], $params),
            };
            $body = mb_substr((string) $response->body(), 0, 2000);
            $keyword = trim((string) ($this->config['success_keyword'] ?? ''));
            $ok = $response->successful() && ($keyword === '' || stripos($body, $keyword) !== false);
            $id = null;
            $json = $response->json();
            if (is_array($json)) {
                $id = data_get($json, $this->config['id_path'] ?? 'message_id') ?? data_get($json, 'smsinfo.0.reference_id') ?? data_get($json, 'data.request_id');
            }

            return ['ok' => $ok, 'id' => $id ? (string) $id : $uid, 'response' => $body, 'error' => $ok ? null : 'Gateway rejected: HTTP '.$response->status()];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'response' => '', 'error' => mb_substr($e->getMessage(), 0, 250)];
        }
    }
}
