<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Redis-backed Cache with automatic graceful fallback to local file cache.
 * Uses ext-redis when installed & reachable; otherwise stores serialized TTL entries in storage/cache/.
 */
final class Cache
{
    private static ?\Redis $redis = null;
    private static bool $redisChecked = false;
    private static string $cacheDir = '';

    private static function dir(): string
    {
        if (self::$cacheDir === '') {
            self::$cacheDir = dirname(__DIR__, 2) . '/storage/cache';
            if (!is_dir(self::$cacheDir)) {
                @mkdir(self::$cacheDir, 0755, true);
            }
        }
        return self::$cacheDir;
    }

    private static function redis(): ?\Redis
    {
        if (self::$redisChecked) {
            return self::$redis;
        }
        self::$redisChecked = true;
        if (!class_exists(\Redis::class)) {
            return null;
        }
        try {
            $r = new \Redis();
            $host = getenv('REDIS_HOST') ?: '127.0.0.1';
            $port = (int) (getenv('REDIS_PORT') ?: 6379);
            if (@$r->connect($host, $port, 0.35)) {
                $pass = getenv('REDIS_PASSWORD') ?: '';
                if ($pass !== '') {
                    $r->auth($pass);
                }
                self::$redis = $r;
            }
        } catch (\Throwable) {
            self::$redis = null;
        }
        return self::$redis;
    }

    public static function driver(): string
    {
        return self::redis() ? 'redis' : 'file';
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $r = self::redis();
        if ($r) {
            try {
                $raw = $r->get('il:' . $key);
                if ($raw !== false) {
                    $val = @unserialize($raw);
                    return $val === false && $raw !== 'b:0;' ? $default : $val;
                }
                return $default;
            } catch (\Throwable) {
            }
        }

        $file = self::dir() . '/' . hash('sha256', $key) . '.cache';
        if (!is_file($file)) {
            return $default;
        }
        $payload = @unserialize((string) @file_get_contents($file));
        if (!is_array($payload) || ($payload['exp'] ?? 0) < time()) {
            @unlink($file);
            return $default;
        }
        return $payload['val'] ?? $default;
    }

    public static function set(string $key, mixed $value, int $ttlSeconds = 60): void
    {
        $ttl = max(1, $ttlSeconds);
        $r = self::redis();
        if ($r) {
            try {
                $r->setex('il:' . $key, $ttl, serialize($value));
                return;
            } catch (\Throwable) {
            }
        }

        $file = self::dir() . '/' . hash('sha256', $key) . '.cache';
        $data = serialize(['exp' => time() + $ttl, 'val' => $value]);
        @file_put_contents($file, $data, LOCK_EX);
    }

    public static function remember(string $key, int $ttlSeconds, callable $resolver): mixed
    {
        $sentinel = new \stdClass();
        $cached = self::get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }
        $value = $resolver();
        self::set($key, $value, $ttlSeconds);
        return $value;
    }

    public static function forget(string $key): void
    {
        $r = self::redis();
        if ($r) {
            try {
                $r->del('il:' . $key);
            } catch (\Throwable) {
            }
        }
        $file = self::dir() . '/' . hash('sha256', $key) . '.cache';
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function flushPrefix(string $prefix): void
    {
        $r = self::redis();
        if ($r) {
            try {
                $keys = $r->keys('il:' . $prefix . '*');
                if (is_array($keys) && !empty($keys)) {
                    $r->del($keys);
                }
            } catch (\Throwable) {
            }
        }
    }
}
