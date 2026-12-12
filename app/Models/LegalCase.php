<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LegalCase extends Model
{
    use BelongsToChamber, HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'legal_cases';

    protected $guarded = ['id'];

    public const STATUSES = ['running' => 'Running', 'won' => 'Won', 'lost' => 'Lost', 'disposed' => 'Disposed', 'order' => 'Order'];

    public const SIDES = ['plaintiff' => 'Plaintiff', 'defendant' => 'Defendant', 'petitioner' => 'Petitioner', 'respondent' => 'Respondent', 'complainant' => 'Complainant', 'accused' => 'Accused', 'appellant' => 'Appellant'];

    public const TYPES = ['দেওয়ানী মামলা', 'অর্থ ঋণ মামলা', 'পারিবারিক মামলা', 'সি.আর. মামলা', 'জি.আর. মামলা', 'দায়রা মামলা', 'নারী ও শিশু মামলা', 'এন.আই. অ্যাক্ট (চেক ডিজঅনার)', 'মিস কেস', 'রিট পিটিশন', 'ফৌজদারি আপিল', 'দেওয়ানী আপিল', 'ফৌজদারি রিভিশন', 'দেওয়ানী রিভিশন', 'জামিন আবেদন', 'সাইবার মামলা', 'শ্রম মামলা', 'দুর্নীতি মামলা', 'ভূমি জরিপ মামলা', 'উচ্ছেদ মামলা', 'বাটোয়ারা মামলা'];

    protected function casts(): array
    {
        return ['filing_date' => \App\Casts\DateOnly::class, 'next_hearing_date' => \App\Casts\DateOnly::class, 'agreed_fee' => 'decimal:2'];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function hearings()
    {
        return $this->hasMany(Hearing::class)->orderBy('hearing_date');
    }

    public function events()
    {
        return $this->hasMany(CaseEvent::class)->latest('event_date')->latest('id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function dueAmount(): float
    {
        return max(0, (float) $this->agreed_fee - $this->paidAmount());
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function sideLabel(): string
    {
        return $this->client_side ? __(self::SIDES[$this->client_side] ?? $this->client_side) : '';
    }

    public function courtLabel(): string
    {
        return $this->court?->label() ?? (string) $this->court_name;
    }

    public function partiesLabel(): string
    {
        return trim(($this->first_party ?: '—').' '.__('vs').' '.($this->second_party ?: '—'));
    }

    public function activityLabel(): string
    {
        return __('Case').': '.$this->case_no;
    }

    public function logEvent(string $type, string $title, ?string $body = null, $date = null): CaseEvent
    {
        return $this->events()->create([
            'chamber_id' => $this->chamber_id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'event_date' => $date ?? now()->toDateString(),
            'user_id' => auth()->id(),
        ]);
    }

    public function refreshNextHearing(): void
    {
        $next = $this->hearings()->where('status', 'scheduled')->orderBy('hearing_date')->first();
        $this->forceFill(['next_hearing_date' => $next?->hearing_date])->saveQuietly();
    }
}
