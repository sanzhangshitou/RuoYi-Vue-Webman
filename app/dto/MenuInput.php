<?php

declare(strict_types=1);

namespace app\dto;

final class MenuInput
{
    public function __construct(
        public readonly ?int $menuId,
        public readonly string $menuName,
        public readonly int $parentId,
        public readonly int $orderNum,
        public readonly string $path,
        public readonly string $component,
        public readonly string $query,
        public readonly string $routeName,
        public readonly string $isFrame,
        public readonly string $isCache,
        public readonly string $menuType,
        public readonly string $visible,
        public readonly string $status,
        public readonly string $perms,
        public readonly string $icon,
        public readonly ?string $remark,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            isset($input['menuId']) && $input['menuId'] !== '' ? (int) $input['menuId'] : null,
            trim((string) ($input['menuName'] ?? '')),
            (int) ($input['parentId'] ?? 0),
            (int) ($input['orderNum'] ?? 0),
            trim((string) ($input['path'] ?? '')),
            trim((string) ($input['component'] ?? '')),
            trim((string) ($input['query'] ?? '')),
            trim((string) ($input['routeName'] ?? '')),
            (string) ($input['isFrame'] ?? '1'),
            (string) ($input['isCache'] ?? '0'),
            (string) ($input['menuType'] ?? 'M'),
            (string) ($input['visible'] ?? '0'),
            (string) ($input['status'] ?? '0'),
            trim((string) ($input['perms'] ?? '')),
            trim((string) ($input['icon'] ?? '#')),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
        );
    }
}
