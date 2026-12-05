<?php

namespace App\Support;

/**
 * Durations are stored as whole seconds (R34). Staff may type seconds ("90"),
 * "m:ss" ("1:30") or "h:mm:ss" ("1:02:03").
 */
class Duration
{
    /** Seconds, or null when the text is blank or not a valid duration. */
    public static function parse(?string $text): ?int
    {
        $text = trim((string) $text);
        if ($text === '') {
            return null;
        }

        if (preg_match('/^\d{1,6}$/', $text)) {
            return (int) $text;
        }
        if (preg_match('/^(\d{1,4}):([0-5]\d)$/', $text, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^(\d{1,3}):([0-5]\d):([0-5]\d)$/', $text, $m)) {
            return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
        }

        return null;
    }

    /** "45s", "1:30", "1:02:03". */
    public static function format(?int $seconds): string
    {
        if ($seconds === null) {
            return '';
        }
        if ($seconds < 60) {
            return $seconds . 's';
        }

        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h > 0
            ? sprintf('%d:%02d:%02d', $h, $m, $s)
            : sprintf('%d:%02d', $m, $s);
    }

    /** Largest minutes value for the minutes box (6 hours). */
    public const MINUTES_MAX = 360;

    /**
     * Set durations are entered in two number boxes, minutes and seconds (C107):
     * 90 seconds becomes ['min' => '1', 'sec' => '30']; null gives two blanks.
     */
    public static function toInputs(?int $seconds): array
    {
        if ($seconds === null) {
            return ['min' => '', 'sec' => ''];
        }

        return ['min' => (string) intdiv($seconds, 60), 'sec' => (string) ($seconds % 60)];
    }

    /** Seconds from the minutes and seconds boxes; null when both are blank. */
    public static function fromInputs($minutes, $seconds): ?int
    {
        $minutes = trim((string) $minutes);
        $seconds = trim((string) $seconds);
        if ($minutes === '' && $seconds === '') {
            return null;
        }

        return (int) $minutes * 60 + (int) $seconds;
    }

    /** Value for an input box: "90" stays readable as "1:30". */
    public static function forInput(?int $seconds): string
    {
        if ($seconds === null) {
            return '';
        }

        return $seconds < 60 ? (string) $seconds : self::format($seconds);
    }
}
