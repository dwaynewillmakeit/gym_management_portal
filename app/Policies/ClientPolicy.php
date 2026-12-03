<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /** Trainers with only `view assigned clients` get a list limited to their clients (decisions C32). */
    public function viewAny(User $user): bool
    {
        return $user->can('view clients') || $user->can('view assigned clients');
    }

    public function view(User $user, Client $client): bool
    {
        if ($user->can('view clients')) {
            return true;
        }

        return $user->can('view assigned clients') && $client->isAssignedTo($user);
    }

    /** False when the user may only see the clients assigned to them. */
    public function viewAll(User $user): bool
    {
        return $user->can('view clients');
    }

    public function create(User $user): bool
    {
        return $user->can('add clients');
    }

    public function update(User $user, Client $client): bool
    {
        return $user->can('edit clients');
    }

    /**
     * Progress page (R47): the client must be visible, plus assessments
     * (`view progress reports`) or workout logs (`view workout logs`).
     */
    public function viewProgress(User $user, Client $client): bool
    {
        return ($user->can('view progress reports') || $user->can('view workout logs'))
            && $this->view($user, $client);
    }
}
