<?php

declare(strict_types=1);

namespace app\repository\system;

use app\constant\TableName;
use app\dto\PageRequest;
use app\entity\system\LoginUser;
use app\entity\system\SysRole;
use app\model\system\SysRole as SysRoleModel;
use app\model\system\SysRoleDept as SysRoleDeptModel;
use app\model\system\SysRoleMenu as SysRoleMenuModel;
use app\model\system\SysUserRole as SysUserRoleModel;
use app\service\system\DataScopeService;

final class RoleRepository
{
    public function __construct(
        private readonly DataScopeService $dataScope = new DataScopeService(),
    ) {
    }

    public function findById(int $roleId): ?SysRole
    {
        $row = SysRoleModel::query()
            ->where('role_id', $roleId)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysRole::fromRow($row->getAttributes()) : null;
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysRole>, total: int}
     */
    public function paginate(
        array $filters,
        PageRequest $page,
        LoginUser $loginUser,
        string $permission,
    ): array {
        $countQuery = $this->scopedQuery($filters, $loginUser, $permission);
        $total = (int) $countQuery->distinct()->count(TableName::SYS_ROLE . '.role_id');
        $query = $this->scopedQuery($filters, $loginUser, $permission)
            ->select($this->roleColumns())
            ->orderBy(TableName::SYS_ROLE . '.role_sort')
            ->forPage($page->pageNum, $page->pageSize);

        return [
            'rows' => $this->hydrateRows($query->get()),
            'total' => $total,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return list<SysRole>
     */
    public function findScoped(
        array $filters,
        LoginUser $loginUser,
        string $permission,
    ): array {
        return $this->hydrateRows(
            $this->scopedQuery($filters, $loginUser, $permission)
                ->select($this->roleColumns())
                ->orderBy(TableName::SYS_ROLE . '.role_sort')
                ->get(),
        );
    }

    public function findByName(string $roleName): ?SysRole
    {
        $row = SysRoleModel::query()
            ->where('role_name', $roleName)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysRole::fromRow($row->getAttributes()) : null;
    }

    public function findByKey(string $roleKey): ?SysRole
    {
        $row = SysRoleModel::query()
            ->where('role_key', $roleKey)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysRole::fromRow($row->getAttributes()) : null;
    }

    public function countUsers(int $roleId): int
    {
        return (int) SysUserRoleModel::query()->where('role_id', $roleId)->count();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        return (int) SysRoleModel::query()->create($data)->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $roleId, array $data): int
    {
        return SysRoleModel::query()->where('role_id', $roleId)->update($data);
    }

    /**
     * @param list<int> $roleIds
     */
    public function deleteByIds(array $roleIds): int
    {
        if ($roleIds === []) {
            return 0;
        }

        return SysRoleModel::query()->whereIn('role_id', $roleIds)->update([
            'del_flag' => '2',
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param list<int> $menuIds
     */
    public function replaceMenus(int $roleId, array $menuIds): void
    {
        SysRoleMenuModel::query()->where('role_id', $roleId)->delete();
        if ($menuIds === []) {
            return;
        }
        SysRoleMenuModel::query()->insert(array_map(
            static fn (int $menuId): array => ['role_id' => $roleId, 'menu_id' => $menuId],
            array_values(array_unique($menuIds)),
        ));
    }

    /**
     * @param list<int> $deptIds
     */
    public function replaceDepts(int $roleId, array $deptIds): void
    {
        SysRoleDeptModel::query()->where('role_id', $roleId)->delete();
        if ($deptIds === []) {
            return;
        }
        SysRoleDeptModel::query()->insert(array_map(
            static fn (int $deptId): array => ['role_id' => $roleId, 'dept_id' => $deptId],
            array_values(array_unique($deptIds)),
        ));
    }

    /**
     * @param list<int> $roleIds
     */
    public function deleteRoleMenus(array $roleIds): void
    {
        if ($roleIds !== []) {
            SysRoleMenuModel::query()->whereIn('role_id', $roleIds)->delete();
        }
    }

    /**
     * @param list<int> $roleIds
     */
    public function deleteRoleDepts(array $roleIds): void
    {
        if ($roleIds !== []) {
            SysRoleDeptModel::query()->whereIn('role_id', $roleIds)->delete();
        }
    }

    public function deleteUserRole(int $userId, int $roleId): int
    {
        return SysUserRoleModel::query()
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->delete();
    }

    /**
     * @param list<int> $userIds
     */
    public function deleteUserRoles(int $roleId, array $userIds): int
    {
        if ($userIds === []) {
            return 0;
        }

        return SysUserRoleModel::query()
            ->where('role_id', $roleId)
            ->whereIn('user_id', $userIds)
            ->delete();
    }

    /**
     * @param list<int> $userIds
     */
    public function insertUserRoles(int $roleId, array $userIds): void
    {
        if ($userIds === []) {
            return;
        }
        SysUserRoleModel::query()->insertOrIgnore(array_map(
            static fn (int $userId): array => ['user_id' => $userId, 'role_id' => $roleId],
            array_values(array_unique($userIds)),
        ));
    }

    /**
     * @return list<int>
     */
    public function findRoleIdsByUserId(int $userId): array
    {
        return SysUserRoleModel::query()
            ->where('user_id', $userId)
            ->pluck('role_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function scopedQuery(array $filters, LoginUser $loginUser, string $permission)
    {
        $roleTable = TableName::SYS_ROLE;
        $query = SysRoleModel::query()
            ->distinct()
            ->leftJoin(TableName::SYS_USER_ROLE . ' as ur', $roleTable . '.role_id', '=', 'ur.role_id')
            ->leftJoin(TableName::SYS_USER . ' as u', 'ur.user_id', '=', 'u.user_id')
            ->leftJoin(TableName::SYS_DEPT . ' as d', 'u.dept_id', '=', 'd.dept_id')
            ->where($roleTable . '.del_flag', '0');

        $roleId = (int) ($filters['roleId'] ?? 0);
        $roleName = trim((string) ($filters['roleName'] ?? ''));
        $roleKey = trim((string) ($filters['roleKey'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        if ($roleId > 0) {
            $query->where($roleTable . '.role_id', $roleId);
        }
        if ($roleName !== '') {
            $query->where($roleTable . '.role_name', 'like', '%' . $roleName . '%');
        }
        if ($roleKey !== '') {
            $query->where($roleTable . '.role_key', 'like', '%' . $roleKey . '%');
        }
        if ($status !== '') {
            $query->where($roleTable . '.status', $status);
        }
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $beginTime = trim((string) ($params['beginTime'] ?? ''));
        $endTime = trim((string) ($params['endTime'] ?? ''));
        if ($beginTime !== '') {
            $query->where($roleTable . '.create_time', '>=', substr($beginTime, 0, 10) . ' 00:00:00');
        }
        if ($endTime !== '') {
            $query->where($roleTable . '.create_time', '<=', substr($endTime, 0, 10) . ' 23:59:59');
        }

        return $this->dataScope->applyUserScope(
            $query,
            $loginUser,
            $permission,
            'd',
            'u',
        );
    }

    /**
     * @return list<string>
     */
    private function roleColumns(): array
    {
        return [
            TableName::SYS_ROLE . '.role_id',
            TableName::SYS_ROLE . '.role_name',
            TableName::SYS_ROLE . '.role_key',
            TableName::SYS_ROLE . '.role_sort',
            TableName::SYS_ROLE . '.data_scope',
            TableName::SYS_ROLE . '.menu_check_strictly',
            TableName::SYS_ROLE . '.dept_check_strictly',
            TableName::SYS_ROLE . '.status',
            TableName::SYS_ROLE . '.del_flag',
            TableName::SYS_ROLE . '.create_by',
            TableName::SYS_ROLE . '.create_time',
            TableName::SYS_ROLE . '.update_by',
            TableName::SYS_ROLE . '.update_time',
            TableName::SYS_ROLE . '.remark',
        ];
    }

    /**
     * @param iterable<\Illuminate\Database\Eloquent\Model> $rows
     *
     * @return list<SysRole>
     */
    private function hydrateRows(iterable $rows): array
    {
        $roles = [];
        foreach ($rows as $row) {
            $roles[] = SysRole::fromRow($row->getAttributes());
        }

        return $roles;
    }

    /**
     * @return list<SysRole>
     */
    public function findByUserId(int $userId): array
    {
        $roleTable = TableName::SYS_ROLE;
        $rows = SysRoleModel::query()
            ->join(TableName::SYS_USER_ROLE . ' as ur', $roleTable . '.role_id', '=', 'ur.role_id')
            ->where('ur.user_id', $userId)
            ->where($roleTable . '.del_flag', '0')
            ->select([
                $roleTable . '.role_id',
                $roleTable . '.role_name',
                $roleTable . '.role_key',
                $roleTable . '.role_sort',
                $roleTable . '.data_scope',
                $roleTable . '.menu_check_strictly',
                $roleTable . '.dept_check_strictly',
                $roleTable . '.status',
                $roleTable . '.del_flag',
            ])
            ->orderBy($roleTable . '.role_sort')
            ->get();

        $roles = [];
        foreach ($rows as $row) {
            $roles[] = SysRole::fromRow($row->getAttributes());
        }

        return $roles;
    }
}
