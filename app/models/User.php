<?php
class User extends Model
{
    /** Public sign-up always creates a member. Admins come from the seed script or another admin. */
    public function createMember(array $data): int
    {
        return $this->insert($data, 'member');
    }

    public function createAdmin(array $data): int
    {
        return $this->insert($data, 'admin');
    }

    private function insert(array $data, string $role): int
    {
        $stmt = $this->db->prepare('INSERT INTO users (name, email, password_hash, role, address, phone) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $data['name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $role,
            $data['address'],
            $data['phone'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function updateProfile(int $id, array $data): bool
    {
        $fields = 'name = ?, email = ?, address = ?, phone = ?';
        $params = [$data['name'], $data['email'], $data['address'], $data['phone']];
        if (!empty($data['profile_picture'])) {
            $fields .= ', profile_picture = ?';
            $params[] = $data['profile_picture'];
        }
        $params[] = $id;
        $stmt = $this->db->prepare("UPDATE users SET {$fields} WHERE id = ?");
        return $stmt->execute($params);
    }

    public function updatePassword(int $id, string $password): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        return $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public const MEMBER_SORTS = [
        'newest' => 'created_at DESC, id DESC',
        'name' => 'name ASC, id ASC',
        'oldest' => 'created_at ASC, id ASC',
    ];

    /** Members for the admin list. Filters: q (name, email or phone), status (active|inactive). */
    public function searchMembers(array $filters, string $sort, int $limit, int $offset): array
    {
        [$where, $params] = $this->memberFilterSql($filters);
        $order = self::MEMBER_SORTS[$sort] ?? self::MEMBER_SORTS['newest'];
        $stmt = $this->db->prepare("SELECT id, name, email, phone, address, is_active, created_at,
                (SELECT COUNT(*) FROM orders o WHERE o.user_id = users.id) AS order_count
            FROM users WHERE {$where} ORDER BY {$order} LIMIT ? OFFSET ?");
        foreach ($params as $i => $value) {
            $stmt->bindValue($i + 1, $value);
        }
        $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countMembers(array $filters = []): int
    {
        [$where, $params] = $this->memberFilterSql($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function memberFilterSql(array $f): array
    {
        $where = ["role = 'member'"];
        $params = [];
        if (!empty($f['q'])) {
            $like = self::likeContains($f['q']);
            $where[] = "(name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }
        if (($f['status'] ?? '') === 'active') {
            $where[] = 'is_active = 1';
        } elseif (($f['status'] ?? '') === 'inactive') {
            $where[] = 'is_active = 0';
        }
        return [implode(' AND ', $where), $params];
    }

    /** Deactivated users cannot log in, but their orders and payments are kept. */
    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role = 'member'");
        $stmt->execute([$active ? 1 : 0, $id]);
        return $stmt->rowCount() === 1;
    }

    public function storeRememberToken(int $userId, string $hash, int $days): void
    {
        // Housekeeping: expired tokens are useless, so remove them whenever a new one is issued.
        $this->db->prepare('DELETE FROM remember_tokens WHERE expires_at < ?')->execute([date('Y-m-d H:i:s')]);
        $stmt = $this->db->prepare('INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $hash, date('Y-m-d H:i:s', time() + 86400 * $days)]);
    }

    public function findByRememberHash(string $hash): ?array
    {
        $stmt = $this->db->prepare('SELECT u.* FROM remember_tokens rt JOIN users u ON u.id = rt.user_id WHERE rt.token_hash = ? AND rt.expires_at > ? AND u.is_active = 1 LIMIT 1');
        $stmt->execute([$hash, date('Y-m-d H:i:s')]);
        return $stmt->fetch() ?: null;
    }

    public function deleteRememberToken(string $hash): void
    {
        $stmt = $this->db->prepare('DELETE FROM remember_tokens WHERE token_hash = ?');
        $stmt->execute([$hash]);
    }

    /** Log out every "remember me" device, e.g. after a password change or deactivation. */
    public function deleteAllRememberTokens(int $userId): void
    {
        $this->db->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
    }
}
