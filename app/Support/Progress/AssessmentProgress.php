<?php

namespace App\Support\Progress;

use App\Models\BodyAssessment;
use App\Models\Client;
use App\Support\Assessments\Metrics;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Body assessment progress (R48): first vs latest value per measurement in a
 * period, and one measurement's values over time. Decimal maths in hundredths.
 */
final class AssessmentProgress
{
    /** @return Collection<int, BodyAssessment> oldest first */
    public static function inPeriod(Client $client, ?CarbonImmutable $start): Collection
    {
        return $client->bodyAssessments()
            ->when($start, fn ($q) => $q->where('assessed_on', '>=', $start->format('Y-m-d')))
            ->orderBy('assessed_on')->orderBy('id')
            ->get();
    }

    /**
     * Measurements with at least one value, in Metrics order.
     *
     * @param  list<string>|null  $keys  limit to these measurements
     * @return array<string, array{first: string, first_on: CarbonImmutable, latest: string, latest_on: CarbonImmutable, change: ?string}>
     */
    public static function summary(Collection $assessments, ?array $keys = null): array
    {
        $out = [];
        foreach ($keys ?? Metrics::keys() as $key) {
            $withValue = $assessments->filter(fn ($a) => $a->{$key} !== null)->values();
            if ($withValue->isEmpty()) {
                continue;
            }
            $first = $withValue->first();
            $latest = $withValue->last();
            $out[$key] = [
                'first' => (string) $first->{$key},
                'first_on' => $first->assessed_on,
                'latest' => (string) $latest->{$key},
                'latest_on' => $latest->assessed_on,
                'change' => $withValue->count() > 1
                    ? self::fromHundredths(self::hundredths($latest->{$key}) - self::hundredths($first->{$key}))
                    : null,
            ];
        }

        return $out;
    }

    /** @return list<array{date: string, value: float}> one point per assessment with a value */
    public static function series(Collection $assessments, string $key): array
    {
        return $assessments->filter(fn ($a) => $a->{$key} !== null)
            ->map(fn ($a) => ['date' => $a->assessed_on->format('Y-m-d'), 'value' => self::hundredths($a->{$key}) / 100])
            ->values()->all();
    }

    /** "152.50" -> 15250. Values have at most 2 decimals (decimal(…,2) columns). */
    public static function hundredths($value): int
    {
        return (int) round(((float) $value) * 100);
    }

    /** 1050 -> "10.50", -25 -> "-0.25". */
    public static function fromHundredths(int $value): string
    {
        $sign = $value < 0 ? '-' : '';
        $abs = abs($value);

        return $sign . intdiv($abs, 100) . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "152.50" -> "152.5", "-0.25" -> "−0.25" with a + sign for gains when $signed. */
    public static function display(?string $value, bool $signed = false): string
    {
        if ($value === null) {
            return '–';
        }
        $text = rtrim(rtrim($value, '0'), '.');
        $text = $text === '-0' ? '0' : $text;
        if ($signed && $text !== '0' && ! str_starts_with($text, '-')) {
            $text = '+' . $text;
        }

        return str_replace('-', '−', $text);
    }
}
