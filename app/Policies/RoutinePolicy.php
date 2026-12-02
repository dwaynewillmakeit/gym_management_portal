<?php

namespace App\Policies;

use App\Models\Routine;
use App\Models\User;

/**
 * Decisions C42, R33. "manage routines": the user's own routines only.
 * "manage all routines": everyone's routines. Admin passes via Gate::before.
 */
class RoutinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage routines') || $user->can('manage all routines');
    }

    /** Sees everyone's routines, not just their own. */
    public function viewAll(User $user): bool
    {
        return $user->can('manage all routines');
    }

    public function view(User $user, Routine $routine): bool
    {
        return $user->can('manage all routines')
            || ($user->can('manage routines') && $routine->isOwnedBy($user));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Routine $routine): bool
    {
        return $this->view($user, $routine);
    }
}
