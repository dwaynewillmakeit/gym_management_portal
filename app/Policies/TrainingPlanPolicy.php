<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\TrainingGroup;
use App\Models\TrainingPlan;
use App\Models\User;

/**
 * Decisions C46, R36. A plan is visible only to users who can see its client
 * (ClientPolicy) or its group (TrainingGroupPolicy), so trainers only reach
 * plans of their own clients and groups. Admin passes via Gate::before.
 */
class TrainingPlanPolicy
{
    public function view(User $user, TrainingPlan $plan): bool
    {
        return $user->can('view training plans') && $this->canSeeTarget($user, $plan);
    }

    public function update(User $user, TrainingPlan $plan): bool
    {
        return $user->can('view training plans')
            && $user->can('manage training plans')
            && $this->canSeeTarget($user, $plan);
    }

    public function delete(User $user, TrainingPlan $plan): bool
    {
        return $this->update($user, $plan);
    }

    /** Plans card on a client profile. */
    public function viewForClient(User $user, Client $client): bool
    {
        return $user->can('view training plans') && $user->can('view', $client);
    }

    public function createForClient(User $user, Client $client): bool
    {
        return $this->viewForClient($user, $client) && $user->can('manage training plans');
    }

    /** Plans card on a training group page. */
    public function viewForGroup(User $user, TrainingGroup $group): bool
    {
        return $user->can('view training plans') && $user->can('view', $group);
    }

    public function createForGroup(User $user, TrainingGroup $group): bool
    {
        return $this->viewForGroup($user, $group) && $user->can('manage training plans');
    }

    private function canSeeTarget(User $user, TrainingPlan $plan): bool
    {
        if ($plan->isGroupPlan()) {
            return $plan->group !== null && $user->can('view', $plan->group);
        }

        return $plan->client !== null && $user->can('view', $plan->client);
    }
}
