<?php

namespace App\Policies;

use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Models\User;

/**
 * Decisions R39. A session is visible to users who can see its plan's client
 * or group (same rules as plans, R36). Keep in step with
 * TrainingSession::scopeVisibleTo. Admin passes via Gate::before.
 */
class TrainingSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view training sessions');
    }

    public function view(User $user, TrainingSession $session): bool
    {
        return $this->viewForPlan($user, $session->plan);
    }

    public function update(User $user, TrainingSession $session): bool
    {
        return $this->manageForPlan($user, $session->plan);
    }

    /** Sessions card on a plan page. */
    public function viewForPlan(User $user, ?TrainingPlan $plan): bool
    {
        return $plan !== null
            && $user->can('view training sessions')
            && $this->canSeeTarget($user, $plan);
    }

    public function manageForPlan(User $user, ?TrainingPlan $plan): bool
    {
        return $this->viewForPlan($user, $plan) && $user->can('manage training sessions');
    }

    private function canSeeTarget(User $user, TrainingPlan $plan): bool
    {
        if ($plan->isGroupPlan()) {
            return $plan->group !== null && $user->can('view', $plan->group);
        }

        return $plan->client !== null && $user->can('view', $plan->client);
    }
}
