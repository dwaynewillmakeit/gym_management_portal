<?php

namespace App\Policies;

use App\Models\TrainingGroup;
use App\Models\User;

/**
 * Decisions R29, C35. `view training groups` sees every group; a trainer with
 * only `view assigned clients` sees, read only, the active groups they
 * currently lead.
 */
class TrainingGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view training groups') || $user->can('view assigned clients');
    }

    public function view(User $user, TrainingGroup $group): bool
    {
        if ($user->can('view training groups')) {
            return true;
        }

        return $user->can('view assigned clients') && $group->isLedBy($user);
    }

    /** False when the user may only see the groups they lead. */
    public function viewAll(User $user): bool
    {
        return $user->can('view training groups');
    }

    /** Create and edit groups, add and remove members, assign and end trainers. */
    public function create(User $user): bool
    {
        return $user->can('view training groups') && $user->can('manage training groups');
    }

    public function update(User $user, TrainingGroup $group): bool
    {
        return $this->create($user);
    }

    /** Group progress page (R47): visible group plus assessments or workout logs. */
    public function viewProgress(User $user, TrainingGroup $group): bool
    {
        return ($user->can('view progress reports') || $user->can('view workout logs'))
            && $this->view($user, $group);
    }
}
