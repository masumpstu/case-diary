<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_default_trial' => 'boolean', 'price' => 'decimal:2'];
    }

    public function chambers()
    {
        return $this->hasMany(Chamber::class);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'en' && $this->name_en ? $this->name_en : $this->name;
    }

    public static function defaultTrial(): ?self
    {
        return static::where('is_default_trial', true)->where('is_active', true)->first()
            ?? static::where('type', 'trial')->where('is_active', true)->first();
    }
}
