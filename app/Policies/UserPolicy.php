<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('view user accounts');
    }

    public function create(User $actor): bool
    {
        return $actor->can('add user accounts');
    }

    /**
     * Only administrators may edit an administrator's account
     * (name, email, password, active status).
     */
    public function update(User $actor, User $target): bool
    {
        return $actor->can('edit user accounts') && ! $target->isAdmin();
    }

    /**
     * Only administrators may change an administrator's roles.
     * Granting the Admin role itself is checked in User\All.
     */
    public function assignRoles(User $actor, User $target): bool
    {
        return $actor->can('assign roles') && ! $target->isAdmin();
    }
}
