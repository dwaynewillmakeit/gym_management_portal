<?php

namespace App\Support\Finance;

use App\Enums\FinanceType;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Income and expense totals for a date range (inclusive, Y-m-d), in cents.
 *
 * Income = membership payments (payment_records by date_paid, including
 * legacy payments) − membership refunds (by refunded_on, C67) + other income
 * entries. Expenses = expense entries. Soft-deleted rows are excluded by the
 * models' SoftDeletes scope.
 */
class FinanceSummary
{
    public static function forPeriod(string $from, string $to): array
    {
        $membershipGrossCents = Money::sumToCents(
            PaymentRecord::whereBetween('date_paid', [$from, $to])->sum('amount')
        );
        $refundCents = Money::sumToCents(
            MembershipRefund::whereBetween('refunded_on', [$from, $to])->sum('amount')
        );
        $membershipCents = $membershipGrossCents - $refundCents;

        $income = self::byCategory(FinanceType::Income, $from, $to);
        $expenses = self::byCategory(FinanceType::Expense, $from, $to);

        $otherIncomeCents = array_sum(array_column($income, 'cents'));
        $incomeCents = $membershipCents + $otherIncomeCents;
        $expenseCents = array_sum(array_column($expenses, 'cents'));

        return [
            'membershipGrossCents' => $membershipGrossCents,
            'refundCents' => $refundCents,
            'membershipCents' => $membershipCents,
            'income' => $income,
            'otherIncomeCents' => $otherIncomeCents,
            'incomeCents' => $incomeCents,
            'expenses' => $expenses,
            'expenseCents' => $expenseCents,
            'netCents' => $incomeCents - $expenseCents,
        ];
    }

    /**
     * Totals per calendar month for the $months months ending with the month of $end.
     *
     * @return list<array{month: CarbonImmutable, incomeCents: int, expenseCents: int, netCents: int}>
     */
    public static function monthly(CarbonImmutable $end, int $months = 6): array
    {
        $rows = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = $end->startOfMonth()->subMonthsNoOverflow($i);
            $totals = self::forPeriod($month->format('Y-m-d'), $month->endOfMonth()->format('Y-m-d'));
            $rows[] = [
                'month' => $month,
                'incomeCents' => $totals['incomeCents'],
                'expenseCents' => $totals['expenseCents'],
                'netCents' => $totals['netCents'],
            ];
        }

        return $rows;
    }

    /** @return list<array{id: int, name: string, cents: int}> largest first */
    private static function byCategory(FinanceType $type, string $from, string $to): array
    {
        $sums = FinanceTransaction::ofType($type)
            ->whereBetween('occurred_on', [$from, $to])
            ->selectRaw('finance_category_id, SUM(amount) as total')
            ->groupBy('finance_category_id')
            ->pluck('total', 'finance_category_id');

        if ($sums->isEmpty()) {
            return [];
        }

        $names = FinanceCategory::whereIn('id', $sums->keys())->pluck('name', 'id');

        return $sums->map(fn ($total, $id) => [
            'id' => (int) $id,
            'name' => $names[$id] ?? 'Unknown',
            'cents' => Money::sumToCents($total),
        ])->sortByDesc('cents')->values()->all();
    }
}
