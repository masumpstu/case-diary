<?php

namespace App\Services\Messaging;

use App\Models\Chamber;
use App\Support\Bangla;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppCloud
{
    public function __construct(public array $config)
    {
    }

    public static function forChamber(?Chamber $chamber): self
    {
        $own = $chamber ? (array) $chamber->setting('whatsapp', []) : [];
        if (! empty($own['phone_number_id']) && ! empty($own['access_token'])) {
            return new self($own);
        }

        return new self((array) Settings::get('whatsapp', []));
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['phone_number_id']) && ! empty($this->config['access_token']);
    }

    public function templateFor(string $type): ?string
    {
        return $this->config['templates'][$type] ?? ($this->config['template_name'] ?? null) ?: null;
    }

    /**
     * @param  array<string,string>  $vars  placeholder values without braces
     * @return array{ok:bool,id:?string,response:string,error:?string}
     */
    public function send(string $to, string $text, string $type = 'manual', array $vars = []): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'id' => null, 'response' => '', 'error' => 'WhatsApp Cloud API is not configured'];
        }
        $msisdn = Bangla::msisdn($to);
        if (! $msisdn) {
            return ['ok' => false, 'id' => null, 'response' => '', 'error' => 'Invalid WhatsApp number'];
        }
        $version = $this->config['api_version'] ?? 'v21.0';
        $url = "https://graph.facebook.com/{$version}/{$this->config['phone_number_id']}/messages";
        $template = $this->templateFor($type);

        if ($template) {
            $order = array_filter(array_map('trim', explode(',', $this->config['param_order'] ?? 'client_name,case_no,court,date,purpose')));
            $parameters = array_map(fn ($key) => ['type' => 'text', 'text' => (string) ($vars[$key] ?? '-')], $order);
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $msisdn,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => $this->config['language'] ?? 'bn'],
                    'components' => $parameters ? [['type' => 'body', 'parameters' => array_values($parameters)]] : [],
                ],
            ];
        } else {
            $payload = ['messaging_product' => 'whatsapp', 'to' => $msisdn, 'type' => 'text', 'text' => ['body' => $text]];
        }

        try {
            $response = Http::timeout(20)->withToken($this->config['access_token'])->asJson()->post($url, $payload);
            $body = mb_substr((string) $response->body(), 0, 2000);
            $id = $response->json('messages.0.id');

            return ['ok' => $response->successful() && $id, 'id' => $id, 'response' => $body, 'error' => $response->successful() ? null : ($response->json('error.message') ?? 'HTTP '.$response->status())];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'response' => '', 'error' => mb_substr($e->getMessage(), 0, 250)];
        }
    }
}
