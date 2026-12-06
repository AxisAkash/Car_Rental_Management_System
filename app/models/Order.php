<?php
class Order extends Model
{
    public const STATUSES = OrderStatusPolicy::STATUSES;
    public const PAYMENT_METHODS = Payment::METHODS;

    private const DETAILS_SELECT = 'SELECT o.*, u.name AS member_name, u.email AS member_email, u.phone AS member_phone,
            u.address AS member_address, c.name AS car_name, c.model AS car_model, c.type AS car_type,
            c.image_path, c.price_per_day
        FROM orders o
        JOIN users u ON u.id = o.user_id
        JOIN cars c ON c.id = o.car_id';

    public function create(int $userId, int $carId, string $start, string $end, float $total): int
    {
        $stmt = $this->db->prepare("INSERT INTO orders (user_id, car_id, start_date, end_date, total_cost, status, order_date) VALUES (?, ?, ?, ?, ?, 'pending', ?)");
        $stmt->execute([$userId, $carId, $start, $end, $total, date('Y-m-d H:i:s')]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Does any non-cancelled order for this car overlap [start, end)?
     * The end date is the return day, so a booking may start on the day another ends.
     * With $lock (inside a transaction on MySQL) the matching rows stay locked until commit.
     */
    public function hasOverlap(int $carId, string $start, string $end, bool $lock = false): bool
    {
        $sql = "SELECT id FROM orders
                WHERE car_id = ? AND status <> 'cancelled' AND start_date < ? AND end_date > ?"
            . ($lock ? $this->forUpdate() : ' LIMIT 1');
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$carId, $end, $start]);
        return $stmt->fetchColumn() !== false;
    }

    /** Upcoming booked ranges for a car: [['start' => 'Y-m-d', 'end' => 'Y-m-d'], ...] (end = return day). */
    public function bookedRanges(int $carId, ?string $fromDate = null): array
    {
        $stmt = $this->db->prepare("SELECT start_date AS start, end_date AS end FROM orders
            WHERE car_id = ? AND status <> 'cancelled' AND end_date > ? ORDER BY start_date");
        $stmt->execute([$carId, $fromDate ?? date('Y-m-d')]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(self::DETAILS_SELECT . ' WHERE o.id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** The order, but only if it belongs to $userId. */
    public function findForUser(int $id, int $userId): ?array
    {
        $order = $this->findWithDetails($id);
        return ($order && (int) $order['user_id'] === $userId) ? $order : null;
    }

    /**
     * Move an order from one status to another. The "AND status = ?" guard makes this
     * safe against double clicks and two admins at once: only one request can win.
     */
    public function transition(int $id, string $from, string $to): bool
    {
        $stmt = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute([$to, $id, $from]);
        return $stmt->rowCount() === 1;
    }

    /** pending -> confirmed for the owner, recording the payment method. Returns false if nothing changed. */
    public function confirmPending(int $id, int $userId, string $paymentMethod): bool
    {
        $stmt = $this->db->prepare("UPDATE orders SET status = 'confirmed', payment_method = ? WHERE id = ? AND user_id = ? AND status = 'pending'");
        $stmt->execute([$paymentMethod, $id, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function addHistory(int $orderId, ?string $from, string $to, ?int $changedBy, ?string $note = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$orderId, $from, $to, $changedBy, $note, date('Y-m-d H:i:s')]);
    }

    public function history(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT h.*, u.name AS changed_by_name FROM order_status_history h
            LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = ? ORDER BY h.created_at, h.id');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function historyByUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT o.*, c.name AS car_name, c.model AS car_model, c.type AS car_type, c.image_path
            FROM orders o JOIN cars c ON c.id = o.car_id WHERE o.user_id = ? ORDER BY o.order_date DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function allWithDetails(?string $status = null, ?string $from = null, ?string $to = null): array
    {
        $sql = self::DETAILS_SELECT . ' WHERE 1=1';
        $params = [];
        if ($status) { $sql .= ' AND o.status = ?'; $params[] = $status; }
        if ($from) { $sql .= ' AND o.start_date >= ?'; $params[] = $from; }
        if ($to) { $sql .= ' AND o.end_date <= ?'; $params[] = $to; }
        $sql .= ' ORDER BY o.order_date DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function totalRevenue(): float
    {
        return (float) $this->db->query("SELECT COALESCE(SUM(total_cost), 0) FROM orders WHERE status IN ('confirmed', 'completed')")->fetchColumn();
    }

    public function statusCounts(): array
    {
        $result = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status') as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }
}
