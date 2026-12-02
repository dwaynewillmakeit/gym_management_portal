<?php

namespace App\Support\Memberships;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The single place that turns a plan duration into an inclusive date range.
 * Staff may adjust the suggested end date when selling (decision C20);
 * the stored end date is then the source of truth for status.
 *
 * - day:   N calendar days, start day included. 1 day: Dec 2 -> Dec 2.
 * - week:  7 x N calendar days.             1 week: Dec 2 -> Dec 8.
 * - month: ends the day before the same date N months later. If that date
 *          does not exist (e.g. Feb 31), it ends on the last day of that
 *          month instead. Dec 2 -> Jan 1, Jan 31 -> Feb 28 (Feb 29 in leap
 *          years), Jan 30 -> Feb 28, Jan 28 -> Feb 27. Never relies on
 *          PHP date overflow.
 */
class MembershipPeriod
{
    public static function endDate(string $unit, int $value, CarbonImmutable $start): CarbonImmutable
    {
        if ($value < 1) {
            throw new InvalidArgumentException('Duration must be at least 1.');
        }

        $start = $start->startOfDay();

        return match ($unit) {
            'day' => $start->addDays($value - 1),
            'week' => $start->addDays(7 * $value - 1),
            'month' => self::monthEnd($start, $value),
            default => throw new InvalidArgumentException("Unsupported duration unit [{$unit}]."),
        };
    }

    private static function monthEnd(CarbonImmutable $start, int $months): CarbonImmutable
    {
        $targetMonth = $start->startOfMonth()->addMonthsNoOverflow($months);

        if ($start->day > $targetMonth->daysInMonth) {
            // The same day doesn't exist in the target month: run to its last day.
            return $targetMonth->endOfMonth()->startOfDay();
        }

        return $targetMonth->setDay($start->day)->subDay();
    }

    /** First day a membership counts as "expiring soon". */
    public static function warnFrom(CarbonImmutable $end, int $warningDays): CarbonImmutable
    {
        return $end->subDays(max(0, $warningDays));
    }
}
