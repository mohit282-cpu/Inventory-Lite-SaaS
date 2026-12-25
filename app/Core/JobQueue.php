<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight Async Job Queue (file-backed; run scripts/queue-worker.php via cron/CLI).
 */
final class JobQueue
{
    private static function dir(): string
    {
        $d = dirname(__DIR__, 2) . '/storage/queue';
        if (!is_dir($d)) {
            @mkdir($d, 0755, true);
        }
        return $d;
    }

    public static function dispatch(string $jobType, array $payload = []): string
    {
        $id = 'job_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
        $record = [
            'id' => $id,
            'type' => $jobType,
            'payload' => $payload,
            'attempts' => 0,
            'created_at' => date('c'),
        ];
        file_put_contents(self::dir() . '/' . $id . '.json', json_encode($record, JSON_PRETTY_PRINT), LOCK_EX);
        Logger::info('job_dispatched', ['job_id' => $id, 'type' => $jobType]);
        return $id;
    }

    public static function pendingCount(): int
    {
        $files = glob(self::dir() . '/job_*.json');
        return is_array($files) ? count($files) : 0;
    }
}
