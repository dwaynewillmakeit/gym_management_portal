<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Models\WorkoutLog;

/**
 * Decisions R42. A log is visible to users who can see its client
 * (ClientPolicy), so trainers only reach logs of their own clients. Admin
 * passes via Gate::before.
 */
class WorkoutLogPolicy
{
    public function view(User $user, WorkoutLog $log): bool
    {
        return $log->client !== null && $this->viewForClient($user, $log->client);
    }

    public function update(User $user, WorkoutLog $log): bool
    {
        return $log->client !== null && $this->manageForClient($user, $log->client);
    }

    public function delete(User $user, WorkoutLog $log): bool
    {
        return $this->update($user, $log);
    }

    /** Workout logs card on a client profile. */
    public function viewForClient(User $user, Client $client): bool
    {
        return $user->can('view workout logs') && $user->can('view', $client);
    }

    /** Edit and delete the client's logs. */
    public function manageForClient(User $user, Client $client): bool
    {
        return $this->viewForClient($user, $client) && $user->can('manage workout logs');
    }

    /** New logs also need an Active client (R43). */
    public function createForClient(User $user, Client $client): bool
    {
        return $this->manageForClient($user, $client) && $client->isActive();
    }

    /**
     * Group log screen (R45): the group must be visible (trainers: groups they
     * lead) and active. Each member saved also needs createForClient.
     */
    public function createForGroup(User $user, TrainingGroup $group): bool
    {
        return $user->can('view workout logs')
            && $user->can('manage workout logs')
            && $group->is_active
            && $user->can('view', $group);
    }
}
