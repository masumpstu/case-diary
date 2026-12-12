<?php

namespace App\Notifications;

use App\Services\WebPushService;
use Illuminate\Notifications\Notification;

class WebPushChannel
{
    public function __construct(protected WebPushService $push)
    {
    }

    public function send($notifiable, Notification $notification): void
    {
        if (method_exists($notification, 'toWebPush')) {
            $data = $notification->toWebPush($notifiable);
            $this->push->sendToUser($notifiable, $data['title'], $data['body'], $data['url'] ?? null);
        }
    }
}
