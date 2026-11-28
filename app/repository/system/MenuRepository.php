<?php

declare(strict_types=1);

namespace app\repository\system;

use app\constant\TableName;
use app\entity\system\SysMenu;
use app\model\system\SysMenu as SysMenuModel;
use app\model\system\SysRoleMenu as SysRoleMenuModel;

final class MenuRepository
{
    /**
     * @param array<string, mixed> $filters
     *
     * @return list<SysMenu>
     */
    public function findList(array $filters, ?int $userId = null): array
    {
        $menuTable = TableName::SYS_MENU;
        $query = SysMenuModel::query();
        if ($userId !== null) {
            $query->distinct()
                ->join(TableName::SYS_ROLE_MENU . ' as rm', $menuTable . '.menu_id', '=', 'rm.menu_id')
                ->join(TableName::SYS_USER_ROLE . ' as ur', 'rm.role_id', '=', 'ur.role_id')
                ->where('ur.user_id', $userId);
        }

        $menuName = trim((string) ($filters['menuName'] ?? ''));
        $visible = trim((string) ($filters['visible'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        if ($menuName !== '') {
            $query->where($menuTable . '.menu_name', 'like', '%' . $menuName . '%');
        }
        if ($visible !== '') {
            $query->where($menuTable . '.visible', $visible);
        }
        if ($status !== '') {
            $query->where($menuTable . '.status', $status);
        }

        return $this->hydrateRows(
            $query->select($this->menuColumns())
                ->orderBy($menuTable . '.parent_id')
                ->orderBy($menuTable . '.order_num')
                ->get(),
        );
    }

    public function findById(int $menuId): ?SysMenu
    {
        $row = SysMenuModel::query()->where('menu_id', $menuId)->first();
        if ($row === null) {
            return null;
        }
        $menu = SysMenu::fromRow($row->getAttributes());
        if ($menu->parentId === 0) {
            return $menu;
        }
        $parentName = SysMenuModel::query()
            ->where('menu_id', $menu->parentId)
            ->value('menu_name');

        return SysMenu::fromRow(array_merge($row->getAttributes(), [
            'parent_name' => $parentName,
        ]));
    }

    public function findByNameAndParent(string $menuName, int $parentId): ?SysMenu
    {
        $row = SysMenuModel::query()
            ->where('menu_name', $menuName)
            ->where('parent_id', $parentId)
            ->first();

        return $row ? SysMenu::fromRow($row->getAttributes()) : null;
    }

    /**
     * @return list<SysMenu>
     */
    public function findByPathOrRouteName(string $path, string $routeName): array
    {
        return $this->hydrateRows(
            SysMenuModel::query()
                ->whereIn('menu_type', ['M', 'C'])
                ->where(function ($query) use ($path, $routeName): void {
                    $query->where('path', $path)
                        ->orWhere('path', $routeName)
                        ->orWhere('route_name', $path)
                        ->orWhere('route_name', $routeName);
                })
                ->get(),
        );
    }

    public function hasChildren(int $menuId): bool
    {
        return SysMenuModel::query()->where('parent_id', $menuId)->exists();
    }

    public function existsRoleMenu(int $menuId): bool
    {
        return SysRoleMenuModel::query()->where('menu_id', $menuId)->exists();
    }

    /**
     * @return list<int>
     */
    public function findIdsByRoleId(int $roleId, bool $menuCheckStrictly): array
    {
        $query = SysRoleMenuModel::query()
            ->join(TableName::SYS_MENU, TableName::SYS_ROLE_MENU . '.menu_id', '=', TableName::SYS_MENU . '.menu_id')
            ->where(TableName::SYS_ROLE_MENU . '.role_id', $roleId)
            ->select(TableName::SYS_MENU . '.menu_id')
            ->orderBy(TableName::SYS_MENU . '.parent_id')
            ->orderBy(TableName::SYS_MENU . '.order_num');
        if ($menuCheckStrictly) {
            $query->whereNotIn(
                TableName::SYS_MENU . '.menu_id',
                SysRoleMenuModel::query()
                    ->join(
                        TableName::SYS_MENU . ' as parent',
                        TableName::SYS_ROLE_MENU . '.menu_id',
                        '=',
                        'parent.menu_id',
                    )
                    ->where(TableName::SYS_ROLE_MENU . '.role_id', $roleId)
                    ->select('parent.parent_id'),
            );
        }

        return $query->pluck(TableName::SYS_MENU . '.menu_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        return (int) SysMenuModel::query()->create($data)->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $menuId, array $data): int
    {
        return SysMenuModel::query()->where('menu_id', $menuId)->update($data);
    }

    public function updateSort(int $menuId, int $orderNum): int
    {
        return SysMenuModel::query()->where('menu_id', $menuId)->update([
            'order_num' => $orderNum,
        ]);
    }

    public function delete(int $menuId): int
    {
        return SysMenuModel::query()->where('menu_id', $menuId)->delete();
    }

    /**
     * @return list<SysMenu>
     */
    public function findRouterMenusByUserId(int $userId): array
    {
        $menuTable = TableName::SYS_MENU;
        $rows = SysMenuModel::query()
            ->distinct()
            ->join(TableName::SYS_ROLE_MENU . ' as rm', $menuTable . '.menu_id', '=', 'rm.menu_id')
            ->join(TableName::SYS_USER_ROLE . ' as ur', 'rm.role_id', '=', 'ur.role_id')
            ->join(TableName::SYS_ROLE . ' as r', 'ur.role_id', '=', 'r.role_id')
            ->where('ur.user_id', $userId)
            ->whereIn($menuTable . '.menu_type', ['M', 'C'])
            ->where($menuTable . '.status', '0')
            ->where('r.status', '0')
            ->where('r.del_flag', '0')
            ->select($this->menuColumns())
            ->orderBy($menuTable . '.parent_id')
            ->orderBy($menuTable . '.order_num')
            ->get();

        return $this->hydrateRows($rows);
    }

    /**
     * @return list<SysMenu>
     */
    public function findAllRouterMenus(): array
    {
        $rows = SysMenuModel::query()
            ->whereIn(TableName::SYS_MENU . '.menu_type', ['M', 'C'])
            ->where(TableName::SYS_MENU . '.status', '0')
            ->select($this->menuColumns())
            ->orderBy(TableName::SYS_MENU . '.parent_id')
            ->orderBy(TableName::SYS_MENU . '.order_num')
            ->get();

        return $this->hydrateRows($rows);
    }

    /**
     * @return list<string>
     */
    public function findPermissionStringsByUserId(int $userId): array
    {
        $menuTable = TableName::SYS_MENU;
        return SysMenuModel::query()
            ->distinct()
            ->join(TableName::SYS_ROLE_MENU . ' as rm', $menuTable . '.menu_id', '=', 'rm.menu_id')
            ->join(TableName::SYS_USER_ROLE . ' as ur', 'rm.role_id', '=', 'ur.role_id')
            ->join(TableName::SYS_ROLE . ' as r', 'ur.role_id', '=', 'r.role_id')
            ->where('ur.user_id', $userId)
            ->where($menuTable . '.status', '0')
            ->where('r.status', '0')
            ->where('r.del_flag', '0')
            ->whereNotNull($menuTable . '.perms')
            ->where($menuTable . '.perms', '<>', '')
            ->pluck($menuTable . '.perms')
            ->map(static fn (mixed $value): string => (string) $value)
            ->all();
    }

    /**
     * @param list<int> $roleIds
     *
     * @return list<string>
     */
    public function findPermissionStringsByRoleIds(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        $menuTable = TableName::SYS_MENU;
        return SysMenuModel::query()
            ->distinct()
            ->join(TableName::SYS_ROLE_MENU . ' as rm', $menuTable . '.menu_id', '=', 'rm.menu_id')
            ->whereIn('rm.role_id', $roleIds)
            ->where($menuTable . '.status', '0')
            ->whereNotNull($menuTable . '.perms')
            ->where($menuTable . '.perms', '<>', '')
            ->pluck($menuTable . '.perms')
            ->map(static fn (mixed $value): string => (string) $value)
            ->all();
    }

    /**
     * @return list<string>
     */
    public function menuColumns(): array
    {
        return [
            TableName::SYS_MENU . '.menu_id',
            TableName::SYS_MENU . '.menu_name',
            TableName::SYS_MENU . '.parent_id',
            TableName::SYS_MENU . '.order_num',
            TableName::SYS_MENU . '.path',
            TableName::SYS_MENU . '.component',
            TableName::SYS_MENU . '.query',
            TableName::SYS_MENU . '.route_name',
            TableName::SYS_MENU . '.is_frame',
            TableName::SYS_MENU . '.is_cache',
            TableName::SYS_MENU . '.menu_type',
            TableName::SYS_MENU . '.visible',
            TableName::SYS_MENU . '.status',
            TableName::SYS_MENU . '.perms',
            TableName::SYS_MENU . '.icon',
        ];
    }

    /**
     * @param iterable<\Illuminate\Database\Eloquent\Model> $rows
     *
     * @return list<SysMenu>
     */
    private function hydrateRows(iterable $rows): array
    {
        $menus = [];
        foreach ($rows as $row) {
            $menus[] = SysMenu::fromRow($row->getAttributes());
        }

        return $menus;
    }
}
