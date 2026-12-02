<?php

namespace App\Policies;

use App\Enums\FinanceType;
use App\Models\FinanceTransaction;
use App\Models\User;

/**
 * Income and expenses have separate permissions ("view income",
 * "add expenses", ...). Class-level abilities take the FinanceType:
 * $this->authorize('create', [FinanceTransaction::class, FinanceType::Expense]).
 */
class FinanceTransactionPolicy
{
    public function viewSummary(User $user): bool
    {
        return $user->can('view finance summary');
    }

    public function viewAny(User $user, FinanceType $type): bool
    {
        return $user->can('view ' . $type->permissionNoun());
    }

    public function create(User $user, FinanceType $type): bool
    {
        return $user->can('add ' . $type->permissionNoun());
    }

    public function update(User $user, FinanceTransaction $transaction): bool
    {
        return $user->can('edit ' . $transaction->type->permissionNoun());
    }

    public function delete(User $user, FinanceTransaction $transaction): bool
    {
        return $user->can('delete ' . $transaction->type->permissionNoun());
    }
}
