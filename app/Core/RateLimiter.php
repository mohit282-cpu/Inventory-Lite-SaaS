<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sliding-window Rate Limiter backed by Cache (Redis or file fallback).
 */
final class RateLimiter
{
    public static function allow(string $bucket, int $maxAttempts = 20, int $windowSeconds = 60): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $key = 'rl:' . $bucket . ':' . hash('crc32b', $ip);
        $now = time();
        $entries = Cache::get($key, []);
        if (!is_array($entries)) {
            $entries = [];
        }
        $entries = array_values(array_filter($entries, fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));
        if (count($entries) >= $maxAttempts) {
            return false;
        }
        $entries[] = $now;
        Cache::set($key, $entries, $windowSeconds);
        return true;
    }

    public static function enforce(string $bucket, int $maxAttempts = 20, int $windowSeconds = 60): void
    {
        if (!self::allow($bucket, $maxAttempts, $windowSeconds)) {
            Logger::warning('rate_limit_exceeded', ['bucket' => $bucket, 'max' => $maxAttempts]);
            http_response_code(429);
            header('Retry-After: ' . $windowSeconds);
            if (is_ajax()) {
                json_response(['error' => 'Too many requests. Please wait a moment and try again.'], 429);
            }
            exit('429 Too Many Requests — Please slow down and try again shortly.');
        }
    }
}
