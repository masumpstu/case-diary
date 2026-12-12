<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToChamber, LogsActivity;

    protected $guarded = ['id'];

    public const CATEGORIES = ['court_fee' => 'Court fee', 'stamp' => 'Stamp & paper', 'travel' => 'Travel', 'copy' => 'Certified copy', 'clerk' => 'Clerk / Munshi', 'office' => 'Office', 'general' => 'Other'];

    protected function casts(): array
    {
        return ['spent_at' => \App\Casts\DateOnly::class, 'amount' => 'decimal:2'];
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }
}
