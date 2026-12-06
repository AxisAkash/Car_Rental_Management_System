<?php

use PHPUnit\Framework\TestCase;

/**
 * Base class for tests that touch the database. Each test gets a fresh in-memory
 * SQLite database with the tables the booking code needs, wired into Database::pdo().
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT, role TEXT, is_active INTEGER DEFAULT 1)');
        $this->pdo->exec("CREATE TABLE cars (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, model TEXT, type TEXT,
            price_per_day REAL, availability_status TEXT DEFAULT 'available', image_path TEXT, description TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $this->pdo->exec("CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, car_id INTEGER,
            start_date TEXT, end_date TEXT, total_cost REAL, status TEXT DEFAULT 'pending', payment_method TEXT, order_date TEXT)");
        $this->pdo->exec('CREATE TABLE payments (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, amount REAL,
            payment_method TEXT, transaction_id TEXT, payment_date TEXT)');
        $this->pdo->exec('CREATE TABLE order_status_history (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER,
            from_status TEXT, to_status TEXT, changed_by INTEGER, note TEXT, created_at TEXT)');
        Database::setConnection($this->pdo);
    }

    protected function tearDown(): void
    {
        Database::setConnection(null);
    }

    protected function addCar(float $price = 4000, string $status = 'available', string $name = 'Toyota Axio', string $type = 'Private car'): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO cars (name, model, type, price_per_day, availability_status, description) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, '2020', $type, $price, $status, 'Test car']);
        return (int) $this->pdo->lastInsertId();
    }

    protected function addOrder(int $carId, string $start, string $end, string $status = 'confirmed', int $userId = 1): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO orders (user_id, car_id, start_date, end_date, total_cost, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $carId, $start, $end, 1000, $status, date('Y-m-d H:i:s')]);
        return (int) $this->pdo->lastInsertId();
    }

    protected function rows(string $table, string $where = '1=1'): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM {$table} WHERE {$where}")->fetchColumn();
    }

    /** A date relative to today, e.g. day(3) is three days from now. */
    protected static function day(int $offset): string
    {
        return date('Y-m-d', strtotime("{$offset} days"));
    }
}
