<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysMenu
{
    /**
     * @param list<SysMenu> $children
     */
    public function __construct(
        public readonly int $menuId,
        public readonly string $menuName,
        public readonly int $parentId,
        public readonly int $orderNum,
        public readonly string $path,
        public readonly ?string $component,
        public readonly ?string $query,
        public readonly string $routeName,
        public readonly string $isFrame,
        public readonly string $isCache,
        public readonly string $menuType,
        public readonly string $visible,
        public readonly string $status,
        public readonly string $perms,
        public readonly string $icon,
        public readonly ?string $parentName = null,
        public array $children = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['menu_id'],
            (string) ($row['menu_name'] ?? ''),
            (int) ($row['parent_id'] ?? 0),
            (int) ($row['order_num'] ?? 0),
            (string) ($row['path'] ?? ''),
            self::nullableString($row['component'] ?? null),
            self::nullableString($row['query'] ?? null),
            (string) ($row['route_name'] ?? ''),
            (string) ($row['is_frame'] ?? '1'),
            (string) ($row['is_cache'] ?? '0'),
            (string) ($row['menu_type'] ?? ''),
            (string) ($row['visible'] ?? '0'),
            (string) ($row['status'] ?? '0'),
            (string) ($row['perms'] ?? ''),
            (string) ($row['icon'] ?? ''),
            self::nullableString($row['parent_name'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'menuId' => $this->menuId,
            'menuName' => $this->menuName,
            'parentId' => $this->parentId,
            'parentName' => $this->parentName,
            'orderNum' => $this->orderNum,
            'path' => $this->path,
            'component' => $this->component,
            'query' => $this->query,
            'routeName' => $this->routeName,
            'isFrame' => $this->isFrame,
            'isCache' => $this->isCache,
            'menuType' => $this->menuType,
            'visible' => $this->visible,
            'status' => $this->status,
            'perms' => $this->perms,
            'icon' => $this->icon,
            'children' => array_map(
                static fn (SysMenu $menu): array => $menu->toArray(),
                $this->children,
            ),
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
