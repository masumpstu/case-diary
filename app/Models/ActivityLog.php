<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class ActivityLog extends Model
{
    use BelongsToChamber;

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function chamber()
    {
        return $this->belongsTo(Chamber::class);
    }

    public static function record(string $action, ?Model $subject, string $description): void
    {
        try {
            static::create([
                'chamber_id' => $subject?->chamber_id ?? Tenant::id(),
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr($description, 0, 250),
                'ip' => request()?->ip(),
            ]);
        } catch (Throwable) {
            // never block the main action
        }
    }
}
