<?php
/**
 * Records a (simulated) payment and confirms the order, atomically.
 *
 * The order is confirmed with "UPDATE ... WHERE status = 'pending'" and we check that
 * exactly one row changed before inserting the payment, all in one transaction.
 * A double-clicked Pay button therefore creates one payment: the second request
 * finds the order already confirmed, changes nothing, and is rejected.
 */
class PaymentService
{
    private PDO $db;
    private Order $orders;
    private Payment $payments;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
        $this->orders = new Order($this->db);
        $this->payments = new Payment($this->db);
    }

    /** @return array<string,string> field => error message */
    public static function validate(string $method, string $transactionId): array
    {
        $errors = [];
        if (!in_array($method, Payment::METHODS, true)) {
            $errors['payment_method'] = 'Choose a payment method.';
        } elseif ($method !== 'cash_on_delivery') {
            if ($transactionId === '') {
                $errors['transaction_id'] = 'Enter the transaction ID from your payment.';
            } elseif (!preg_match('/^[A-Za-z0-9\-_]{4,120}$/', $transactionId)) {
                $errors['transaction_id'] = 'Use 4-120 letters, numbers, dashes or underscores.';
            }
        }
        return $errors;
    }

    /**
     * @throws DomainException if the order is no longer waiting for payment
     */
    public function pay(array $order, int $userId, string $method, string $transactionId): int
    {
        $orderId = (int) $order['id'];
        if ($method === 'cash_on_delivery') {
            $transactionId = 'COD-' . strtoupper(bin2hex(random_bytes(4)));
        }

        $this->db->beginTransaction();
        try {
            if (!$this->orders->confirmPending($orderId, $userId, $method)) {
                throw new DomainException('This order has already been paid or cancelled.');
            }
            $paymentId = $this->payments->create($orderId, (float) $order['total_cost'], $method, $transactionId);
            $this->orders->addHistory($orderId, OrderStatusPolicy::PENDING, OrderStatusPolicy::CONFIRMED, $userId, 'Paid by ' . Payment::label($method));
            $this->db->commit();
            return $paymentId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
