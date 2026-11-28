<?php

declare(strict_types=1);

namespace app\dto;

final class RoleInput
{
    /**
     * @param list<int> $menuIds
     * @param list<int> $deptIds
     */
    public function __construct(
        public readonly ?int $roleId,
        public readonly string $roleName,
        public readonly string $roleKey,
        public readonly int $roleSort,
        public readonly string $dataScope,
        public readonly bool $menuCheckStrictly,
        public readonly bool $deptCheckStrictly,
        public readonly string $status,
        public readonly ?string $remark,
        public readonly array $menuIds,
        public readonly array $deptIds,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            isset($input['roleId']) && $input['roleId'] !== '' ? (int) $input['roleId'] : null,
            trim((string) ($input['roleName'] ?? '')),
            trim((string) ($input['roleKey'] ?? '')),
            (int) ($input['roleSort'] ?? 0),
            (string) ($input['dataScope'] ?? '1'),
            filter_var($input['menuCheckStrictly'] ?? true, FILTER_VALIDATE_BOOLEAN),
            filter_var($input['deptCheckStrictly'] ?? true, FILTER_VALIDATE_BOOLEAN),
            (string) ($input['status'] ?? '0'),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
            self::intList($input['menuIds'] ?? []),
            self::intList($input['deptIds'] ?? []),
        );
    }

    /**
     * @return list<int>
     */
    private static function intList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $value)));
    }
}
