<?php

namespace App\Support\Reports;

use App\Enums\ClientMembershipStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipRefund;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Membership report figures (R51). Definitions:
 *
 * - Status counts are client-level (Client::withMembershipStatus) on the last
 *   elapsed day of the period; "active" includes "expiring soon".
 * - Sold = non-legacy memberships whose payment date falls in the period,
 *   split into purchases and renewals; cancelled ones still count as sold and
 *   are reported separately (cancelled_at in the period).
 * - Renewal rate = of the non-cancelled memberships that ended between the
 *   period start and its last elapsed day, the share whose client has a later
 *   non-cancelled membership starting no more than gym.renewal_grace_days
 *   after the end date.
 */
final class MembershipReport
{
    public static function build(ReportPeriod $period): array
    {
        $day = $period->lastElapsedDay();
        $count = fn (ClientMembershipStatus $s) => Client::withMembershipStatus($s, $day)->count();
        [$startUtc, $endUtc] = $period->utcBounds();

        $refunds = MembershipRefund::whereBetween('refunded_on', [$period->fromDate(), $period->toDate()]);

        return [
            'statusDay' => $day,
            'status' => [
                'active' => $count(ClientMembershipStatus::Active) + $count(ClientMembershipStatus::ExpiringSoon),
                'expiring' => $count(ClientMembershipStatus::ExpiringSoon),
                'upcoming' => $count(ClientMembershipStatus::Upcoming),
                'expired' => $count(ClientMembershipStatus::Expired),
            ],
            'purchases' => self::sold($period)->where('source', Membership::SOURCE_PURCHASE)->count(),
            'renewals' => self::sold($period)->where('source', Membership::SOURCE_RENEWAL)->count(),
            'cancellations' => Membership::where('cancelled_at', '>=', $startUtc)->where('cancelled_at', '<', $endUtc)->count(),
            'refunds' => (clone $refunds)->count(),
            'refundCents' => Money::sumToCents((clone $refunds)->sum('amount')),
            'newClients' => Client::where('created_at', '>=', $startUtc)->where('created_at', '<', $endUtc)->count(),
            'renewal' => self::renewalRate($period->from, $day),
            'graceDays' => self::graceDays(),
            'byPlan' => self::byPlan($period, $day),
            'monthly' => array_map(fn ($m) => [
                'month' => $m['month'],
                'purchases' => self::sold($period->sub($m['from'], $m['to']))->where('source', Membership::SOURCE_PURCHASE)->count(),
                'renewals' => self::sold($period->sub($m['from'], $m['to']))->where('source', Membership::SOURCE_RENEWAL)->count(),
                'cancellations' => self::cancelledIn($period->sub($m['from'], $m['to'])),
            ], $period->months()),
        ];
    }

    public static function graceDays(): int
    {
        return (int) config('gym.renewal_grace_days', 14);
    }

    /** Non-legacy memberships with a payment dated in the period. */
    private static function sold(ReportPeriod $period)
    {
        return Membership::where('source', '!=', Membership::SOURCE_LEGACY)
            ->whereHas('payment', fn ($p) => $p->whereBetween('date_paid', [$period->fromDate(), $period->toDate()]));
    }

    private static function cancelledIn(ReportPeriod $period): int
    {
        [$start, $end] = $period->utcBounds();

        return Membership::where('cancelled_at', '>=', $start)->where('cancelled_at', '<', $end)->count();
    }

    /** @return array{ended: int, renewed: int, rate: ?float} */
    private static function renewalRate(CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($from->gt($to)) {
            return ['ended' => 0, 'renewed' => 0, 'rate' => null];
        }
        $grace = self::graceDays();
        $ended = Membership::notCancelled()
            ->whereBetween('end_date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->get(['id', 'client_id', 'end_date']);
        if ($ended->isEmpty()) {
            return ['ended' => 0, 'renewed' => 0, 'rate' => null];
        }

        // Later memberships of the same clients, compared in PHP (portable date maths).
        $later = Membership::notCancelled()->whereIn('client_id', $ended->pluck('client_id')->unique())
            ->where('start_date', '>', $from->format('Y-m-d'))
            ->get(['id', 'client_id', 'start_date'])->groupBy('client_id');

        $renewed = $ended->filter(function ($m) use ($later, $grace) {
            $limit = $m->end_date->addDays($grace + 1)->format('Y-m-d');

            return ($later[$m->client_id] ?? collect())->contains(fn ($n) => $n->id !== $m->id
                && $n->start_date->format('Y-m-d') > $m->end_date->format('Y-m-d')
                && $n->start_date->format('Y-m-d') <= $limit);
        })->count();

        return ['ended' => $ended->count(), 'renewed' => $renewed, 'rate' => round($renewed * 100 / $ended->count(), 1)];
    }

    /** @return list<array{name: string, sold: int, active: int}> */
    private static function byPlan(ReportPeriod $period, CarbonImmutable $day): array
    {
        $sold = self::sold($period)->selectRaw('plan_name, count(*) as total')->groupBy('plan_name')->pluck('total', 'plan_name');
        $active = Membership::activeOn($day)->selectRaw('plan_name, count(*) as total')->groupBy('plan_name')->pluck('total', 'plan_name');

        return collect($sold->keys())->merge($active->keys())->unique()
            ->map(fn ($name) => ['name' => (string) $name, 'sold' => (int) ($sold[$name] ?? 0), 'active' => (int) ($active[$name] ?? 0)])
            ->sortByDesc(fn ($r) => [$r['sold'], $r['active']])->values()->all();
    }
}
