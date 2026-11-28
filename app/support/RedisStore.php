<?php

declare(strict_types=1);

namespace app\support;

use RuntimeException;
use support\Redis;

final class RedisStore
{
    public static function get(string $key): ?string
    {
        $value = Redis::get($key);

        return $value === false || $value === null ? null : (string) $value;
    }

    public static function set(string $key, string $value, ?int $ttl = null): void
    {
        if ($ttl !== null) {
            Redis::setEx($key, $ttl, $value);
            return;
        }

        Redis::set($key, $value);
    }

    public static function delete(string $key): void
    {
        Redis::del($key);
    }

    public static function exists(string $key): bool
    {
        return (int) Redis::exists($key) > 0;
    }

    public static function ttl(string $key): int
    {
        return (int) Redis::ttl($key);
    }

    public static function getJson(string $key): mixed
    {
        $value = self::get($key);
        if ($value === null) {
            return null;
        }

        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /**
     * @param array<string, mixed>|list<mixed> $value
     */
    public static function setJson(string $key, array $value, ?int $ttl = null): void
    {
        self::set(
            $key,
            json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $ttl,
        );
    }

    /**
     * @return list<string>
     */
    public static function keys(string $pattern, int $count = 200): array
    {
        $keys = [];
        $cursor = '0';
        do {
            $result = Redis::rawCommand('SCAN', $cursor, 'MATCH', $pattern, 'COUNT', $count);
            if (!is_array($result) || !isset($result[0], $result[1])) {
                throw new RuntimeException('Invalid Redis SCAN response');
            }
            $cursor = (string) $result[0];
            array_push($keys, ...array_map('strval', (array) $result[1]));
        } while ($cursor !== '0');

        return array_values(array_unique($keys));
    }

    public static function clear(string $pattern, int $count = 200): int
    {
        $deleted = 0;
        foreach (array_chunk(self::keys($pattern, $count), $count) as $keys) {
            $deleted += (int) Redis::del(...$keys);
        }

        return $deleted;
    }

    public static function incrementWithTtl(string $key, int $ttl): int
    {
        $script = <<<'LUA'
local count = redis.call('INCR', KEYS[1])
redis.call('EXPIRE', KEYS[1], ARGV[1])
return count
LUA;

        return (int) Redis::eval($script, 1, $key, $ttl);
    }
}
