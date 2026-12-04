<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money is handled as integer cents to avoid floating-point errors.
 * Database columns stay decimal(10,2).
 */
class Money
{
    /** True for a non-negative amount with at most two decimals, e.g. "5000", "5000.5", "5000.50". */
    public static function isValid(mixed $amount): bool
    {
        return (is_string($amount) || is_int($amount))
            && preg_match('/^\d{1,8}(\.\d{1,2})?$/', (string) $amount) === 1;
    }

    public static function toCents(mixed $amount): int
    {
        if (! self::isValid($amount)) {
            throw new InvalidArgumentException('Invalid money amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', (string) $amount), 2, '0');

        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    /** "500000" cents -> "5000.00" (for decimal columns). */
    public static function fromCents(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Display a decimal amount (JMD, not cents), e.g. 5000, "5000.00" or 5000.5 -> "$5,000.00".
     * Database drivers return decimal columns as strings, ints or floats, so all are accepted.
     */
    public static function format(mixed $amount): string
    {
        return self::formatCents(self::toCents(self::normalise($amount)));
    }

    /** Display an amount held in cents, e.g. 500000 -> "$5,000.00". */
    public static function formatCents(int $cents): string
    {
        return '$' . number_format(intdiv($cents, 100)) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Like formatCents() but allows negatives: -150 -> "−$1.50" (refunds can push revenue below zero). */
    public static function formatSignedCents(int $cents): string
    {
        return ($cents < 0 ? '−' : '') . self::formatCents(abs($cents));
    }

    /**
     * Short form for small screens, whole dollars: 2570000 -> "$25.7k", 15000000 -> "$150k",
     * 123456789 -> "$1.2M", 95000 -> "$950"; negatives get "−".
     */
    public static function formatCompactCents(int $cents): string
    {
        $dollars = intdiv(abs($cents), 100);
        $sign = $cents < 0 ? '−' : '';

        if ($dollars < 1000) {
            return $sign . '$' . $dollars;
        }

        [$value, $suffix] = $dollars < 1000000 ? [$dollars / 1000, 'k'] : [$dollars / 1000000, 'M'];
        $text = rtrim(rtrim(number_format(floor($value * 10) / 10, 1, '.', ''), '0'), '.');

        return $sign . '$' . $text . $suffix;
    }

    /**
     * Cents from a database SUM() of decimal(10,2) values. Drivers return
     * strings, ints, floats or null; a float sum is exact to the cent at
     * these magnitudes, so rounding it is safe.
     */
    public static function sumToCents(mixed $sum): int
    {
        if ($sum === null || $sum === '') {
            return 0;
        }

        return self::isValid($sum) ? self::toCents($sum) : (int) round(((float) $sum) * 100);
    }

    private static function normalise(mixed $amount): string
    {
        if (is_int($amount) || is_float($amount)) {
            $amount = number_format((float) $amount, 2, '.', '');
        }
        $amount = (string) $amount;

        return self::isValid($amount) ? $amount : '0';
    }
}
