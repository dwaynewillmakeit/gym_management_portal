<?php

namespace App\Actions\Memberships;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels an active or upcoming membership. Records who, when and why.
 * The membership row and its payment are kept unchanged; no refund is made
 * (refunds are a later MVP). Permission is checked by the caller; these state
 * rules apply to everyone, admins included.
 */
class CancelMembership
{
    public function handle(User $actor, Membership $membership, ?string $reason): Membership
    {
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['cancellationReason' => 'Give a reason for cancelling (at least 3 characters).']);
        }

        return DB::transaction(function () use ($actor, $membership, $reason) {
            $locked = Membership::whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['cancellationReason' => 'This membership is already cancelled.']);
            }
            if ($locked->status() === MembershipStatus::Expired) {
                throw ValidationException::withMessages(['cancellationReason' => 'An expired membership cannot be cancelled.']);
            }

            $locked->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancellation_reason' => mb_substr($reason, 0, 500),
            ])->save();

            return $locked;
        });
    }
}
