<?php

namespace App\Models\Concerns;

use App\Models\Chamber;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/** Records that are either global (chamber_id null) or owned by one chamber. */
trait SharedOrChamber
{
    public static function bootSharedOrChamber(): void
    {
        static::addGlobalScope('chamber', function (Builder $query) {
            if (Tenant::id()) {
                $table = $query->getModel()->getTable();
                $query->where(function ($q) use ($table) {
                    $q->whereNull($table.'.chamber_id')->orWhere($table.'.chamber_id', Tenant::id());
                });
            }
        });
    }

    public function chamber()
    {
        return $this->belongsTo(Chamber::class);
    }

    public function isGlobal(): bool
    {
        return $this->chamber_id === null;
    }
}
