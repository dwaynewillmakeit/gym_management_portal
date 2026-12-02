<?php

namespace App\Policies;

use App\Models\ClientTrainerAssignment;
use App\Models\User;

/**
 * Decisions R27. Who can see a client's trainers follows who can see the
 * client (ClientPolicy::view, checked by the profile page); changing
 * assignments needs `assign trainers`.
 */
class ClientTrainerAssignmentPolicy
{
    public function create(User $user): bool
    {
        return $user->can('assign trainers');
    }

    public function update(User $user, ClientTrainerAssignment $assignment): bool
    {
        return $user->can('assign trainers');
    }
}
