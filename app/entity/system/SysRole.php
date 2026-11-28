<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysRole
{
    /**
     * @param list<string> $permissions
     */
    public function __construct(
        public readonly int $roleId,
        public readonly string $roleName,
        public readonly string $roleKey,
        public readonly int $roleSort,
        public readonly string $dataScope,
        public readonly bool $menuCheckStrictly,
        public readonly bool $deptCheckStrictly,
        public readonly string $status,
        public readonly string $delFlag,
        public array $permissions = [],
        public readonly bool $flag = false,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['role_id'],
            (string) ($row['role_name'] ?? ''),
            (string) ($row['role_key'] ?? ''),
            (int) ($row['role_sort'] ?? 0),
            (string) ($row['data_scope'] ?? '1'),
            (bool) ($row['menu_check_strictly'] ?? true),
            (bool) ($row['dept_check_strictly'] ?? true),
            (string) ($row['status'] ?? '0'),
            (string) ($row['del_flag'] ?? '0'),
        );
    }

    public function isAdmin(): bool
    {
        return $this->roleId === 1;
    }

    /**
     * @return array<string, int|bool|string|array<int, string>>
     */
    public function toArray(): array
    {
        return [
            'roleId' => $this->roleId,
            'roleName' => $this->roleName,
            'roleKey' => $this->roleKey,
            'roleSort' => $this->roleSort,
            'dataScope' => $this->dataScope,
            'menuCheckStrictly' => $this->menuCheckStrictly,
            'deptCheckStrictly' => $this->deptCheckStrictly,
            'status' => $this->status,
            'delFlag' => $this->delFlag,
            'permissions' => $this->permissions,
            'flag' => $this->flag,
        ];
    }
}
