<?php
declare(strict_types=1);

/**
 * Automated MySQL Backup Script (run daily via Windows Task Scheduler / cron)
 * Usage: php scripts/backup-db.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$config = require dirname(__DIR__) . '/config/config.php';
$db = $config['db'];
$backupDir = dirname(__DIR__) . '/storage/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$file = sprintf('%s/%s-%s.sql', $backupDir, $db['name'], date('Ymd-His'));
$mysqldump = is_file('Z:\\Xampp\\mysql\\bin\\mysqldump.exe') ? 'Z:\\Xampp\\mysql\\bin\\mysqldump.exe' : 'mysqldump';

$cmd = sprintf(
    '"%s" -h %s -P %d -u %s %s %s > "%s"',
    $mysqldump,
    escapeshellarg($db['host']),
    $db['port'],
    escapeshellarg($db['user']),
    $db['pass'] !== '' ? '-p' . escapeshellarg($db['pass']) : '',
    escapeshellarg($db['name']),
    $file
);

exec($cmd, $out, $code);
if ($code !== 0 || !is_file($file) || filesize($file) === 0) {
    fwrite(STDERR, "Backup failed (exit {$code})\n");
    exit(1);
}

// Retention: keep last 14 days
$cutoff = time() - (14 * 86400);
foreach (glob($backupDir . '/*.sql') ?: [] as $old) {
    if (filemtime($old) < $cutoff) {
        @unlink($old);
    }
}

echo sprintf("Backup saved: %s (%.1f KB)\n", basename($file), filesize($file) / 1024);
