<?php
class Blog extends Model
{
    public const TITLE_MAX = 180;
    public const CONTENT_MAX = 5000;

    private const SELECT = 'SELECT b.*, u.name AS author_name, u.role AS author_role FROM blogs b JOIN users u ON u.id = b.user_id';

    public function paginate(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' ORDER BY b.created_at DESC, b.id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findWithAuthor(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE b.id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $userId, string $title, string $content): int
    {
        $stmt = $this->db->prepare('INSERT INTO blogs (user_id, title, content, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $title, $content, date('Y-m-d H:i:s')]);
        return (int) $this->db->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM blogs WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM blogs WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM blogs')->fetchColumn();
    }
}
