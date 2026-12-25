<?php
declare(strict_types=1);

namespace App\Core;

/**
 * OpenTelemetry-compatible W3C TraceContext (`traceparent`) & p95 latency recorder.
 */
final class Tracing
{
    private static string $traceId = '';
    private static string $spanId = '';
    private static float $startedAt = 0.0;

    public static function start(): void
    {
        self::$startedAt = microtime(true);
        $incoming = $_SERVER['HTTP_TRACEPARENT'] ?? '';
        if (preg_match('/^00-([a-f0-9]{32})-([a-f0-9]{16})-[a-f0-9]{2}$/i', $incoming, $m)) {
            self::$traceId = strtolower($m[1]);
        } else {
            self::$traceId = bin2hex(random_bytes(16));
        }
        self::$spanId = bin2hex(random_bytes(8));

        if (!headers_sent()) {
            header('X-Trace-Id: ' . self::$traceId);
            header('traceparent: 00-' . self::$traceId . '-' . self::$spanId . '-01');
        }
    }

    public static function traceId(): string
    {
        return self::$traceId !== '' ? self::$traceId : 'cli';
    }

    public static function elapsedMs(): float
    {
        if (self::$startedAt <= 0) {
            return 0.0;
        }
        return round((microtime(true) - self::$startedAt) * 1000, 2);
    }

    public static function finish(string $route): void
    {
        $ms = self::elapsedMs();
        $samples = Cache::get('metrics:latencies', []);
        if (!is_array($samples)) {
            $samples = [];
        }
        $samples[] = $ms;
        if (count($samples) > 250) {
            $samples = array_slice($samples, -250);
        }
        Cache::set('metrics:latencies', $samples, 3600);

        if ($ms > 500) {
            Logger::warning('slow_request', ['route' => $route, 'latency_ms' => $ms]);
        }
    }

    public static function p95Ms(): float
    {
        $samples = Cache::get('metrics:latencies', []);
        if (!is_array($samples) || empty($samples)) {
            return 0.0;
        }
        sort($samples);
        $idx = (int) ceil(count($samples) * 0.95) - 1;
        return round((float) ($samples[max(0, $idx)] ?? 0), 2);
    }
}
