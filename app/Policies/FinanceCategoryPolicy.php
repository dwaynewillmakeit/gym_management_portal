<?php

namespace App\Policies;

use App\Models\FinanceCategory;
use App\Models\User;

class FinanceCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage finance categories');
    }

    public function create(User $user): bool
    {
        return $user->can('manage finance categories');
    }

    public function update(User $user, FinanceCategory $category): bool
    {
        return $user->can('manage finance categories');
    }
}
