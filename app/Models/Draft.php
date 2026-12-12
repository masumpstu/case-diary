<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use Illuminate\Database\Eloquent\Model;

class Draft extends Model
{
    use BelongsToChamber;

    protected $guarded = ['id'];

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function template()
    {
        return $this->belongsTo(DraftTemplate::class, 'draft_template_id');
    }
}
