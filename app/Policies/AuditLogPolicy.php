<?php

namespace App\Policies;

use App\Models\User;

/**
 * Audit history (MVP 16, C83). Read-only for everyone: entries are never
 * edited or deleted. Admin passes via Gate::before.
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view audit log');
    }
}
