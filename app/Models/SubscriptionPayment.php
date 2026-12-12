<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['period_start' => \App\Casts\DateOnly::class, 'period_end' => \App\Casts\DateOnly::class, 'paid_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function chamber()
    {
        return $this->belongsTo(Chamber::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
