<?php
/**
 * Application settings.
 *
 * Every value is read in this order:
 *   1. an environment variable with the same name (handy for CI and Docker)
 *   2. app/config/config.local.php (git-ignored, holds the real credentials)
 *   3. the safe default written below
 *
 * Copy config.example.php to config.local.php and fill it in. Never put real
 * passwords in this file: it is committed to git.
 */

function setting(string $key, mixed $default = null): mixed
{
    static $local = null;
    if ($local === null) {
        $file = __DIR__ . '/config.local.php';
        $local = is_file($file) ? (array) require $file : [];
    }

    $env = getenv($key);
    if ($env !== false) {
        return $env;
    }
    return array_key_exists($key, $local) ? $local[$key] : $default;
}

function setting_bool(string $key, bool $default = false): bool
{
    return filter_var(setting($key, $default), FILTER_VALIDATE_BOOLEAN);
}

// Application
define('APP_NAME', (string) setting('APP_NAME', 'Nordvale Drive'));
define('APP_ENV', (string) setting('APP_ENV', 'production'));
define('APP_DEBUG', APP_ENV === 'development');
define('APP_TIMEZONE', (string) setting('APP_TIMEZONE', 'Asia/Dhaka'));
// Full public URL without a trailing slash, e.g. https://car-rental-system.fwh.is
// or http://localhost/car-rental/public. Leave empty when served from the domain root.
define('BASE_URL', rtrim((string) setting('BASE_URL', ''), '/'));

// Database
define('DB_HOST', (string) setting('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) setting('DB_PORT', 3306));
define('DB_NAME', (string) setting('DB_NAME', 'nordvale'));
define('DB_USER', (string) setting('DB_USER', 'root'));
define('DB_PASS', (string) setting('DB_PASS', ''));
define('DB_CHARSET', 'utf8mb4');

// Demo mode: shows "Try as member / admin" buttons and blocks destructive admin actions
// for the demo admin account. The accounts are created by database/seed.sql.
define('DEMO_MODE', setting_bool('DEMO_MODE', false));
define('DEMO_ADMIN_EMAIL', strtolower((string) setting('DEMO_ADMIN_EMAIL', 'demo.admin@nordvale.demo')));
define('DEMO_MEMBER_EMAIL', strtolower((string) setting('DEMO_MEMBER_EMAIL', 'demo.member@nordvale.demo')));

// Business details shown in the footer and on invoices
define('BRAND_TAGLINE', (string) setting('BRAND_TAGLINE', 'Car rental in Dhaka, booked in minutes.'));
define('BRAND_EMAIL', (string) setting('BRAND_EMAIL', ''));
define('BRAND_PHONE', (string) setting('BRAND_PHONE', ''));
define('BRAND_ADDRESS', (string) setting('BRAND_ADDRESS', 'Dhaka, Bangladesh'));
define('CURRENCY_SYMBOL', '৳');

// Uploads
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
