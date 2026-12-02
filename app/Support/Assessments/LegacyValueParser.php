<?php

namespace App\Support\Assessments;

/**
 * Converts one legacy free-text measurement into a decimal string (decisions R20).
 *
 * Accepted: a plain number (up to 4 integer digits, any decimals, rounded to 2)
 * optionally followed by one of the metric's expected unit words, e.g.
 * "180", "180.5 lbs", "32in", "32 \"", "24%". Blank-like values become empty.
 * Everything else (other units such as kg/cm, comma decimals, ranges, words,
 * numbers outside the sanity range) is "unparsed": never guessed.
 */
final class LegacyValueParser
{
    public const OK = 'ok';
    public const BLANK = 'blank';
    public const UNPARSED = 'unparsed';

    private const BLANK_VALUES = ['', '-', '--', '—', 'n/a', 'na', 'none', 'nil', 'null', '0', '0.0', '0.00'];

    /** @return array{status:string, value:?string, reason:?string} */
    public static function parse(string $metric, mixed $raw): array
    {
        $text = trim((string) ($raw ?? ''));
        $lower = mb_strtolower($text);

        if (in_array($lower, self::BLANK_VALUES, true)) {
            return ['status' => self::BLANK, 'value' => null, 'reason' => null];
        }

        if (preg_match('/^\d+,\d/', $lower)) {
            return self::unparsed('comma in number (decimal or thousands?)');
        }

        if (! preg_match('/^(\d{1,4}(?:\.\d+)?)\s*(.*)$/u', $lower, $m)) {
            return self::unparsed('not a number');
        }

        $unit = trim($m[2]);
        $definition = Metrics::ALL[$metric];
        if ($unit !== '' && ! in_array($unit, $definition['legacy_units'], true)) {
            return self::unparsed("unexpected unit \"{$unit}\"");
        }

        $value = round((float) $m[1], 2);
        if ($value < $definition['min'] || $value > $definition['max']) {
            return self::unparsed("outside {$definition['min']}–{$definition['max']}");
        }

        return ['status' => self::OK, 'value' => number_format($value, 2, '.', ''), 'reason' => null];
    }

    private static function unparsed(string $reason): array
    {
        return ['status' => self::UNPARSED, 'value' => null, 'reason' => $reason];
    }
}
