<?php
declare(strict_types=1);

// Load optional local overrides
$localConfig = __DIR__ . '/local.php';
$overrides = is_file($localConfig) ? (array) require $localConfig : [];

// Application timezone: Nepal Standard Time (UTC+05:45)
date_default_timezone_set('Asia/Kathmandu');

return array_replace_recursive([
    'app' => [
        'name' => 'Inventory Lite',
        'tagline' => 'Simple Stock, Sales & Udhaar Management for Nepal',
        'version' => '2.0.0-php',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => (getenv('APP_DEBUG') ?: '1') === '1',
        'timezone' => 'Asia/Kathmandu',
        'default_locale' => 'en',
        'session_name' => 'inventory_lite_sess',
        'session_lifetime' => 60 * 60 * 24 * 7, // 7 days
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'inventory_lite_saas',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
], $overrides);
