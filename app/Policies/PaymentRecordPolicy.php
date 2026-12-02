<?php

namespace App\Policies;

use App\Models\PaymentRecord;
use App\Models\User;

class PaymentRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view payment records');
    }

    public function create(User $user): bool
    {
        return $user->can('add payment records');
    }

    /**
     * Payments linked to a membership are never editable or deletable on their
     * own. Admins bypass policies (Gate::before), so components enforce this
     * too via PaymentRecord::isLinkedToMembership().
     */
    public function update(User $user, PaymentRecord $paymentRecord): bool
    {
        return $user->can('edit payment records') && ! $paymentRecord->isLinkedToMembership();
    }

    public function delete(User $user, PaymentRecord $paymentRecord): bool
    {
        return $user->can('delete payment records') && ! $paymentRecord->isLinkedToMembership();
    }
}
