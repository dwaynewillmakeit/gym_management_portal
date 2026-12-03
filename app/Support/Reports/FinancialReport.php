<?php

namespace App\Support\Reports;

use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Support\Finance\FinanceSummary;
use App\Support\Money;

/**
 * Financial report figures (C67, R50). Totals come from FinanceSummary (the
 * only place income / expense totals are calculated); this adds the monthly
 * split and membership revenue by plan and by payment method, net of refunds
 * dated in the period.
 */
final class FinancialReport
{
    public static function build(ReportPeriod $period): array
    {
        $totals = FinanceSummary::forPeriod($period->fromDate(), $period->toDate());

        $monthly = array_map(function ($m) {
            $t = FinanceSummary::forPeriod($m['from']->format('Y-m-d'), $m['to']->format('Y-m-d'));

            return [
                'month' => $m['month'],
                'membershipGrossCents' => $t['membershipGrossCents'],
                'refundCents' => $t['refundCents'],
                'otherIncomeCents' => $t['otherIncomeCents'],
                'incomeCents' => $t['incomeCents'],
                'expenseCents' => $t['expenseCents'],
                'netCents' => $t['netCents'],
            ];
        }, $period->months());

        return [
            'totals' => $totals,
            'monthly' => $monthly,
            'byPlan' => self::byPlan($period),
            'byMethod' => self::byMethod($period),
        ];
    }

    /** @return list<array{name: string, payments: int, grossCents: int, refundCents: int, netCents: int}> largest net first */
    private static function byPlan(ReportPeriod $period): array
    {
        $payments = PaymentRecord::query()
            ->leftJoin('memberships', 'memberships.id', '=', 'payment_records.membership_id')
            ->whereBetween('payment_records.date_paid', [$period->fromDate(), $period->toDate()])
            ->selectRaw("coalesce(memberships.plan_name, 'No membership') as name, count(*) as payments, sum(payment_records.amount) as total")
            ->groupBy('name')->get()->keyBy('name');
        $refunds = MembershipRefund::query()
            ->join('memberships', 'memberships.id', '=', 'membership_refunds.membership_id')
            ->whereBetween('membership_refunds.refunded_on', [$period->fromDate(), $period->toDate()])
            ->selectRaw('memberships.plan_name as name, sum(membership_refunds.amount) as total')
            ->groupBy('name')->pluck('total', 'name');

        return collect($payments->keys())->merge($refunds->keys())->unique()
            ->map(function ($name) use ($payments, $refunds) {
                $gross = Money::sumToCents($payments[$name]->total ?? null);
                $refund = Money::sumToCents($refunds[$name] ?? null);

                return ['name' => (string) $name, 'payments' => (int) ($payments[$name]->payments ?? 0), 'grossCents' => $gross, 'refundCents' => $refund, 'netCents' => $gross - $refund];
            })
            ->sortByDesc('netCents')->values()->all();
    }

    /** @return list<array{name: string, payments: int, grossCents: int, refundCents: int, netCents: int}> */
    private static function byMethod(ReportPeriod $period): array
    {
        $labels = config('gym.payment_method_labels');
        $payments = PaymentRecord::whereBetween('date_paid', [$period->fromDate(), $period->toDate()])
            ->selectRaw('method, count(*) as payments, sum(amount) as total')
            ->groupBy('method')->get()->keyBy(fn ($r) => (string) $r->method);
        $refunds = MembershipRefund::whereBetween('refunded_on', [$period->fromDate(), $period->toDate()])
            ->selectRaw('method, sum(amount) as total')
            ->groupBy('method')->pluck('total', 'method')->mapWithKeys(fn ($v, $k) => [(string) $k => $v]);

        return collect($payments->keys())->merge($refunds->keys())->unique()
            ->map(function ($method) use ($payments, $refunds, $labels) {
                $gross = Money::sumToCents($payments[$method]->total ?? null);
                $refund = Money::sumToCents($refunds[$method] ?? null);

                return [
                    'name' => $method === '' ? 'Not recorded' : ($labels[$method] ?? $method),
                    'payments' => (int) ($payments[$method]->payments ?? 0),
                    'grossCents' => $gross, 'refundCents' => $refund, 'netCents' => $gross - $refund,
                ];
            })
            ->sortByDesc('netCents')->values()->all();
    }
}
