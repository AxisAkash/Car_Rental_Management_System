<?php
class Car extends Model
{
    public const TYPES = ['Private car', 'Microbus', 'Pick-up', 'SUV', 'Luxury car'];
    public const STATUSES = ['available', 'unavailable'];

    /** Sort options: key in the URL => SQL ORDER BY (never built from user input directly). */
    public const SORTS = [
        'popular' => 'rent_count DESC, c.created_at DESC',
        'price_asc' => 'c.price_per_day ASC, c.id ASC',
        'price_desc' => 'c.price_per_day DESC, c.id ASC',
        'newest' => 'c.created_at DESC, c.id DESC',
        'name' => 'c.name ASC, c.id ASC',
    ];

    /** Number of bookings that went ahead, used for "popular" sorting. */
    private const RENT_COUNT = "(SELECT COUNT(*) FROM orders o WHERE o.car_id = c.id AND o.status IN ('confirmed', 'completed'))";

    public function featured(int $limit = 3): array
    {
        $stmt = $this->db->prepare('SELECT c.*, ' . self::RENT_COUNT . " AS rent_count FROM cars c
            WHERE c.availability_status = 'available' ORDER BY rent_count DESC, c.created_at DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Fleet search used by the public fleet page and the admin car list.
     * Filters: q, type, status, min, max, start + end (only cars free for those dates).
     */
    public function search(array $filters, string $sort, int $limit, int $offset): array
    {
        [$where, $params] = $this->filterSql($filters);
        $order = self::SORTS[$sort] ?? self::SORTS['popular'];
        $sql = 'SELECT c.*, ' . self::RENT_COUNT . " AS rent_count FROM cars c WHERE {$where} ORDER BY {$order} LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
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
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM cars c WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{0:string,1:array} WHERE clause and its parameters */
    private function filterSql(array $f): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['q'])) {
            $where[] = "(c.name LIKE ? ESCAPE '!' OR c.model LIKE ? ESCAPE '!' OR c.description LIKE ? ESCAPE '!')";
            $like = self::likeContains($f['q']);
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['type'])) {
            $where[] = 'c.type = ?';
            $params[] = $f['type'];
        }
        if (!empty($f['status'])) {
            $where[] = 'c.availability_status = ?';
            $params[] = $f['status'];
        }
        if (isset($f['min']) && $f['min'] !== '') {
            $where[] = 'c.price_per_day >= ?';
            $params[] = (float) $f['min'];
        }
        if (isset($f['max']) && $f['max'] !== '') {
            $where[] = 'c.price_per_day <= ?';
            $params[] = (float) $f['max'];
        }
        if (!empty($f['start']) && !empty($f['end'])) {
            $where[] = "c.availability_status = 'available' AND NOT EXISTS (
                SELECT 1 FROM orders o WHERE o.car_id = c.id AND o.status <> 'cancelled'
                AND o.start_date < ? AND o.end_date > ?)";
            array_push($params, $f['end'], $f['start']);
        }
        return [implode(' AND ', $where), $params];
    }

    /** ['SUV' => 2, ...] for every type, including types with no cars yet. */
    public function typeCounts(): array
    {
        $counts = array_fill_keys(self::TYPES, 0);
        foreach ($this->db->query('SELECT type, COUNT(*) AS total FROM cars GROUP BY type') as $row) {
            $counts[$row['type']] = (int) $row['total'];
        }
        return $counts;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM cars WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Read a car and lock its row until the current transaction ends (see BookingService). */
    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM cars WHERE id = ?' . $this->forUpdate());
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('INSERT INTO cars (name, model, type, price_per_day, availability_status, image_path, description) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$data['name'], $data['model'], $data['type'], $data['price_per_day'], $data['availability_status'], $data['image_path'] ?? null, $data['description']]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = 'name = ?, model = ?, type = ?, price_per_day = ?, availability_status = ?, description = ?';
        $params = [$data['name'], $data['model'], $data['type'], $data['price_per_day'], $data['availability_status'], $data['description']];
        if (!empty($data['image_path'])) {
            $fields .= ', image_path = ?';
            $params[] = $data['image_path'];
        }
        $params[] = $id;
        $stmt = $this->db->prepare("UPDATE cars SET {$fields} WHERE id = ?");
        return $stmt->execute($params);
    }

    public function hasOrders(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM orders WHERE car_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM cars WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM cars')->fetchColumn();
    }

    /** Cars marked available that are not out on (or reserved for) a rental today. */
    public function countAvailableOn(string $date): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM cars c WHERE c.availability_status = 'available'
            AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.car_id = c.id AND o.status IN ('pending', 'confirmed')
            AND o.start_date <= ? AND o.end_date > ?)");
        $stmt->execute([$date, $date]);
        return (int) $stmt->fetchColumn();
    }
}
