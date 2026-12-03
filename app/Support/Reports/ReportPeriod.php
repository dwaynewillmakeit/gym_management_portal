<?php

namespace App\Support\Reports;

use App\Support\BusinessDate;
use Carbon\CarbonImmutable;

/**
 * Report periods (R50): presets on the gym's business date or a custom
 * inclusive range of at most MAX_DAYS. An invalid custom range falls back to
 * this month with an error message.
 */
final class ReportPeriod
{
    public const DEFAULT = 'this_month';

    public const MAX_DAYS = 1830; // about 5 years

    public const PRESETS = [
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_quarter' => 'This quarter',
        'this_year' => 'This year',
        'last_year' => 'Last year',
        'last_12_months' => 'Last 12 months',
        'custom' => 'Custom range',
    ];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $label,
        public readonly ?string $error = null,
    ) {
    }

    public static function resolve(string $period, string $from = '', string $to = ''): self
    {
        if ($period === 'custom') {
            $error = match (true) {
                ! BusinessDate::isValid($from) || ! BusinessDate::isValid($to) => 'Enter a valid start and end date. Showing this month instead.',
                $from > $to => 'The start date is after the end date. Showing this month instead.',
                BusinessDate::parse($from)->diffInDays(BusinessDate::parse($to)) > self::MAX_DAYS => 'Choose a range of at most 5 years. Showing this month instead.',
                default => null,
            };
            if ($error === null) {
                $start = BusinessDate::parse($from);
                $end = BusinessDate::parse($to);

                return new self($start, $end, $start->format('M d, Y') . ' – ' . $end->format('M d, Y'));
            }
            $preset = self::preset(self::DEFAULT);

            return new self($preset[0], $preset[1], self::PRESETS[self::DEFAULT], $error);
        }

        $period = array_key_exists($period, self::PRESETS) ? $period : self::DEFAULT;
        [$start, $end] = self::preset($period);

        return new self($start, $end, self::PRESETS[$period]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public static function preset(string $period): array
    {
        $today = BusinessDate::today();

        return match ($period) {
            'last_month' => [$today->startOfMonth()->subMonthNoOverflow(), $today->startOfMonth()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            'this_quarter' => [$today->firstOfQuarter(), $today->lastOfQuarter()],
            'this_year' => [$today->startOfYear(), $today->endOfYear()->startOfDay()],
            'last_year' => [$today->subYearNoOverflow()->startOfYear(), $today->subYearNoOverflow()->endOfYear()->startOfDay()],
            'last_12_months' => [$today->startOfMonth()->subMonthsNoOverflow(11), $today->endOfMonth()->startOfDay()],
            default => [$today->startOfMonth(), $today->endOfMonth()->startOfDay()],
        };
    }

    public function fromDate(): string
    {
        return $this->from->format('Y-m-d');
    }

    public function toDate(): string
    {
        return $this->to->format('Y-m-d');
    }

    /** The last day that has happened: the period end, or today if the period runs on. */
    public function lastElapsedDay(): CarbonImmutable
    {
        $today = BusinessDate::today();

        return $this->to->gt($today) ? ($this->from->gt($today) ? $this->from : $today) : $this->to;
    }

    /** [start, end) of the period as UTC timestamps, for created_at / cancelled_at columns. */
    public function utcBounds(): array
    {
        $tz = config('gym.timezone');

        return [
            CarbonImmutable::parse($this->fromDate(), $tz)->utc(),
            CarbonImmutable::parse($this->to->addDay()->format('Y-m-d'), $tz)->utc(),
        ];
    }

    /**
     * Calendar months overlapping the period, each clipped to it.
     *
     * @return list<array{month: CarbonImmutable, from: CarbonImmutable, to: CarbonImmutable}>
     */
    public function months(): array
    {
        $out = [];
        for ($month = $this->from->startOfMonth(); $month->lte($this->to); $month = $month->addMonthNoOverflow()) {
            $out[] = [
                'month' => $month,
                'from' => $month->lt($this->from) ? $this->from : $month,
                'to' => $month->endOfMonth()->startOfDay()->gt($this->to) ? $this->to : $month->endOfMonth()->startOfDay(),
            ];
        }

        return $out;
    }

    public function sub(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self($from, $to, $from->format('M Y'));
    }
}
