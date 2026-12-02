<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * The gym's current calendar date, taken from its own timezone (config
 * gym.timezone) rather than the server's UTC clock. All membership validity
 * checks use this.
 *
 * Returned dates are midnight in the app timezone, the same form Eloquent's
 * date casts produce, so they compare safely with stored date columns.
 */
class BusinessDate
{
    public static function today(): CarbonImmutable
    {
        return self::parse(CarbonImmutable::now(config('gym.timezone'))->format('Y-m-d'));
    }

    /** Parse a Y-m-d string as a plain calendar date. */
    public static function parse(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date);
    }

    public static function isValid(?string $date): bool
    {
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y);
    }
}
