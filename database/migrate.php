<?php
/**
 * Tiny migration runner.
 *
 *   php database/migrate.php            apply every migration that has not run yet
 *   php database/migrate.php --status   list migrations and whether they ran
 *   php database/migrate.php --seed     also load database/seed.sql (empty database only)
 *
 * Applied migrations are recorded in the schema_migrations table, so each file runs
 * once. Files run in name order (001_, 002_, ...). Never edit a migration that has
 * already run on a real database: add a new one instead.
 *
 * No shell on your host (e.g. InfinityFree)? Run the files in phpMyAdmin in the same
 * order. Each file records itself in schema_migrations, so this runner stays in sync.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

/** Split a .sql file into statements (statements end with ";" at the end of a line). */
function sql_statements(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $parts = preg_split('/;\s*(?:\r?\n|$)/', $sql);
    return array_values(array_filter(array_map('trim', $parts), fn ($s) => $s !== ''));
}

$args = array_slice($argv, 1);
$pdo = Database::pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    migration VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB');

$applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);

if (in_array('--status', $args, true)) {
    foreach ($files as $file) {
        $name = basename($file, '.sql');
        printf("  [%s] %s\n", in_array($name, $applied, true) ? 'x' : ' ', $name);
    }
    exit(0);
}

$ran = 0;
foreach ($files as $file) {
    $name = basename($file, '.sql');
    if (in_array($name, $applied, true)) {
        continue;
    }
    echo "Migrating: {$name}\n";
    try {
        // MySQL commits DDL (CREATE/ALTER) immediately, so a migration cannot be
        // wrapped in a transaction. Keep each file small and focused instead.
        foreach (sql_statements(file_get_contents($file)) as $statement) {
            $pdo->exec($statement);
        }
        $pdo->prepare('INSERT IGNORE INTO schema_migrations (migration) VALUES (?)')->execute([$name]);
        $ran++;
    } catch (PDOException $e) {
        fwrite(STDERR, "Failed on {$name}: {$e->getMessage()}\n");
        exit(1);
    }
}
echo $ran ? "Done. {$ran} migration(s) applied.\n" : "Nothing to migrate.\n";

if (in_array('--seed', $args, true)) {
    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
        fwrite(STDERR, "Seed skipped: the users table is not empty. Seed only a fresh database.\n");
        exit(1);
    }
    foreach (sql_statements(file_get_contents(__DIR__ . '/seed.sql')) as $statement) {
        $pdo->exec($statement);
    }
    echo "Demo data loaded.\n";
}
