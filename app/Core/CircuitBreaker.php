<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Circuit Breaker for external API integrations (CBMS/IRD, eSewa, Khalti, SMS, Email).
 */
final class CircuitBreaker
{
    public static function call(string $service, callable $operation, int $failureThreshold = 5, int $cooldownSeconds = 60): mixed
    {
        $key = 'cb:' . $service;
        $state = Cache::get($key, ['failures' => 0, 'opened_at' => 0]);

        if (($state['opened_at'] ?? 0) > 0 && (time() - $state['opened_at']) < $cooldownSeconds) {
            throw new RuntimeException("Service '{$service}' circuit is OPEN. Please retry shortly.");
        }

        try {
            $result = $operation();
            Cache::set($key, ['failures' => 0, 'opened_at' => 0], $cooldownSeconds * 2);
            return $result;
        } catch (\Throwable $e) {
            $failures = (int) ($state['failures'] ?? 0) + 1;
            $openedAt = $failures >= $failureThreshold ? time() : 0;
            Cache::set($key, ['failures' => $failures, 'opened_at' => $openedAt], $cooldownSeconds * 2);
            Logger::error('circuit_breaker_failure', ['service' => $service, 'failures' => $failures, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Hardened HTTP POST helper with explicit connect & request timeouts.
     */
    public static function httpPostJson(string $url, array $payload, array $headers = [], int $timeoutSec = 8): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code >= 500) {
            throw new RuntimeException("Upstream HTTP error ({$code}): {$err}");
        }
        return ['status' => $code, 'body' => $body];
    }
}
