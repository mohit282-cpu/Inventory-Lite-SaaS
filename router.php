<?php
declare(strict_types=1);

// Router script for PHP built-in development server:
// php -S 127.0.0.1:8000 router.php
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file) && !preg_match('#^/(app|config|database|views|storage)/#', $uri)) {
    return false;
}

require __DIR__ . '/index.php';
