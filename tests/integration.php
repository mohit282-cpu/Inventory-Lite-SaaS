<?php
declare(strict_types=1);

/**
 * Integration Test Suite for Inventory Lite SaaS (PHP + MySQL)
 * Usage: php tests/integration.php
 */

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $f = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($f)) require $f;
});

require dirname(__DIR__) . '/app/Core/Helpers.php';

use App\Core\BsDate;
use App\Core\Cache;
use App\Core\CircuitBreaker;
use App\Core\Database;
use App\Core\JobQueue;
use App\Core\RateLimiter;
use App\Core\Tracing;

$passed = 0;
$failed = 0;

function check(string $name, bool $cond): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$name}\n";
    } else {
        $failed++;
        echo "[FAIL] {$name}\n";
    }
}

$cfg = require dirname(__DIR__) . '/config/config.php';
Database::configure($cfg['db']);
Tracing::start();

check('MySQL connection & SELECT 1', (int) (Database::fetchOne('SELECT 1 AS ok')['ok'] ?? 0) === 1);
check('Argon2id password hash & verify', password_verify('secret123', app_hash_password('secret123')));
check('BsDate 2026-12-25 -> 2083 Poush 10', BsDate::format('2026-12-25', 'medium') === '2083 Poush 10');
check('BsDate fiscal year 2083/84', BsDate::currentFiscalYear('2026-12-25') === '2083/84');

Cache::set('test:key', ['ok' => true], 30);
check('Cache set/get (' . Cache::driver() . ')', (Cache::get('test:key')['ok'] ?? false) === true);
Cache::forget('test:key');
check('Cache forget', Cache::get('test:key') === null);

check('RateLimiter allows first request', RateLimiter::allow('test_bucket_' . time(), 2, 60));

$meta = paginate_meta(105, 2, 25);
check('Pagination math (page 2 of 105 @ 25/page)', $meta['pages'] === 5 && $meta['offset'] === 25);

$cbOk = CircuitBreaker::call('test_svc', fn() => 42, 3, 10);
check('CircuitBreaker executes healthy call', $cbOk === 42);

$jobId = JobQueue::dispatch('test.ping', ['ts' => time()]);
check('JobQueue dispatch creates job', str_starts_with($jobId, 'job_') && JobQueue::pendingCount() >= 1);
@unlink(dirname(__DIR__) . '/storage/queue/' . $jobId . '.json');

check('Tracing produces 32-hex trace ID', strlen(Tracing::traceId()) === 32);

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
