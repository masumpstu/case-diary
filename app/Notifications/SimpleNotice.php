<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SimpleNotice extends Notification
{
    public function __construct(public string $title, public string $body, public ?string $url = null, public bool $push = false)
    {
    }

    public function via($notifiable): array
    {
        return $this->push ? ['database', WebPushChannel::class] : ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toWebPush($notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
