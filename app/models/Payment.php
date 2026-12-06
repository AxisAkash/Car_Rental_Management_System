<?php
class Payment extends Model
{
    public const METHODS = ['credit_card', 'bkash', 'nagad', 'bank_transfer', 'cash_on_delivery'];

    private const LABELS = [
        'credit_card' => 'Credit / debit card',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'bank_transfer' => 'Bank transfer',
        'cash_on_delivery' => 'Cash on delivery',
    ];

    public static function label(?string $method): string
    {
        return self::LABELS[$method] ?? '—';
    }

    public function create(int $orderId, float $amount, string $method, ?string $transactionId): int
    {
        $stmt = $this->db->prepare('INSERT INTO payments (order_id, amount, payment_method, transaction_id, payment_date) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$orderId, $amount, $method, $transactionId, date('Y-m-d H:i:s')]);
        return (int) $this->db->lastInsertId();
    }

    public function existsForOrder(int $orderId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM payments WHERE order_id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        return (bool) $stmt->fetchColumn();
    }

    public function forOrder(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY payment_date');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
