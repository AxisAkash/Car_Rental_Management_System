<?php
/**
 * The order life cycle in one place.
 *
 *   pending   -> confirmed (only once a payment exists) | cancelled
 *   confirmed -> completed | cancelled
 *   completed and cancelled are final.
 *
 * Controllers ask this class before changing a status, and the admin dropdown
 * only offers what nextStatuses() returns, so the UI and the rules cannot drift apart.
 */
final class OrderStatusPolicy
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::PENDING, self::CONFIRMED, self::COMPLETED, self::CANCELLED];

    private const TRANSITIONS = [
        self::PENDING => [self::CONFIRMED, self::CANCELLED],
        self::CONFIRMED => [self::COMPLETED, self::CANCELLED],
        self::COMPLETED => [],
        self::CANCELLED => [],
    ];

    private const LABELS = [
        self::PENDING => 'Pending payment',
        self::CONFIRMED => 'Confirmed',
        self::COMPLETED => 'Completed',
        self::CANCELLED => 'Cancelled',
    ];

    public static function canTransition(string $from, string $to, bool $hasPayment): bool
    {
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            return false;
        }
        if ($from === self::PENDING && $to === self::CONFIRMED && !$hasPayment) {
            return false; // an order is confirmed by paying for it
        }
        return true;
    }

    /** @return string[] the statuses an order can move to from $from */
    public static function nextStatuses(string $from, bool $hasPayment): array
    {
        return array_values(array_filter(
            self::TRANSITIONS[$from] ?? [],
            fn (string $to) => self::canTransition($from, $to, $hasPayment)
        ));
    }

    public static function isFinal(string $status): bool
    {
        return (self::TRANSITIONS[$status] ?? []) === [];
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? ucfirst($status);
    }
}
