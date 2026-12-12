<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => \App\Casts\DateOnly::class, 'end_date' => \App\Casts\DateOnly::class, 'is_approximate' => 'boolean'];
    }

    public function title(): string
    {
        return app()->getLocale() === 'en' && $this->title_en ? $this->title_en : $this->title_bn;
    }
}
