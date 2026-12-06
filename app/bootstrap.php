<?php
/**
 * Shared start-up for every entry point (web, CLI scripts, tests).
 * Loads settings and helpers and registers the class autoloader.
 */
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');

require APP_PATH . '/config/config.php';
require APP_PATH . '/core/helpers.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'services', 'policies', 'controllers'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
