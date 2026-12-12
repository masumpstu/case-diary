<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Chamber extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'subscription_ends_at' => \App\Casts\DateOnly::class];
    }

    public const DEFAULT_SETTINGS = [
        'reminder_days_before' => 3,
        'reminder_one_day' => true,
        'reminder_send_time' => '09:00',
        'sms_reminders' => true,
        'whatsapp_reminders' => false,
        'result_message' => true,
        'own_sms_gateway' => false,
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function owner()
    {
        return $this->hasOne(User::class)->where('role', 'owner')->oldest();
    }

    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $settings = array_merge(self::DEFAULT_SETTINGS, $this->settings ?? []);

        return data_get($settings, $key, $default);
    }

    public function putSettings(array $values): void
    {
        $this->settings = array_merge($this->settings ?? [], $values);
        $this->save();
    }

    public function isUsable(): bool
    {
        if ($this->status === 'suspended') {
            return false;
        }
        if ($this->subscription_ends_at && $this->subscription_ends_at->endOfDay()->isPast()) {
            return false;
        }

        return true;
    }

    public function daysLeft(): ?int
    {
        return $this->subscription_ends_at ? (int) now()->startOfDay()->diffInDays($this->subscription_ends_at, false) : null;
    }

    public function storageLimitBytes(): ?int
    {
        $mb = $this->plan?->max_storage_mb;

        return $mb ? $mb * 1024 * 1024 : null;
    }

    public function canAddCase(): bool
    {
        $max = $this->plan?->max_cases;

        return ! $max || LegalCase::withoutGlobalScopes()->where('chamber_id', $this->id)->whereNull('deleted_at')->count() < $max;
    }

    public function canAddUser(): bool
    {
        $max = $this->plan?->max_users;

        return ! $max || $this->users()->count() < $max;
    }

    public function hasStorageFor(int $bytes): bool
    {
        $limit = $this->storageLimitBytes();

        return ! $limit || ($this->storage_used + $bytes) <= $limit;
    }

    public function applyPlan(Plan $plan, ?\DateTimeInterface $from = null): void
    {
        $start = $from ? \Illuminate\Support\Carbon::parse($from) : now();
        if ($this->subscription_ends_at && $this->subscription_ends_at->isFuture() && $this->plan_id === $plan->id) {
            $start = $this->subscription_ends_at->copy();
        }
        $this->plan_id = $plan->id;
        $this->subscription_ends_at = $start->copy()->addDays($plan->duration_days);
        $this->status = $plan->type === 'trial' ? 'trial' : 'active';
        $this->sms_balance += $plan->sms_credits;
        $this->save();
    }
}
