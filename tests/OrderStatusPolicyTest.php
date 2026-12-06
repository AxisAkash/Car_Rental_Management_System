<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderStatusPolicyTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            // from, to, has payment, allowed?
            'pay a pending order' => ['pending', 'confirmed', true, true],
            'confirm without payment' => ['pending', 'confirmed', false, false],
            'cancel a pending order' => ['pending', 'cancelled', false, true],
            'pending straight to completed' => ['pending', 'completed', true, false],
            'complete a confirmed order' => ['confirmed', 'completed', true, true],
            'cancel a confirmed order' => ['confirmed', 'cancelled', true, true],
            'back to pending' => ['confirmed', 'pending', true, false],
            'reopen a cancelled order' => ['cancelled', 'pending', false, false],
            'cancel a completed order' => ['completed', 'cancelled', true, false],
            'unknown status' => ['pending', 'shipped', true, false],
            'same status' => ['pending', 'pending', false, false],
        ];
    }

    #[DataProvider('transitions')]
    public function testCanTransition(string $from, string $to, bool $paid, bool $expected): void
    {
        $this->assertSame($expected, OrderStatusPolicy::canTransition($from, $to, $paid));
    }

    public function testNextStatusesDependOnPayment(): void
    {
        $this->assertSame(['cancelled'], OrderStatusPolicy::nextStatuses('pending', false));
        $this->assertSame(['confirmed', 'cancelled'], OrderStatusPolicy::nextStatuses('pending', true));
        $this->assertSame(['completed', 'cancelled'], OrderStatusPolicy::nextStatuses('confirmed', true));
        $this->assertSame([], OrderStatusPolicy::nextStatuses('completed', true));
    }

    public function testFinalStatuses(): void
    {
        $this->assertTrue(OrderStatusPolicy::isFinal('completed'));
        $this->assertTrue(OrderStatusPolicy::isFinal('cancelled'));
        $this->assertFalse(OrderStatusPolicy::isFinal('pending'));
    }
}
