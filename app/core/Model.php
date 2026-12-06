<?php
/**
 * Base model: gives every model a PDO connection.
 */
class Model
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    /**
     * " FOR UPDATE" on MySQL, nothing on SQLite (used by the tests, which has no
     * row locks and runs one connection at a time anyway).
     */
    protected function forUpdate(): string
    {
        return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    /** Escape % and _ so user input in a LIKE pattern is matched literally. */
    protected static function likeContains(string $term): string
    {
        return '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
}
