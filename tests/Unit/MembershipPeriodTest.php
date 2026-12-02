<?php

namespace Tests\Unit;

use App\Support\Memberships\MembershipPeriod;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MembershipPeriodTest extends TestCase
{
    #[DataProvider('periods')]
    public function test_end_dates(string $unit, int $value, string $start, string $expectedEnd): void
    {
        $end = MembershipPeriod::endDate($unit, $value, CarbonImmutable::parse($start));

        $this->assertSame($expectedEnd, $end->format('Y-m-d'));
    }

    public static function periods(): array
    {
        return [
            'daily is the same day' => ['day', 1, '2026-12-02', '2026-12-02'],
            '3 days' => ['day', 3, '2026-12-30', '2027-01-01'],
            'weekly is 7 inclusive days' => ['week', 1, '2026-12-02', '2026-12-08'],
            'two weeks' => ['week', 2, '2026-12-02', '2026-12-15'],
            'monthly ordinary' => ['month', 1, '2026-12-02', '2027-01-01'],
            'monthly from the 1st' => ['month', 1, '2027-02-01', '2027-02-28'],
            'monthly from Jan 31 (non-leap)' => ['month', 1, '2027-01-31', '2027-02-28'],
            'monthly from Jan 30 (non-leap)' => ['month', 1, '2027-01-30', '2027-02-28'],
            'monthly from Jan 29 (non-leap)' => ['month', 1, '2027-01-29', '2027-02-28'],
            'monthly from Jan 28 (non-leap)' => ['month', 1, '2027-01-28', '2027-02-27'],
            'monthly from Jan 31 (leap)' => ['month', 1, '2028-01-31', '2028-02-29'],
            'monthly from Jan 30 (leap)' => ['month', 1, '2028-01-30', '2028-02-29'],
            'monthly from Jan 29 (leap)' => ['month', 1, '2028-01-29', '2028-02-28'],
            'monthly from Feb 29 (leap)' => ['month', 1, '2028-02-29', '2028-03-28'],
            'monthly from Feb 28 (non-leap)' => ['month', 1, '2027-02-28', '2027-03-27'],
            'renewal after month-end' => ['month', 1, '2027-03-01', '2027-03-31'],
            'monthly from Mar 31 into 30-day month' => ['month', 1, '2027-03-31', '2027-04-30'],
            'monthly from Oct 31 across year' => ['month', 3, '2026-10-31', '2027-01-30'],
            'monthly Aug 31 x6 into Feb' => ['month', 6, '2026-08-31', '2027-02-28'],
            'monthly from Dec 31' => ['month', 1, '2026-12-31', '2027-01-30'],
        ];
    }

    public function test_warn_from(): void
    {
        $end = CarbonImmutable::parse('2026-12-08');

        $this->assertSame('2026-12-06', MembershipPeriod::warnFrom($end, 2)->format('Y-m-d'));
        $this->assertSame('2026-12-08', MembershipPeriod::warnFrom($end, 0)->format('Y-m-d'));
    }

    public function test_rejects_bad_input(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MembershipPeriod::endDate('year', 1, CarbonImmutable::parse('2026-12-02'));
    }

    public function test_rejects_zero_duration(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MembershipPeriod::endDate('day', 0, CarbonImmutable::parse('2026-12-02'));
    }
}
