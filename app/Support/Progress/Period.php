<?php

namespace App\Support\Progress;

use App\Support\BusinessDate;
use Carbon\CarbonImmutable;

/** Reporting periods for progress pages (R48): last N days up to today, or all time. */
final class Period
{
    public const DEFAULT = '90';

    public const OPTIONS = [
        '30' => 'Last 30 days',
        '90' => 'Last 90 days',
        '180' => 'Last 6 months',
        '365' => 'Last 12 months',
        'all' => 'All time',
    ];

    public static function normalise(?string $range): string
    {
        return array_key_exists((string) $range, self::OPTIONS) ? (string) $range : self::DEFAULT;
    }

    /** First day of the period, or null for all time. */
    public static function start(string $range): ?CarbonImmutable
    {
        $range = self::normalise($range);

        return $range === 'all' ? null : BusinessDate::today()->subDays((int) $range);
    }

    public static function label(string $range): string
    {
        return self::OPTIONS[self::normalise($range)];
    }
}
