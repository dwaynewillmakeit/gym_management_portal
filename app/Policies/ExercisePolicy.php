<?php

namespace App\Policies;

use App\Models\Exercise;
use App\Models\User;

/** Decisions C41, R31. "manage exercises" also covers the exercise lists. */
class ExercisePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view exercises');
    }

    public function view(User $user, Exercise $exercise): bool
    {
        return $user->can('view exercises');
    }

    public function create(User $user): bool
    {
        return $user->can('view exercises') && $user->can('manage exercises');
    }

    public function update(User $user, Exercise $exercise): bool
    {
        return $this->create($user);
    }

    /** Categories, muscle groups and equipment lists. */
    public function manageLists(User $user): bool
    {
        return $user->can('manage exercises');
    }
}
