<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;

class CourtUsage extends Model
{
    use BelongsToChamber;

    public $timestamps = false;

    protected $guarded = ['id'];

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public static function touchCourt(?int $courtId): void
    {
        if (! $courtId || ! \App\Support\Tenant::id()) {
            return;
        }
        $usage = static::firstOrNew(['court_id' => $courtId, 'chamber_id' => \App\Support\Tenant::id()]);
        $usage->uses = ($usage->uses ?? 0) + 1;
        $usage->last_used_at = now();
        $usage->save();
    }
}
