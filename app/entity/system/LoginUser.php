<?php

declare(strict_types=1);

namespace app\entity\system;

final class LoginUser
{
    /**
     * @param list<string> $permissions
     */
    public function __construct(
        public readonly string $jti,
        public readonly int $userId,
        public readonly ?int $deptId,
        public readonly string $username,
        public readonly string $ipaddr,
        public readonly string $loginLocation,
        public readonly string $browser,
        public readonly string $os,
        public readonly int $loginTime,
        public int $expireTime,
        public array $permissions,
        public SysUser $user,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromSessionArray(array $data): self
    {
        return new self(
            (string) ($data['jti'] ?? ''),
            (int) ($data['userId'] ?? 0),
            isset($data['deptId']) ? (int) $data['deptId'] : null,
            (string) ($data['username'] ?? ''),
            (string) ($data['ipaddr'] ?? ''),
            (string) ($data['loginLocation'] ?? ''),
            (string) ($data['browser'] ?? ''),
            (string) ($data['os'] ?? ''),
            (int) ($data['loginTime'] ?? 0),
            (int) ($data['expireTime'] ?? 0),
            array_values(array_map('strval', (array) ($data['permissions'] ?? []))),
            SysUser::fromSessionArray((array) ($data['user'] ?? [])),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toSessionArray(): array
    {
        return [
            'jti' => $this->jti,
            'userId' => $this->userId,
            'deptId' => $this->deptId,
            'username' => $this->username,
            'ipaddr' => $this->ipaddr,
            'loginLocation' => $this->loginLocation,
            'browser' => $this->browser,
            'os' => $this->os,
            'loginTime' => $this->loginTime,
            'expireTime' => $this->expireTime,
            'permissions' => $this->permissions,
            'user' => $this->user->toArray(),
        ];
    }
}
