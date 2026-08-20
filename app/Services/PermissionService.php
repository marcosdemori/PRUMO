<?php

namespace App\Services;

use App\Models\User;

class PermissionService
{
    public function allows(?User $user, string $permission): bool
    {
        if (! $user || ! $user->active || ! $user->company_id) return false;
        $permissions = config('permissions.roles.'.$user->role, []);
        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public function assert(User $user, string $permission): void
    {
        abort_unless($this->allows($user, $permission), 403);
    }
}
