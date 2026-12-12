<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Settings;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    public static function keys(): ?array
    {
        $keys = Settings::get('vapid');

        return is_array($keys) && ! empty($keys['publicKey']) ? $keys : null;
    }

    public static function ensureKeys(): ?array
    {
        if ($keys = static::keys()) {
            return $keys;
        }
        try {
            $keys = VAPID::createVapidKeys();
            Settings::set('vapid', $keys);

            return $keys;
        } catch (Throwable) {
            return null;
        }
    }

    public function sendToUser(User $user, string $title, string $body, ?string $url = null): int
    {
        $keys = static::keys();
        $subs = $user->pushSubscriptions()->get();
        if (! $keys || $subs->isEmpty()) {
            return 0;
        }
        try {
            $push = new WebPush(['VAPID' => [
                'subject' => config('app.url') ?: 'mailto:admin@example.com',
                'publicKey' => $keys['publicKey'],
                'privateKey' => $keys['privateKey'],
            ]]);
            $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url ?? url('/dashboard')], JSON_UNESCAPED_UNICODE);
            foreach ($subs as $sub) {
                $push->queueNotification(Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]), $payload);
            }
            $sent = 0;
            foreach ($push->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                }
            }

            return $sent;
        } catch (Throwable) {
            return 0;
        }
    }
}
