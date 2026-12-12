<?php

namespace App\Models;

use App\Models\Concerns\SharedOrChamber;
use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    use SharedOrChamber;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (Court $court) {
            $court->search_text = mb_strtolower(implode(' ', array_filter([
                $court->name_bn, $court->name_en, $court->district, $court->district_en, $court->division, $court->division_en,
            ])));
        });
    }

    public function label(): string
    {
        $name = app()->getLocale() === 'en' && $this->name_en ? $this->name_en : $this->name_bn;
        $district = app()->getLocale() === 'en' && $this->district_en ? $this->district_en : $this->district;

        return $district && ! str_contains($name, (string) $district) ? $name.', '.$district : $name;
    }
}
