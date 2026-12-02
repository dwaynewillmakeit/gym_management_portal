<?php

namespace App\Policies;

use App\Models\ClientNote;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Decisions R19: authors may edit or delete their own notes (while they can
 * still add notes); "manage client notes" covers everyone's notes.
 */
class ClientNotePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view client notes');
    }

    public function create(User $user): bool
    {
        return $user->can('view client notes') && $user->can('add client notes');
    }

    public function update(User $user, ClientNote $note): bool
    {
        return $this->ownsOrManages($user, $note);
    }

    public function delete(User $user, ClientNote $note): bool
    {
        return $this->ownsOrManages($user, $note);
    }

    private function ownsOrManages(User $user, ClientNote $note): bool
    {
        if ($user->can('manage client notes')) {
            return true;
        }

        return $note->isWrittenBy($user) && $this->create($user);
    }
}
