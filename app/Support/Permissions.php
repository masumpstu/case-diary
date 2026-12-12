<?php

namespace App\Support;

use App\Models\User;

class Permissions
{
    public const ROLES = ['owner', 'junior', 'clerk', 'accountant'];

    public const PERMISSIONS = [
        'clients.view', 'clients.manage',
        'cases.view', 'cases.manage', 'cases.delete',
        'hearings.view', 'hearings.manage',
        'documents.view', 'documents.manage',
        'accounts.view', 'accounts.manage',
        'tasks.manage', 'notes.manage',
        'reports.view', 'messages.send',
        'drafts.manage', 'lawyers.manage',
        'settings.manage', 'users.manage', 'backup.download',
    ];

    public const DEFAULTS = [
        'owner' => ['*'],
        'junior' => ['clients.view', 'clients.manage', 'cases.view', 'cases.manage', 'hearings.view', 'hearings.manage', 'documents.view', 'documents.manage', 'tasks.manage', 'notes.manage', 'reports.view', 'messages.send', 'drafts.manage', 'lawyers.manage'],
        'clerk' => ['clients.view', 'clients.manage', 'cases.view', 'hearings.view', 'hearings.manage', 'documents.view', 'documents.manage', 'tasks.manage', 'notes.manage', 'reports.view', 'messages.send', 'drafts.manage'],
        'accountant' => ['clients.view', 'cases.view', 'hearings.view', 'accounts.view', 'accounts.manage', 'reports.view'],
    ];

    public static function matrix(): array
    {
        $custom = Tenant::get()?->setting('permissions', []) ?? [];
        $matrix = [];
        foreach (self::ROLES as $role) {
            $matrix[$role] = $role === 'owner' ? ['*'] : ($custom[$role] ?? self::DEFAULTS[$role]);
        }

        return $matrix;
    }

    public static function allows(User $user, string $permission): bool
    {
        if ($user->role === 'owner') {
            return true;
        }
        $granted = static::matrix()[$user->role] ?? [];

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }
}
