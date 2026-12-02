<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_format_treats_every_driver_type_as_a_decimal_amount(): void
    {
        // Database drivers return decimal(10,2) as a string (MySQL), int or float (SQLite).
        $this->assertSame('$7,500.00', Money::format('7500.00'));
        $this->assertSame('$7,500.00', Money::format(7500));
        $this->assertSame('$7,500.00', Money::format(7500.0));
        $this->assertSame('$7,500.50', Money::format(7500.5));
        $this->assertSame('$0.10', Money::format(0.1 + 0.2 - 0.2));
        $this->assertSame('$0.00', Money::format(null));
    }

    public function test_format_cents(): void
    {
        $this->assertSame('$5,000.00', Money::formatCents(500000));
        $this->assertSame('$0.05', Money::formatCents(5));
    }

    public function test_to_and_from_cents(): void
    {
        $this->assertSame(500050, Money::toCents('5000.5'));
        $this->assertSame('5000.50', Money::fromCents(500050));
        $this->assertFalse(Money::isValid('-1'));
        $this->assertFalse(Money::isValid('1.234'));
    }

    public function test_sum_to_cents_accepts_driver_values(): void
    {
        $this->assertSame(0, Money::sumToCents(null));
        $this->assertSame(1050050, Money::sumToCents('10500.50'));
        $this->assertSame(1050000, Money::sumToCents(10500));
        $this->assertSame(1050050, Money::sumToCents(10500.5));
        $this->assertSame(30, Money::sumToCents(0.1 + 0.2));
        $this->assertSame(123456789, Money::sumToCents('1234567.89'));
    }
}
