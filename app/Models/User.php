<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = ['id', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public const ROLE_LABELS = [
        'super_admin' => 'Super Admin',
        'owner' => 'Lawyer (Owner)',
        'junior' => 'Junior Lawyer',
        'clerk' => 'Munshi / Clerk',
        'accountant' => 'Accountant',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    public function chamber()
    {
        return $this->belongsTo(Chamber::class);
    }

    public function pushSubscriptions()
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function hasPerm(string $permission): bool
    {
        return Permissions::allows($this, $permission);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret && $this->two_factor_confirmed_at;
    }

    public function roleLabel(): string
    {
        return __(self::ROLE_LABELS[$this->role] ?? $this->role);
    }
}
