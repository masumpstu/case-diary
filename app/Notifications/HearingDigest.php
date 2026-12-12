<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class HearingDigest extends Notification
{
    public function __construct(public int $today, public int $tomorrow, public int $pending, public array $lines = [])
    {
    }

    public function via($notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    public function title(): string
    {
        return __('Daily summary');
    }

    public function body(): string
    {
        return __('Today: :today hearings, tomorrow: :tomorrow, pending update: :pending', [
            'today' => num($this->today), 'tomorrow' => num($this->tomorrow), 'pending' => num($this->pending),
        ]);
    }

    public function toArray($notifiable): array
    {
        return ['title' => $this->title(), 'body' => $this->body(), 'lines' => $this->lines, 'url' => route('hearings.index', ['tab' => 'today'])];
    }

    public function toWebPush($notifiable): array
    {
        return ['title' => $this->title(), 'body' => $this->body(), 'url' => route('hearings.index', ['tab' => 'today'])];
    }
}
