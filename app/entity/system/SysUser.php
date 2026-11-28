<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysUser
{
    /**
     * @param array<string, mixed>|null $dept
     * @param list<SysRole> $roles
     */
    public function __construct(
        public readonly int $userId,
        public readonly ?int $deptId,
        public readonly string $userName,
        public readonly string $nickName,
        public readonly string $email,
        public readonly string $phonenumber,
        public readonly string $sex,
        public readonly string $avatar,
        public string $password = '',
        public readonly string $status = '0',
        public readonly string $delFlag = '0',
        public readonly string $loginIp = '',
        public readonly ?string $loginDate = null,
        public readonly ?string $pwdUpdateDate = null,
        public readonly ?string $createBy = null,
        public readonly ?string $createTime = null,
        public readonly ?string $updateBy = null,
        public readonly ?string $updateTime = null,
        public readonly ?string $remark = null,
        public readonly ?array $dept = null,
        public array $roles = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $dept = isset($row['dept_id']) && $row['dept_id'] !== null
            ? [
                'deptId' => (int) $row['dept_id'],
                'parentId' => isset($row['dept_parent_id']) ? (int) $row['dept_parent_id'] : null,
                'deptName' => (string) ($row['dept_name'] ?? ''),
                'ancestors' => (string) ($row['dept_ancestors'] ?? ''),
                'orderNum' => isset($row['dept_order_num']) ? (int) $row['dept_order_num'] : null,
                'leader' => (string) ($row['dept_leader'] ?? ''),
                'status' => (string) ($row['dept_status'] ?? ''),
            ]
            : null;

        return new self(
            (int) $row['user_id'],
            isset($row['dept_id']) && $row['dept_id'] !== null ? (int) $row['dept_id'] : null,
            (string) ($row['user_name'] ?? ''),
            (string) ($row['nick_name'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['phonenumber'] ?? ''),
            (string) ($row['sex'] ?? '0'),
            (string) ($row['avatar'] ?? ''),
            (string) ($row['password'] ?? ''),
            (string) ($row['status'] ?? '0'),
            (string) ($row['del_flag'] ?? '0'),
            (string) ($row['login_ip'] ?? ''),
            self::nullableString($row['login_date'] ?? null),
            self::nullableString($row['pwd_update_date'] ?? null),
            self::nullableString($row['create_by'] ?? null),
            self::nullableString($row['create_time'] ?? null),
            self::nullableString($row['update_by'] ?? null),
            self::nullableString($row['update_time'] ?? null),
            self::nullableString($row['remark'] ?? null),
            $dept,
        );
    }

    /**
     * Rehydrates the non-secret user data kept in the token sidecar.
     *
     * @param array<string, mixed> $data
     */
    public static function fromSessionArray(array $data): self
    {
        $roles = [];
        foreach ((array) ($data['roles'] ?? []) as $role) {
            if (!is_array($role)) {
                continue;
            }
            $roles[] = new SysRole(
                (int) ($role['roleId'] ?? 0),
                (string) ($role['roleName'] ?? ''),
                (string) ($role['roleKey'] ?? ''),
                (int) ($role['roleSort'] ?? 0),
                (string) ($role['dataScope'] ?? '1'),
                (bool) ($role['menuCheckStrictly'] ?? true),
                (bool) ($role['deptCheckStrictly'] ?? true),
                (string) ($role['status'] ?? '0'),
                (string) ($role['delFlag'] ?? '0'),
                array_values(array_map('strval', (array) ($role['permissions'] ?? []))),
            );
        }

        return new self(
            (int) ($data['userId'] ?? 0),
            isset($data['deptId']) ? (int) $data['deptId'] : null,
            (string) ($data['userName'] ?? ''),
            (string) ($data['nickName'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['phonenumber'] ?? ''),
            (string) ($data['sex'] ?? '0'),
            (string) ($data['avatar'] ?? ''),
            '',
            (string) ($data['status'] ?? '0'),
            (string) ($data['delFlag'] ?? '0'),
            (string) ($data['loginIp'] ?? ''),
            self::nullableString($data['loginDate'] ?? null),
            self::nullableString($data['pwdUpdateDate'] ?? null),
            self::nullableString($data['createBy'] ?? null),
            self::nullableString($data['createTime'] ?? null),
            self::nullableString($data['updateBy'] ?? null),
            self::nullableString($data['updateTime'] ?? null),
            self::nullableString($data['remark'] ?? null),
            isset($data['dept']) && is_array($data['dept']) ? $data['dept'] : null,
            $roles,
        );
    }

    public function isAdmin(): bool
    {
        return $this->userId === 1;
    }

    /**
     * Password is intentionally excluded from every API payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'userId' => $this->userId,
            'deptId' => $this->deptId,
            'userName' => $this->userName,
            'nickName' => $this->nickName,
            'email' => $this->email,
            'phonenumber' => $this->phonenumber,
            'sex' => $this->sex,
            'avatar' => $this->avatar,
            'status' => $this->status,
            'delFlag' => $this->delFlag,
            'loginIp' => $this->loginIp,
            'loginDate' => $this->loginDate,
            'pwdUpdateDate' => $this->pwdUpdateDate,
            'createBy' => $this->createBy,
            'createTime' => $this->createTime,
            'updateBy' => $this->updateBy,
            'updateTime' => $this->updateTime,
            'remark' => $this->remark,
            'dept' => $this->dept,
            'roles' => array_map(static fn (SysRole $role): array => $role->toArray(), $this->roles),
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
