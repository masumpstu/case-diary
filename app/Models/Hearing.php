<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hearing extends Model
{
    use BelongsToChamber, HasFactory, LogsActivity;

    protected $guarded = ['id'];

    public const PURPOSES = ['হাজিরা', 'জবাব', 'চার্জ শুনানি', 'সাক্ষ্য', 'যুক্তিতর্ক', 'রায়', 'আদেশ', 'জামিন শুনানি', 'প্রতিবেদন দাখিল', 'ইস্যু গঠন', 'আপস মীমাংসা', 'শুনানি', 'পরবর্তী তারিখ'];

    protected function casts(): array
    {
        return ['hearing_date' => \App\Casts\DateOnly::class, 'result_at' => 'datetime'];
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function nextHearing()
    {
        return $this->belongsTo(Hearing::class, 'next_hearing_id');
    }

    public function previousHearing()
    {
        return $this->belongsTo(Hearing::class, 'previous_hearing_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function messages()
    {
        return $this->hasMany(MessageLog::class);
    }

    public function scopeScheduled($q)
    {
        return $q->where('status', 'scheduled');
    }

    public function scopeUpdatePending($q)
    {
        return $q->where('status', 'scheduled')->whereDate('hearing_date', '<', today());
    }

    public function isPending(): bool
    {
        return $this->status === 'scheduled' && $this->hearing_date->lt(today());
    }

    public function colorStatus(): string
    {
        if ($this->status === 'done') {
            return 'done';
        }
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }
        if ($this->hearing_date->isToday()) {
            return 'today';
        }

        return $this->hearing_date->isPast() ? 'pending' : 'upcoming';
    }

    public function activityLabel(): string
    {
        return __('Hearing').': '.($this->legalCase?->case_no).' ('.$this->hearing_date?->toDateString().')';
    }
}
