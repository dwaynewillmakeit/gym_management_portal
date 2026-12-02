<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * "manage roles" is an administrator-level permission: whoever holds it can
 * change what every role (including their own) is allowed to do. The Admin
 * role itself can never be renamed or have permissions removed (see Role\All).
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage roles');
    }

    public function create(User $user): bool
    {
        return $user->can('manage roles');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('manage roles');
    }
}
