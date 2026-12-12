<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use BelongsToChamber, LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => \App\Casts\DateOnly::class, 'done_at' => 'datetime', 'is_done' => 'boolean'];
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function activityLabel(): string
    {
        return __('Task').': '.$this->title;
    }
}
