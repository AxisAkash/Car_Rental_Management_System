<?php
/**
 * Collects validation errors field by field.
 *
 *   $v = (new Validator())->required('name', $name, 'Name')->max('name', $name, 120, 'Name');
 *   if (!$v->passes()) { ... $v->errors ... }
 *
 * Only the first error per field is kept, so the message the user sees is the
 * most basic problem (e.g. "required" before "too long").
 */
class Validator
{
    /** Longest rental a member can book in one order. */
    public const MAX_RENTAL_DAYS = 60;
    /** How far ahead a booking may start. */
    public const MAX_DAYS_AHEAD = 365;
    /** Upper limit for a car's daily price, in taka. */
    public const MAX_PRICE_PER_DAY = 1000000;

    public const PASSWORD_HINT = 'At least 8 characters, with letters and numbers.';
    public const PHONE_HINT = 'Digits, spaces, + and - only, e.g. +880 1712-345678.';

    public array $errors = [];

    private function fail(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function required(string $field, mixed $value, string $label): self
    {
        if (trim((string) $value) === '') {
            $this->fail($field, "$label is required.");
        }
        return $this;
    }

    public function email(string $field, mixed $value): self
    {
        if ($value !== '' && $value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->fail($field, 'Please enter a valid email address.');
        }
        return $this;
    }

    public function min(string $field, mixed $value, int $length, string $label): self
    {
        if (mb_strlen((string) $value) < $length) {
            $this->fail($field, "$label must be at least {$length} characters.");
        }
        return $this;
    }

    /** Text length limit; keep these in line with the database column sizes. */
    public function max(string $field, mixed $value, int $length, string $label): self
    {
        if (mb_strlen((string) $value) > $length) {
            $this->fail($field, "$label must be {$length} characters or fewer.");
        }
        return $this;
    }

    public function positiveNumber(string $field, mixed $value, string $label, float $max = PHP_FLOAT_MAX): self
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            $this->fail($field, "$label must be greater than 0.");
        } elseif ((float) $value > $max) {
            $this->fail($field, "$label must be " . number_format($max) . ' or less.');
        }
        return $this;
    }

    public function in(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->fail($field, "$label is invalid.");
        }
        return $this;
    }

    /** Shared password rule for sign-up, password change and the admin CLI. */
    public function password(string $field, string $value): self
    {
        if ($value === '') {
            return $this->fail($field, 'Password is required.');
        }
        if (strlen($value) < 8 || !preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value)) {
            return $this->fail($field, 'Password must be at least 8 characters and include letters and numbers.');
        }
        if (strlen($value) > 72) { // bcrypt ignores anything after 72 bytes
            return $this->fail($field, 'Password must be 72 characters or fewer.');
        }
        return $this;
    }

    public function matches(string $field, string $value, string $other, string $message): self
    {
        if ($value !== $other) {
            $this->fail($field, $message);
        }
        return $this;
    }

    /** Shared phone rule: 7-20 characters of digits, spaces, + and -, with at least 7 digits. */
    public function phone(string $field, string $value): self
    {
        if ($value === '') {
            return $this;
        }
        $digits = preg_replace('/\D/', '', $value);
        if (!preg_match('/^\+?[0-9\s\-]{7,20}$/', $value) || strlen($digits) < 7) {
            $this->fail($field, 'Enter a valid phone number. ' . self::PHONE_HINT);
        }
        return $this;
    }

    /** Name, email, phone and address: the same rules for sign-up and profile edits. */
    public function userDetails(array $data): self
    {
        return $this
            ->required('name', $data['name'] ?? '', 'Full name')->max('name', $data['name'] ?? '', 120, 'Full name')
            ->required('email', $data['email'] ?? '', 'Email')->email('email', $data['email'] ?? '')->max('email', $data['email'] ?? '', 160, 'Email')
            ->required('phone', $data['phone'] ?? '', 'Phone')->phone('phone', $data['phone'] ?? '')
            ->required('address', $data['address'] ?? '', 'Address')->max('address', $data['address'] ?? '', 255, 'Address');
    }

    /**
     * Parse a strict Y-m-d date. Anything else ("abc", "2026-02-30", "1/2/2026") returns null.
     */
    public static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        // createFromFormat quietly rolls 2026-02-30 over to March; reject that.
        return ($date && $date->format('Y-m-d') === $value) ? $date : null;
    }

    public function date(string $field, mixed $value, string $label): self
    {
        if (self::parseDate($value) === null) {
            $this->fail($field, "$label must be a valid date.");
        }
        return $this;
    }

    /**
     * Rules for a rental period: real dates, start today or later, end after start,
     * at most MAX_RENTAL_DAYS long and starting within MAX_DAYS_AHEAD.
     * The end date is the return day, so 1 June -> 3 June is 2 rental days.
     */
    public function bookingDates(mixed $start, mixed $end, ?DateTimeImmutable $today = null): self
    {
        $today ??= new DateTimeImmutable('today');
        $startDate = self::parseDate($start);
        $endDate = self::parseDate($end);

        if ($startDate === null) {
            $this->fail('start_date', 'Choose a valid pick-up date.');
        }
        if ($endDate === null) {
            $this->fail('end_date', 'Choose a valid return date.');
        }
        if ($startDate === null || $endDate === null) {
            return $this;
        }

        if ($startDate < $today) {
            $this->fail('start_date', 'Pick-up date cannot be in the past.');
        } elseif ($startDate > $today->modify('+' . self::MAX_DAYS_AHEAD . ' days')) {
            $this->fail('start_date', 'Bookings can start at most ' . self::MAX_DAYS_AHEAD . ' days from today.');
        }

        if ($endDate <= $startDate) {
            $this->fail('end_date', 'Return date must be after the pick-up date.');
        } elseif ($startDate->diff($endDate)->days > self::MAX_RENTAL_DAYS) {
            $this->fail('end_date', 'A single booking can be at most ' . self::MAX_RENTAL_DAYS . ' days.');
        }
        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }
}
