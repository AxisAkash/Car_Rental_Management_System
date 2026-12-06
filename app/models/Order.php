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

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function statusCounts(): array
    {
        $result = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status') as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }

    // ----- Admin list ---------------------------------------------------------

    public const SORTS = [
        'newest' => 'o.order_date DESC, o.id DESC',
        'oldest' => 'o.order_date ASC, o.id ASC',
        'start' => 'o.start_date ASC, o.id ASC',
        'total_desc' => 'o.total_cost DESC, o.id DESC',
    ];

    /** Filters: q (order #, member, email or car), status, from, to (rental dates). */
    public function search(array $filters, string $sort, int $limit, int $offset): array
    {
        [$where, $params] = $this->filterSql($filters);
        $order = self::SORTS[$sort] ?? self::SORTS['newest'];
        $stmt = $this->db->prepare(self::DETAILS_SELECT . " WHERE {$where} ORDER BY {$order} LIMIT ? OFFSET ?");
        foreach ($params as $i => $value) {
            $stmt->bindValue($i + 1, $value);
        }
        $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countSearch(array $filters): int
    {
        [$where, $params] = $this->filterSql($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id JOIN cars c ON c.id = o.car_id WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function filterSql(array $f): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['q'])) {
            $q = ltrim($f['q'], '#');
            $like = self::likeContains($f['q']);
            $where[] = "(o.id = ? OR u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";
            array_push($params, ctype_digit($q) ? (int) $q : 0, $like, $like, $like);
        }
        if (!empty($f['status'])) {
            $where[] = 'o.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['from'])) {
            $where[] = 'o.start_date >= ?';
            $params[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $where[] = 'o.end_date <= ?';
            $params[] = $f['to'];
        }
        if (!empty($f['user_id'])) {
            $where[] = 'o.user_id = ?';
            $params[] = (int) $f['user_id'];
        }
        return [implode(' AND ', $where), $params];
    }

    /** Order ids (from the given list) that have at least one payment. */
    public function idsWithPayment(array $orderIds): array
    {
        if (!$orderIds) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $this->db->prepare("SELECT DISTINCT order_id FROM payments WHERE order_id IN ({$marks})");
        $stmt->execute(array_values($orderIds));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // ----- Dashboard ----------------------------------------------------------

    /** Confirmed rentals happening on $date. */
    public function countActiveOn(string $date): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE status = 'confirmed' AND start_date <= ? AND end_date > ?");
        $stmt->execute([$date, $date]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{count:int,amount:float} orders waiting for payment */
    public function pendingPayments(): array
    {
        $row = $this->db->query("SELECT COUNT(*) AS count, COALESCE(SUM(total_cost), 0) AS amount FROM orders WHERE status = 'pending'")->fetch();
        return ['count' => (int) $row['count'], 'amount' => (float) $row['amount']];
    }

    /** Payments received between two dates for orders that were not cancelled. */
    public function revenueBetween(string $from, string $to): float
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(p.amount), 0) FROM payments p JOIN orders o ON o.id = p.order_id
            WHERE o.status <> 'cancelled' AND p.payment_date >= ? AND p.payment_date < ?");
        $stmt->execute([$from, $to]);
        return (float) $stmt->fetchColumn();
    }

    /**
     * Orders placed and revenue received per month for the last $months months (oldest first).
     * @return array<int,array{month:string,label:string,orders:int,revenue:float}>
     */
    public function monthlySeries(int $months = 6): array
    {
        $first = new DateTimeImmutable('first day of this month');
        $start = $first->modify('-' . ($months - 1) . ' months')->format('Y-m-d');
        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = $first->modify("-{$i} months");
            $series[$month->format('Y-m')] = ['month' => $month->format('Y-m'), 'label' => $month->format('M'), 'orders' => 0, 'revenue' => 0.0];
        }

        $stmt = $this->db->prepare("SELECT DATE_FORMAT(order_date, '%Y-%m') AS ym, COUNT(*) AS total FROM orders
            WHERE status <> 'cancelled' AND order_date >= ? GROUP BY ym");
        $stmt->execute([$start]);
        foreach ($stmt as $row) {
            if (isset($series[$row['ym']])) {
                $series[$row['ym']]['orders'] = (int) $row['total'];
            }
        }

        $stmt = $this->db->prepare("SELECT DATE_FORMAT(p.payment_date, '%Y-%m') AS ym, SUM(p.amount) AS total FROM payments p
            JOIN orders o ON o.id = p.order_id WHERE o.status <> 'cancelled' AND p.payment_date >= ? GROUP BY ym");
        $stmt->execute([$start]);
        foreach ($stmt as $row) {
            if (isset($series[$row['ym']])) {
                $series[$row['ym']]['revenue'] = (float) $row['total'];
            }
        }
        return array_values($series);
    }

    public function recent(int $limit = 5): array
    {
        $stmt = $this->db->prepare(self::DETAILS_SELECT . ' ORDER BY o.order_date DESC, o.id DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
