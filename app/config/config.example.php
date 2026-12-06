<?php
/**
 * Copy this file to config.local.php and fill in your values.
 * config.local.php is git-ignored, so real credentials never reach the repository.
 * Any key can also be set as an environment variable with the same name.
 */
return [
    'APP_ENV' => 'production',          // 'development' shows detailed errors; never use it on a live site
    'BASE_URL' => 'http://localhost:8000', // no trailing slash; e.g. https://car-rental-system.fwh.is
    'APP_TIMEZONE' => 'Asia/Dhaka',

    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => 3306,
    'DB_NAME' => 'nordvale',
    'DB_USER' => 'root',
    'DB_PASS' => '',

    'DEMO_MODE' => false,               // true shows the "Try as member / admin" buttons
    'DEMO_ADMIN_EMAIL' => 'demo.admin@nordvale.demo',
    'DEMO_MEMBER_EMAIL' => 'demo.member@nordvale.demo',

    'BRAND_EMAIL' => 'hello@example.com',
    'BRAND_PHONE' => '+880 1XXX-XXXXXX',
    'BRAND_ADDRESS' => 'Dhaka, Bangladesh',
];
