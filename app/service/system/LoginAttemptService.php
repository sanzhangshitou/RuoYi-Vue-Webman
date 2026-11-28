<?php

declare(strict_types=1);

namespace app\service\system;

use app\constant\CacheKey;
use app\support\RedisStore;
use support\exception\BusinessException;

final class LoginAttemptService
{
    public function assertNotLocked(string $username): void
    {
        $count = (int) (RedisStore::get(CacheKey::PASSWORD_ERROR_COUNT . $username) ?? 0);
        $maxRetry = (int) config('ruoyi.user.max_retry_count', 5);
        $lockMinutes = (int) config('ruoyi.user.lock_time_minutes', 10);
        if ($count >= $maxRetry) {
            throw new BusinessException(sprintf(
                '密码输入错误%d次，帐户锁定%d分钟',
                $maxRetry,
                $lockMinutes,
            ));
        }
    }

    public function fail(string $username): void
    {
        RedisStore::incrementWithTtl(
            CacheKey::PASSWORD_ERROR_COUNT . $username,
            (int) config('ruoyi.user.lock_time_minutes', 10) * 60,
        );
    }

    public function clear(string $username): void
    {
        RedisStore::delete(CacheKey::PASSWORD_ERROR_COUNT . $username);
    }
}
