<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;

class MessageLog extends Model
{
    use BelongsToChamber;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function hearing()
    {
        return $this->belongsTo(Hearing::class);
    }

    public function waLink(): string
    {
        return 'https://wa.me/'.(\App\Support\Bangla::msisdn($this->to) ?? $this->to).'?text='.rawurlencode($this->message);
    }
}
