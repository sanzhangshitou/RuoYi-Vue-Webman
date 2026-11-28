<?php

declare(strict_types=1);

namespace app\repository\system;

use app\constant\TableName;
use app\entity\system\LoginUser;
use app\entity\system\SysDept;
use app\model\system\SysDept as SysDeptModel;
use app\model\system\SysRoleDept as SysRoleDeptModel;
use app\model\system\SysUser as SysUserModel;
use app\service\system\DataScopeService;

final class DeptRepository
{
    public function __construct(
        private readonly DataScopeService $dataScope = new DataScopeService(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return list<SysDept>
     */
    public function findList(
        array $filters,
        ?LoginUser $loginUser = null,
        string $permission = '',
    ): array {
        $query = SysDeptModel::query()->where('del_flag', '0');
        $deptId = (int) ($filters['deptId'] ?? 0);
        $parentId = (int) ($filters['parentId'] ?? 0);
        $deptName = trim((string) ($filters['deptName'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));

        if ($deptId > 0) {
            $query->where('dept_id', $deptId);
        }
        if ($parentId > 0) {
            $query->where('parent_id', $parentId);
        }
        if ($deptName !== '') {
            $query->where('dept_name', 'like', '%' . $deptName . '%');
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($loginUser !== null) {
            $this->dataScope->applyDeptScope($query, $loginUser, $permission);
        }

        $depts = [];
        foreach ($query->orderBy('parent_id')->orderBy('order_num')->get() as $row) {
            $depts[] = SysDept::fromRow($row->getAttributes());
        }

        return $depts;
    }

    public function findById(int $deptId): ?SysDept
    {
        $row = SysDeptModel::query()->where('dept_id', $deptId)->where('del_flag', '0')->first();
        if ($row === null) {
            return null;
        }
        $dept = SysDept::fromRow($row->getAttributes());
        if ($dept->parentId === null || $dept->parentId === 0) {
            return $dept;
        }
        $parent = SysDeptModel::query()->where('dept_id', $dept->parentId)->value('dept_name');

        return SysDept::fromRow(array_merge($row->getAttributes(), [
            'parent_name' => $parent,
        ]));
    }

    public function findByNameAndParent(string $deptName, int $parentId): ?SysDept
    {
        $row = SysDeptModel::query()
            ->where('dept_name', $deptName)
            ->where('parent_id', $parentId)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysDept::fromRow($row->getAttributes()) : null;
    }

    public function hasChildren(int $deptId): bool
    {
        return SysDeptModel::query()
            ->where('parent_id', $deptId)
            ->where('del_flag', '0')
            ->exists();
    }

    public function countUsers(int $deptId): int
    {
        return (int) SysUserModel::query()
            ->where('dept_id', $deptId)
            ->where('del_flag', '0')
            ->count();
    }

    /**
     * @return list<SysDept>
     */
    public function findDescendants(int $deptId): array
    {
        $depts = [];
        foreach (SysDeptModel::query()
                     ->whereRaw('find_in_set(?, ancestors)', [$deptId])
                     ->orderBy('parent_id')
                     ->orderBy('order_num')
                     ->get() as $row) {
            $depts[] = SysDept::fromRow($row->getAttributes());
        }

        return $depts;
    }

    public function countNormalChildren(int $deptId): int
    {
        return (int) SysDeptModel::query()
            ->where('status', '0')
            ->where('del_flag', '0')
            ->whereRaw('find_in_set(?, ancestors)', [$deptId])
            ->count();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        return (int) SysDeptModel::query()->create($data)->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $deptId, array $data): int
    {
        return SysDeptModel::query()->where('dept_id', $deptId)->update($data);
    }

    public function updateAncestors(int $deptId, string $ancestors): int
    {
        return SysDeptModel::query()->where('dept_id', $deptId)->update([
            'ancestors' => $ancestors,
        ]);
    }

    /**
     * @param list<int> $deptIds
     */
    public function updateStatusNormal(array $deptIds): int
    {
        if ($deptIds === []) {
            return 0;
        }

        return SysDeptModel::query()
            ->whereIn('dept_id', array_values(array_unique($deptIds)))
            ->update(['status' => '0']);
    }

    public function updateSort(int $deptId, int $orderNum): int
    {
        return SysDeptModel::query()->where('dept_id', $deptId)->update([
            'order_num' => $orderNum,
        ]);
    }

    public function delete(int $deptId): int
    {
        return SysDeptModel::query()->where('dept_id', $deptId)->update([
            'del_flag' => '2',
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return list<int>
     */
    public function findIdsByRoleId(int $roleId, bool $checkStrictly): array
    {
        $query = SysRoleDeptModel::query()
            ->join(TableName::SYS_DEPT . ' as d', TableName::SYS_ROLE_DEPT . '.dept_id', '=', 'd.dept_id')
            ->where(TableName::SYS_ROLE_DEPT . '.role_id', $roleId)
            ->select('d.dept_id')
            ->orderBy('d.parent_id')
            ->orderBy('d.order_num');
        if ($checkStrictly) {
            $query->whereNotIn('d.dept_id', SysRoleDeptModel::query()
                ->join(TableName::SYS_DEPT . ' as parent', TableName::SYS_ROLE_DEPT . '.dept_id', '=', 'parent.dept_id')
                ->where(TableName::SYS_ROLE_DEPT . '.role_id', $roleId)
                ->select('parent.parent_id'));
        }

        return $query->pluck('d.dept_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }
}
