<?php

namespace App\Models\Concerns;

use App\Models\Chamber;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToChamber
{
    public static function bootBelongsToChamber(): void
    {
        static::addGlobalScope('chamber', function (Builder $query) {
            if (Tenant::id()) {
                $query->where($query->getModel()->getTable().'.chamber_id', Tenant::id());
            }
        });

        static::creating(function ($model) {
            if (! $model->chamber_id && Tenant::id()) {
                $model->chamber_id = Tenant::id();
            }
        });
    }

    public function chamber()
    {
        return $this->belongsTo(Chamber::class);
    }
}
