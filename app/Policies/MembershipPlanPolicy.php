<?php

namespace App\Policies;

use App\Models\MembershipPlan;
use App\Models\User;

class MembershipPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view membership plans');
    }

    public function create(User $user): bool
    {
        return $user->can('manage membership plans');
    }

    public function update(User $user, MembershipPlan $plan): bool
    {
        return $user->can('manage membership plans');
    }
}
