<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToChamber, LogsActivity;

    protected $guarded = ['id'];

    public const METHODS = ['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank', 'cheque' => 'Cheque'];

    protected function casts(): array
    {
        return ['paid_at' => \App\Casts\DateOnly::class, 'amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $p) {
            if (! $p->receipt_no) {
                $count = static::withoutGlobalScopes()->where('chamber_id', $p->chamber_id)->count() + 1;
                $p->receipt_no = 'R-'.now()->format('y').'-'.str_pad((string) $count, 5, '0', STR_PAD_LEFT);
            }
        });
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function activityLabel(): string
    {
        return __('Payment').': '.$this->receipt_no;
    }
}
