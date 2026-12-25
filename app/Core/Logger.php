<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Structured JSON Lines Logger (storage/logs/app-YYYY-MM-DD.jsonl).
 */
final class Logger
{
    public static function log(string $level, string $event, array $context = []): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $record = [
            'ts' => date('c'),
            'level' => strtoupper($level),
            'event' => $event,
            'trace_id' => Tracing::traceId(),
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            'path' => $_SERVER['REQUEST_URI'] ?? '',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user_id' => $_SESSION['user_id'] ?? null,
            'business_id' => $_SESSION['active_business_id'] ?? null,
            'context' => $context,
        ];
        $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.jsonl', $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $event, array $context = []): void
    {
        self::log('info', $event, $context);
    }

    public static function warning(string $event, array $context = []): void
    {
        self::log('warning', $event, $context);
    }

    public static function error(string $event, array $context = []): void
    {
        self::log('error', $event, $context);
    }
}
