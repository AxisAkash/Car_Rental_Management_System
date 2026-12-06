<?php
class Car extends Model
{
    public const TYPES = ['Private car', 'Microbus', 'Pick-up', 'SUV', 'Luxury car'];
    public const STATUSES = ['available', 'unavailable'];

    public function featured(int $limit = 6): array
    {
        $stmt = $this->db->prepare("SELECT c.*, COUNT(o.id) AS rent_count FROM cars c LEFT JOIN orders o ON o.car_id = c.id AND o.status = 'confirmed' WHERE c.availability_status = 'available' GROUP BY c.id ORDER BY rent_count DESC, c.created_at DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function all(?string $type = null, ?string $search = null): array
    {
        $sql = 'SELECT * FROM cars WHERE 1=1';
        $params = [];
        if ($type) {
            $sql .= ' AND type = ?';
            $params[] = $type;
        }
        if ($search) {
            $sql .= ' AND (name LIKE ? OR model LIKE ? OR description LIKE ?)';
            $like = '%' . $search . '%';
            $params = array_merge($params, [$like, $like, $like]);
        }
        $sql .= ' ORDER BY created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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

    public function distinctTypes(): array
    {
        return $this->db->query('SELECT DISTINCT type FROM cars ORDER BY type')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('INSERT INTO cars (name, model, type, price_per_day, availability_status, image_path, description) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$data['name'], $data['model'], $data['type'], $data['price_per_day'], $data['availability_status'], $data['image_path'], $data['description']]);
        return (int)$this->db->lastInsertId();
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
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE car_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM cars WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM cars')->fetchColumn();
    }
}
