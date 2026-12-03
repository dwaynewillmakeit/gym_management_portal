<?php

namespace App\Policies;

use App\Models\User;

/** Gym settings page (MVP 16, R57). Admin passes via Gate::before. */
class SettingPolicy
{
    public function update(User $user): bool
    {
        return $user->can('manage settings');
    }
}
