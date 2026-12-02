<?php

namespace App\Support\Memberships;

use App\Models\Client;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Support\BusinessDate;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns legacy payment records (period_start / period_end, no membership)
 * into "legacy" memberships, one per payment, and links them.
 *
 * Safety rules:
 * - Payment rows are never changed except for setting membership_id.
 * - Soft-deleted, invalid and ambiguous (overlapping or duplicate) payments are
 *   reported and left untouched for staff review. Nothing is guessed or merged.
 * - The plan is unknown, so plan fields stay null; no plan is invented.
 * - Re-running skips payments that are already linked (idempotent).
 */
class LegacyBackfill
{
    public const LEGACY_PLAN_NAME = 'Legacy payment (plan unknown)';

    /**
     * @return array{
     *   total:int, already_linked:int, deleted:int, eligible:Collection, invalid:array, ambiguous:array,
     *   totals:array{all_active_cents:int, eligible_cents:int, linked_cents:int}
     * }
     */
    public function analyse(): array
    {
        $payments = PaymentRecord::withTrashed()->orderBy('client_id')->orderBy('period_start')->orderBy('id')->get();
        $clientIds = Client::pluck('id')->flip();

        $report = [
            'total' => $payments->count(),
            'already_linked' => 0,
            'deleted' => 0,
            'eligible' => collect(),
            'invalid' => [],
            'ambiguous' => [],
            'totals' => ['all_active_cents' => 0, 'eligible_cents' => 0, 'linked_cents' => 0],
        ];

        $candidates = collect();

        foreach ($payments as $p) {
            $cents = Money::isValid((string) $p->amount) ? Money::toCents((string) $p->amount) : null;

            if (! $p->trashed() && $cents !== null) {
                $report['totals']['all_active_cents'] += $cents;
            }

            if ($p->membership_id !== null) {
                $report['already_linked']++;
                $report['totals']['linked_cents'] += $cents ?? 0;
                continue;
            }

            if ($p->trashed()) {
                $report['deleted']++;
                continue;
            }

            $reason = $this->invalidReason($p, $cents, $clientIds);
            if ($reason !== null) {
                $report['invalid'][] = ['payment_id' => $p->id, 'client_id' => $p->client_id, 'reason' => $reason];
                continue;
            }

            $candidates->push($p);
        }

        foreach ($candidates->groupBy('client_id') as $clientId => $clientPayments) {
            $existing = Membership::where('client_id', $clientId)->notCancelled()->get(['id', 'start_date', 'end_date']);

            foreach ($clientPayments as $p) {
                $reason = $this->ambiguityReason($p, $clientPayments, $existing);

                if ($reason !== null) {
                    $report['ambiguous'][] = ['payment_id' => $p->id, 'client_id' => $p->client_id, 'reason' => $reason];
                } else {
                    $report['eligible']->push($p);
                    $report['totals']['eligible_cents'] += Money::toCents((string) $p->amount);
                }
            }
        }

        return $report;
    }

    /** Creates legacy memberships for the eligible payments. Returns how many were created. */
    public function run(): int
    {
        $created = 0;
        $warningDays = (int) config('gym.legacy_expiry_warning_days', 7);

        foreach ($this->analyse()['eligible'] as $payment) {
            $created += DB::transaction(function () use ($payment, $warningDays) {
                Client::whereKey($payment->client_id)->lockForUpdate()->first();
                $p = PaymentRecord::whereKey($payment->id)->lockForUpdate()->first();

                // Re-check inside the lock: linked or overlapping since the analysis?
                $start = BusinessDate::parse(substr((string) $p->period_start, 0, 10));
                $end = BusinessDate::parse(substr((string) $p->period_end, 0, 10));
                if ($p->membership_id !== null
                    || Membership::where('client_id', $p->client_id)->overlapping($start, $end)->exists()) {
                    return 0;
                }

                $membership = new Membership();
                $membership->forceFill([
                    'client_id' => $p->client_id,
                    'membership_plan_id' => null,
                    'plan_name' => self::LEGACY_PLAN_NAME,
                    'agreed_price' => Money::fromCents(Money::toCents((string) $p->amount)),
                    'start_date' => $start,
                    'end_date' => $end,
                    'warn_from_date' => MembershipPeriod::warnFrom($end, $warningDays),
                    'source' => Membership::SOURCE_LEGACY,
                    'created_by' => $p->created_by,
                ]);
                $membership->save();

                // Only membership_id changes; no timestamps or audit columns are touched.
                PaymentRecord::withTrashed()->whereKey($p->id)->toBase()->update(['membership_id' => $membership->id]);

                return 1;
            });
        }

        return $created;
    }

    private function invalidReason(PaymentRecord $p, ?int $cents, Collection $clientIds): ?string
    {
        if (! $clientIds->has($p->client_id)) {
            return 'client not found';
        }
        $start = substr((string) $p->period_start, 0, 10);
        $end = substr((string) $p->period_end, 0, 10);
        if (! BusinessDate::isValid($start) || ! BusinessDate::isValid($end)) {
            return 'missing or invalid period dates';
        }
        if ($end < $start) {
            return 'period end is before period start';
        }
        if (! BusinessDate::isValid(substr((string) $p->date_paid, 0, 10))) {
            return 'missing or invalid payment date';
        }
        if ($cents === null || $cents <= 0) {
            return 'missing, invalid or non-positive amount';
        }

        return null;
    }

    private function ambiguityReason(PaymentRecord $p, Collection $siblings, Collection $existing): ?string
    {
        $start = substr((string) $p->period_start, 0, 10);
        $end = substr((string) $p->period_end, 0, 10);

        foreach ($siblings as $other) {
            if ($other->id === $p->id) {
                continue;
            }
            $oStart = substr((string) $other->period_start, 0, 10);
            $oEnd = substr((string) $other->period_end, 0, 10);
            if ($oStart <= $end && $oEnd >= $start) {
                return ($oStart === $start && $oEnd === $end)
                    ? "duplicate period of payment #{$other->id}"
                    : "period overlaps payment #{$other->id}";
            }
        }

        foreach ($existing as $m) {
            if ($m->start_date->format('Y-m-d') <= $end && $m->end_date->format('Y-m-d') >= $start) {
                return "period overlaps existing membership #{$m->id}";
            }
        }

        return null;
    }
}
