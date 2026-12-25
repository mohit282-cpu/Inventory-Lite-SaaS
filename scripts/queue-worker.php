<?php
declare(strict_types=1);

/**
 * Lightweight Async Job Queue Worker
 * Usage: php scripts/queue-worker.php [--once]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $f = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($f)) require $f;
});

require dirname(__DIR__) . '/app/Core/Helpers.php';

use App\Core\Logger;
use App\Core\Tracing;

Tracing::start();
$dir = dirname(__DIR__) . '/storage/queue';
if (!is_dir($dir)) mkdir($dir, 0755, true);

$once = in_array('--once', $argv, true);
do {
    $files = glob($dir . '/job_*.json') ?: [];
    sort($files);
    foreach ($files as $file) {
        $job = json_decode((string) file_get_contents($file), true);
        if (!is_array($job)) {
            @unlink($file);
            continue;
        }
        Logger::info('job_processed', ['job_id' => $job['id'] ?? '', 'type' => $job['type'] ?? 'unknown']);
        echo "Processed {$job['id']} ({$job['type']})\n";
        @unlink($file);
    }
    if ($once) break;
    sleep(2);
} while (true);
