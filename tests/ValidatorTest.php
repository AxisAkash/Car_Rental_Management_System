<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public static function invalidDates(): array
    {
        return [
            'letters' => ['abc'],
            'impossible day' => ['2026-02-30'],
            'no leading zeros' => ['2026-2-3'],
            'other format' => ['03/02/2026'],
            'with time' => ['2026-02-03 10:00'],
            'empty' => [''],
            'array input' => [['2026-01-01']],
        ];
    }

    #[DataProvider('invalidDates')]
    public function testParseDateRejectsMalformedValues(mixed $value): void
    {
        $this->assertNull(Validator::parseDate($value));
    }

    public function testParseDateAcceptsRealDates(): void
    {
        $this->assertSame('2028-02-29', Validator::parseDate('2028-02-29')?->format('Y-m-d'));
    }

    private function bookingErrors(string $start, string $end): array
    {
        $today = new DateTimeImmutable('2026-06-01');
        return (new Validator())->bookingDates($start, $end, $today)->errors;
    }

    public function testValidBookingPasses(): void
    {
        $this->assertSame([], $this->bookingErrors('2026-06-01', '2026-06-04'));
    }

    public function testMalformedBookingDatesAreRejectedNotCrashing(): void
    {
        $errors = $this->bookingErrors('abc', 'abd');
        $this->assertArrayHasKey('start_date', $errors);
        $this->assertArrayHasKey('end_date', $errors);
    }

    public function testStartInThePastIsRejected(): void
    {
        $this->assertArrayHasKey('start_date', $this->bookingErrors('2026-05-31', '2026-06-02'));
    }

    public function testEndMustBeAfterStart(): void
    {
        $this->assertArrayHasKey('end_date', $this->bookingErrors('2026-06-05', '2026-06-05'));
        $this->assertArrayHasKey('end_date', $this->bookingErrors('2026-06-05', '2026-06-04'));
    }

    public function testRentalLengthIsCapped(): void
    {
        $this->assertSame([], $this->bookingErrors('2026-06-01', '2026-07-31')); // exactly 60 days
        $this->assertArrayHasKey('end_date', $this->bookingErrors('2026-06-01', '2026-08-01')); // 61 days
    }

    public function testStartTooFarAheadIsRejected(): void
    {
        $this->assertArrayHasKey('start_date', $this->bookingErrors('2027-06-03', '2027-06-05'));
    }

    public function testPasswordRule(): void
    {
        $check = fn (string $p) => (new Validator())->password('password', $p)->passes();
        $this->assertTrue($check('abcd1234'));
        $this->assertFalse($check('abcdefgh'), 'needs a number');
        $this->assertFalse($check('12345678'), 'needs a letter');
        $this->assertFalse($check('abc123'), 'too short');
        $this->assertFalse($check(str_repeat('a1', 40)), 'longer than bcrypt can use');
    }

    public function testPhoneRule(): void
    {
        $check = fn (string $p) => (new Validator())->phone('phone', $p)->passes();
        $this->assertTrue($check('+880 1712-345678'));
        $this->assertTrue($check('01712345678'));
        $this->assertFalse($check('call me'));
        $this->assertFalse($check('12-34'));
    }

    public function testMaxCountsCharactersNotBytes(): void
    {
        $bangla = str_repeat('ঢাকা', 30); // 120 characters, but many more bytes
        $this->assertTrue((new Validator())->max('name', $bangla, 120, 'Name')->passes());
        $this->assertFalse((new Validator())->max('name', $bangla . 'x', 120, 'Name')->passes());
    }

    public function testOnlyTheFirstErrorPerFieldIsKept(): void
    {
        $v = (new Validator())->required('name', '', 'Name')->max('name', '', 5, 'Name');
        $this->assertSame('Name is required.', $v->errors['name']);
    }

    public function testUserDetailsChecksEveryField(): void
    {
        $v = (new Validator())->userDetails(['name' => '', 'email' => 'nope', 'phone' => 'x', 'address' => '']);
        $this->assertSame(['name', 'email', 'phone', 'address'], array_keys($v->errors));
    }

    public function testPriceIsCapped(): void
    {
        $v = (new Validator())->positiveNumber('price', '2000000', 'Price', Validator::MAX_PRICE_PER_DAY);
        $this->assertArrayHasKey('price', $v->errors);
    }
}
