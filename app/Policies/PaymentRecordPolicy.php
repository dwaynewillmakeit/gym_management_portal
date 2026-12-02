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

    public function update(User $user, PaymentRecord $paymentRecord): bool
    {
        return $user->can('edit payment records');
    }

    public function delete(User $user, PaymentRecord $paymentRecord): bool
    {
        return $user->can('delete payment records');
    }
}
