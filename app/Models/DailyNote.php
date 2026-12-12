<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;

class DailyNote extends Model
{
    use BelongsToChamber;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['note_date' => \App\Casts\DateOnly::class];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }
}
