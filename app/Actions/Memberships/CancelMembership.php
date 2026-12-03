<?php

namespace App\Actions\Memberships;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Support\BusinessDate;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels an active or upcoming membership. Records who, when and why.
 * The membership row and its payment are kept unchanged. Optionally records
 * one refund (C66–C67): full or partial, up to the amount paid, dated today or
 * earlier but not before the payment. Permission is checked by the caller;
 * these state rules apply to everyone, admins included.
 */
class CancelMembership
{
    /**
     * @param  array{amount: string, refunded_on: string, method: ?string, reference: ?string}|null  $refund
     */
    public function handle(User $actor, Membership $membership, ?string $reason, ?array $refund = null): Membership
    {
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['cancellationReason' => 'Give a reason for cancelling (at least 3 characters).']);
        }

        return DB::transaction(function () use ($actor, $membership, $reason, $refund) {
            $locked = Membership::whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['cancellationReason' => 'This membership is already cancelled.']);
            }
            if ($locked->status() === MembershipStatus::Expired) {
                throw ValidationException::withMessages(['cancellationReason' => 'An expired membership cannot be cancelled.']);
            }

            if ($refund !== null) {
                $this->recordRefund($locked, $refund);
            }

            $locked->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancellation_reason' => mb_substr($reason, 0, 500),
            ])->save();

            return $locked;
        });
    }

    private function recordRefund(Membership $membership, array $refund): void
    {
        $payment = PaymentRecord::where('membership_id', $membership->id)->first(); // not deleted
        if ($payment === null) {
            throw ValidationException::withMessages(['refundAmount' => 'This membership has no payment to refund.']);
        }
        if (MembershipRefund::where('membership_id', $membership->id)->exists()) {
            throw ValidationException::withMessages(['refundAmount' => 'This membership was already refunded.']);
        }

        $amount = (string) ($refund['amount'] ?? '');
        if (! Money::isValid($amount) || Money::toCents($amount) <= 0) {
            throw ValidationException::withMessages(['refundAmount' => 'Enter a refund amount greater than zero, with at most 2 decimals.']);
        }
        $paidCents = Money::sumToCents($payment->amount);
        if (Money::toCents($amount) > $paidCents) {
            throw ValidationException::withMessages(['refundAmount' => 'The refund can\'t be more than the amount paid (' . Money::formatCents($paidCents) . ').']);
        }

        $date = (string) ($refund['refunded_on'] ?? '');
        $paidOn = \Carbon\Carbon::parse($payment->date_paid)->format('Y-m-d');
        if (! BusinessDate::isValid($date) || $date > BusinessDate::today()->format('Y-m-d') || $date < $paidOn) {
            throw ValidationException::withMessages(['refundedOn' => 'The refund date must be between the payment date (' . BusinessDate::parse($paidOn)->format('M d, Y') . ') and today.']);
        }

        $method = $refund['method'] ?? null;
        if ($method !== null && ! array_key_exists($method, config('gym.payment_methods'))) {
            throw ValidationException::withMessages(['refundMethod' => 'Choose a payment method from the list.']);
        }
        $reference = trim((string) ($refund['reference'] ?? ''));

        (new MembershipRefund())->forceFill([
            'membership_id' => $membership->id,
            'payment_record_id' => $payment->id,
            'client_id' => $membership->client_id,
            'amount' => Money::fromCents(Money::toCents($amount)),
            'refunded_on' => $date,
            'method' => $method,
            'reference' => $reference === '' ? null : mb_substr($reference, 0, MembershipRefund::REFERENCE_MAX),
        ])->save();
    }
}
