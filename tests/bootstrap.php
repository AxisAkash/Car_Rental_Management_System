<?php
/**
 * Test bootstrap: loads the app's own autoloader and helpers.
 * Tests that need a database use an in-memory SQLite database (see DatabaseTestCase),
 * so no MySQL server is required to run them.
 */
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/DatabaseTestCase.php';
