<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Client extends Authenticatable
{
    use BelongsToChamber, HasFactory, LogsActivity, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return ['sms_enabled' => 'boolean', 'whatsapp_enabled' => 'boolean', 'portal_enabled' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function cases()
    {
        return $this->hasMany(LegalCase::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function getAuthPassword()
    {
        return '';
    }

    public function whatsappNumber(): ?string
    {
        return $this->whatsapp ?: $this->mobile;
    }

    public function activityLabel(): string
    {
        return __('Client').': '.$this->name;
    }

    public function totalDue(): float
    {
        $fee = (float) $this->cases()->sum('agreed_fee');
        $paid = (float) Payment::where('client_id', $this->id)->sum('amount');

        return max(0, $fee - $paid);
    }
}
