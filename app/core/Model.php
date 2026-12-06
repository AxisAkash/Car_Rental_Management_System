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
}
