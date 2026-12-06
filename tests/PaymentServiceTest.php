<?php

final class PaymentServiceTest extends DatabaseTestCase
{
    private function pendingOrder(): array
    {
        $carId = $this->addCar(5000);
        $orderId = $this->addOrder($carId, self::day(3), self::day(5), 'pending', 7);
        return (new Order())->find($orderId);
    }

    public function testPayingConfirmsTheOrderAndRecordsOnePayment(): void
    {
        $order = $this->pendingOrder();
        (new PaymentService())->pay($order, 7, 'bkash', 'TRX12345');

        $this->assertSame('confirmed', (new Order())->find((int) $order['id'])['status']);
        $this->assertSame(1, $this->rows('payments'));
        $this->assertSame(1, $this->rows('order_status_history', "to_status = 'confirmed'"));
    }

    public function testASecondPaymentForTheSameOrderIsRejected(): void
    {
        $order = $this->pendingOrder();
        $service = new PaymentService();
        $service->pay($order, 7, 'bkash', 'TRX12345');

        try {
            $service->pay($order, 7, 'bkash', 'TRX99999'); // double click
            $this->fail('Expected the second payment to be rejected');
        } catch (DomainException) {
            $this->assertSame(1, $this->rows('payments'));
        }
    }

    public function testSomeoneElsesOrderCannotBePaid(): void
    {
        $order = $this->pendingOrder();
        $this->expectException(DomainException::class);
        (new PaymentService())->pay($order, 99, 'nagad', 'TRX12345');
    }

    public function testCashOnDeliveryGetsAGeneratedReference(): void
    {
        $order = $this->pendingOrder();
        (new PaymentService())->pay($order, 7, 'cash_on_delivery', '');
        $reference = $this->pdo->query('SELECT transaction_id FROM payments')->fetchColumn();
        $this->assertMatchesRegularExpression('/^COD-[0-9A-F]{8}$/', $reference);
    }

    public function testValidation(): void
    {
        $this->assertArrayHasKey('payment_method', PaymentService::validate('paypal', 'TRX1234'));
        $this->assertArrayHasKey('transaction_id', PaymentService::validate('bkash', ''));
        $this->assertArrayHasKey('transaction_id', PaymentService::validate('bkash', 'bad id!'));
        $this->assertSame([], PaymentService::validate('cash_on_delivery', ''));
        $this->assertSame([], PaymentService::validate('nagad', 'TRX-2026_01'));
    }
}
