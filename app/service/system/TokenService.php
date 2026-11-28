<?php

declare(strict_types=1);

namespace app\service\system;

use app\constant\CacheKey;
use app\entity\system\LoginUser;
use app\entity\system\SysUser;
use app\repository\system\UserRepository;
use app\support\RedisStore;
use RuntimeException;
use support\Log;
use Webman\Http\Request;

final class TokenService
{
    private const REFRESH_WINDOW_SECONDS = 20 * 60;

    private string $header;
    private string $prefix;
    private string $secret;
    private int $expireSeconds;

    public function __construct()
    {
        $this->header = (string) config('ruoyi.token.header', 'Authorization');
        $this->prefix = (string) config('ruoyi.token.prefix', 'Bearer ');
        $this->secret = (string) config('ruoyi.token.secret');
        $this->expireSeconds = max(60, (int) config('ruoyi.token.expire_minutes', 30) * 60);
    }

    /**
     * @param list<string> $permissions
     */
    public function createToken(SysUser $user, Request $request, array $permissions): string
    {
        $jti = bin2hex(random_bytes(16));
        $now = time();
        $browser = $this->detectBrowser((string) $request->header('user-agent', ''));
        $os = $this->detectOs((string) $request->header('user-agent', ''));
        $ip = $request->getRealIp();

        $loginUser = new LoginUser(
            $jti,
            $user->userId,
            $user->deptId,
            $user->userName,
            $ip,
            $this->isPrivateIp($ip) ? '内网IP' : '未知',
            $browser,
            $os,
            $now,
            $now + $this->expireSeconds,
            $permissions,
            $user,
        );

        $this->saveLoginUser($loginUser);

        return $this->encodeJwt([
            'login_user_key' => $jti,
            'sub' => $user->userName,
            'iat' => $now,
        ]);
    }

    public function getLoginUser(Request $request): ?LoginUser
    {
        $token = $this->extractToken($request);
        if ($token === null) {
            return null;
        }

        try {
            $claims = $this->decodeJwt($token);
        } catch (\Throwable) {
            return null;
        }

        $jti = (string) ($claims['login_user_key'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $jti)) {
            return null;
        }

        $key = CacheKey::LOGIN_TOKEN . $jti;
        $session = RedisStore::getJson($key);
        if (!is_array($session)) {
            return null;
        }

        $ttl = RedisStore::ttl($key);
        if ($ttl <= 0) {
            RedisStore::delete($key);
            return null;
        }

        $now = time();
        if ($ttl <= self::REFRESH_WINDOW_SECONDS) {
            $session['loginTime'] = $now;
            $session['expireTime'] = $now + $this->expireSeconds;
            RedisStore::setJson($key, $session, $this->expireSeconds);
        }

        $session['jti'] = $jti;
        try {
            return LoginUser::fromSessionArray($session);
        } catch (\Throwable $exception) {
            Log::warning('token.session_decode_failed', [
                'jti' => $jti,
                'error' => $exception->getMessage(),
            ]);
            return null;
        }
    }

    public function saveLoginUser(LoginUser $loginUser): void
    {
        RedisStore::setJson(
            CacheKey::LOGIN_TOKEN . $loginUser->jti,
            $loginUser->toSessionArray(),
            $this->expireSeconds,
        );
    }

    public function revoke(Request $request): void
    {
        $token = $this->extractToken($request);
        if ($token === null) {
            return;
        }

        try {
            $claims = $this->decodeJwt($token);
        } catch (\Throwable) {
            return;
        }

        $jti = (string) ($claims['login_user_key'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $jti)) {
            return;
        }

        RedisStore::delete(CacheKey::LOGIN_TOKEN . $jti);
    }

    /**
     * Refresh Redis sessions of users holding a changed role.
     */
    public function refreshPermissionsByRoleId(
        int $roleId,
        UserRepository $userRepository,
        PermissionService $permissionService,
    ): int {
        $refreshed = 0;
        foreach (RedisStore::keys(CacheKey::LOGIN_TOKEN . '*') as $key) {
            $session = RedisStore::getJson($key);
            if (!is_array($session) || RedisStore::ttl($key) <= 0) {
                RedisStore::delete($key);
                continue;
            }

            $roles = (array) ($session['user']['roles'] ?? []);
            $hasRole = false;
            foreach ($roles as $role) {
                if (is_array($role) && (int) ($role['roleId'] ?? 0) === $roleId) {
                    $hasRole = true;
                    break;
                }
            }
            if (!$hasRole) {
                continue;
            }

            $user = $userRepository->findById((int) ($session['userId'] ?? 0));
            if ($user === null || $user->delFlag === '2' || $user->status === '1') {
                RedisStore::delete($key);
                $refreshed++;
                continue;
            }

            $roleData = $permissionService->attachRoles($user);
            $session['permissions'] = $permissionService->getMenuPermissions(
                $user,
                $roleData['roles'],
            );
            $session['user'] = $user->toArray();
            RedisStore::setJson($key, $session, $this->expireSeconds);
            $refreshed++;
        }

        return $refreshed;
    }

    /**
     * @param list<int> $userIds
     */
    public function refreshPermissionsByUserIds(
        array $userIds,
        UserRepository $userRepository,
        PermissionService $permissionService,
    ): int {
        $userIdSet = array_fill_keys(array_map('intval', $userIds), true);
        if ($userIdSet === []) {
            return 0;
        }

        $refreshed = 0;
        foreach (RedisStore::keys(CacheKey::LOGIN_TOKEN . '*') as $key) {
            $session = RedisStore::getJson($key);
            if (!is_array($session) || RedisStore::ttl($key) <= 0) {
                RedisStore::delete($key);
                continue;
            }

            $userId = (int) ($session['userId'] ?? 0);
            if (!isset($userIdSet[$userId])) {
                continue;
            }

            $user = $userRepository->findById($userId);
            if ($user === null || $user->delFlag === '2' || $user->status === '1') {
                RedisStore::delete($key);
                $refreshed++;
                continue;
            }

            $roleData = $permissionService->attachRoles($user);
            $session['permissions'] = $permissionService->getMenuPermissions(
                $user,
                $roleData['roles'],
            );
            $session['user'] = $user->toArray();
            RedisStore::setJson($key, $session, $this->expireSeconds);
            $refreshed++;
        }

        return $refreshed;
    }

    /**
     * @return list<array{tokenId: string, deptName: string, userName: string, ipaddr: string, loginLocation: string, browser: string, os: string, loginTime: int}>
     */
    public function listOnlineUsers(): array
    {
        $users = [];
        foreach (RedisStore::keys(CacheKey::LOGIN_TOKEN . '*') as $key) {
            $session = RedisStore::getJson($key);
            if (!is_array($session) || RedisStore::ttl($key) <= 0) {
                RedisStore::delete($key);
                continue;
            }
            $user = (array) ($session['user'] ?? []);
            $dept = is_array($user['dept'] ?? null) ? $user['dept'] : [];
            $users[] = [
                'tokenId' => (string) ($session['jti'] ?? substr($key, strlen(CacheKey::LOGIN_TOKEN))),
                'deptName' => (string) ($dept['deptName'] ?? ''),
                'userName' => (string) ($session['username'] ?? ''),
                'ipaddr' => (string) ($session['ipaddr'] ?? ''),
                'loginLocation' => (string) ($session['loginLocation'] ?? ''),
                'browser' => (string) ($session['browser'] ?? ''),
                'os' => (string) ($session['os'] ?? ''),
                'loginTime' => (int) ($session['loginTime'] ?? 0) * 1000,
            ];
        }

        usort($users, static fn (array $left, array $right): int => $right['loginTime'] <=> $left['loginTime']);

        return $users;
    }

    public function forceLogout(string $tokenId): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $tokenId)) {
            return;
        }
        RedisStore::delete(CacheKey::LOGIN_TOKEN . $tokenId);
    }

    public function extractToken(Request $request): ?string
    {
        $token = trim((string) $request->header($this->header, ''));
        if ($token === '') {
            return null;
        }
        if (str_starts_with($token, $this->prefix)) {
            $token = trim(substr($token, strlen($this->prefix)));
        }

        return $token === '' ? null : $token;
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function encodeJwt(array $claims): string
    {
        $header = ['alg' => 'HS512', 'typ' => 'JWT'];
        $headerPart = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $payloadPart = $this->base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha512', $headerPart . '.' . $payloadPart, $this->secret, true);

        return $headerPart . '.' . $payloadPart . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJwt(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token');
        }

        [$headerPart, $payloadPart, $signaturePart] = $parts;
        $header = json_decode($this->base64UrlDecode($headerPart), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($header) || ($header['alg'] ?? null) !== 'HS512') {
            throw new RuntimeException('Unsupported token algorithm');
        }

        $expected = hash_hmac('sha512', $headerPart . '.' . $payloadPart, $this->secret, true);
        $actual = $this->base64UrlDecode($signaturePart);
        if (!hash_equals($expected, $actual)) {
            throw new RuntimeException('Invalid token signature');
        }

        $claims = json_decode($this->base64UrlDecode($payloadPart), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($claims)) {
            throw new RuntimeException('Invalid token payload');
        }

        return $claims;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64 value');
        }

        return $decoded;
    }

    private function detectBrowser(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Unknown',
        };
    }

    private function detectOs(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown',
        };
    }

    private function isPrivateIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false;
    }
}
