<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\Membership;
use App\Models\User;

/**
 * Permission checks only. State rules (e.g. an expired membership can't be
 * cancelled) live in the membership actions so they also bind admins, who
 * pass every policy through Gate::before.
 */
class MembershipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view memberships');
    }

    public function view(User $user, Membership $membership): bool
    {
        return $user->can('view memberships');
    }

    public function purchase(User $user): bool
    {
        return $user->can('purchase memberships');
    }

    public function renew(User $user, Client $client): bool
    {
        return $user->can('renew memberships');
    }

    public function cancel(User $user, Membership $membership): bool
    {
        return $user->can('cancel memberships');
    }

    /** Refund while cancelling (C66): also needs cancel and the payment records it changes. */
    public function refund(User $user, Membership $membership): bool
    {
        return $user->can('refund memberships')
            && $this->cancel($user, $membership)
            && $user->can('view payment records');
    }

    /** PDF receipt (MVP 14, R54). Callers also check Membership::hasReceipt() (holds for admins). */
    public function viewReceipt(User $user, Membership $membership): bool
    {
        return $this->view($user, $membership)
            && $user->can('view payment records')
            && $membership->hasReceipt();
    }

    public function overridePrice(User $user): bool
    {
        return $user->can('override membership prices');
    }

    public function backdate(User $user): bool
    {
        return $user->can('backdate memberships');
    }
}
