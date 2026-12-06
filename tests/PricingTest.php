<?php

use PHPUnit\Framework\TestCase;

final class PricingTest extends TestCase
{
    public function testDaysBetweenCountsNightsNotTheReturnDay(): void
    {
        $this->assertSame(3, BookingService::daysBetween('2026-01-01', '2026-01-04'));
        $this->assertSame(1, BookingService::daysBetween('2026-01-01', '2026-01-02'));
    }

    public function testDaysBetweenAcrossMonthsAndLeapYears(): void
    {
        $this->assertSame(2, BookingService::daysBetween('2028-02-28', '2028-03-01'));
        $this->assertSame(1, BookingService::daysBetween('2026-02-28', '2026-03-01'));
        $this->assertSame(2, BookingService::daysBetween('2026-12-31', '2027-01-02'));
    }

    public function testDaysBetweenRejectsBadRanges(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BookingService::daysBetween('2026-01-04', '2026-01-04');
    }

    public function testDaysBetweenRejectsMalformedDates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BookingService::daysBetween('abc', '2026-01-04');
    }

    public function testTotalIsDaysTimesPriceRoundedToPoisha(): void
    {
        $this->assertSame(13500.0, BookingService::total(3, '4500.00'));
        $this->assertSame(2469.13, BookingService::total(2, '1234.565'));
    }

    public function testQuote(): void
    {
        $quote = BookingService::quote(['price_per_day' => '7500.00'], '2026-03-10', '2026-03-13');
        $this->assertSame(['days' => 3, 'total' => 22500.0], $quote);
    }
}
