<?php

namespace App\Policies;

use App\Models\TrainerProfile;
use App\Models\User;

/** Decisions R27. */
class TrainerProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view trainers');
    }

    public function view(User $user, TrainerProfile $trainer): bool
    {
        return $user->can('view trainers');
    }

    public function create(User $user): bool
    {
        return $user->can('view trainers') && $user->can('manage trainers');
    }

    public function update(User $user, TrainerProfile $trainer): bool
    {
        return $this->create($user);
    }
}
