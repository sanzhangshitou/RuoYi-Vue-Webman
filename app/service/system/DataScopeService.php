<?php

declare(strict_types=1);

namespace app\service\system;

use app\constant\TableName;
use app\entity\system\LoginUser;
use app\entity\system\SysRole;
use app\model\system\SysDept as SysDeptModel;
use app\model\system\SysRoleDept as SysRoleDeptModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model-level equivalent of RuoYi @DataScope.
 */
final class DataScopeService
{
    public function applyUserScope(
        Builder $query,
        LoginUser $loginUser,
        string $permission,
        string $deptAlias = 'd',
        ?string $userAlias = TableName::SYS_USER,
    ): Builder {
        if ($loginUser->user->isAdmin()) {
            return $query;
        }

        $scope = $this->resolveScope($loginUser, $permission);
        if ($scope['all']) {
            return $query;
        }
        if (!$scope['allowed']) {
            return $query->whereRaw('1 = 0');
        }

        $customRoleIds = $scope['customRoleIds'];
        $dataScopes = $scope['dataScopes'];
        $deptId = $loginUser->deptId;
        $userId = $loginUser->userId;

        return $query->where(function (Builder $nested) use (
            $customRoleIds,
            $dataScopes,
            $deptAlias,
            $userAlias,
            $deptId,
            $userId
        ): void {
            foreach ($dataScopes as $dataScope) {
                if ($dataScope === '2' && $customRoleIds !== []) {
                    $nested->orWhereIn(
                        $deptAlias . '.dept_id',
                        SysRoleDeptModel::query()
                            ->select('dept_id')
                            ->whereIn('role_id', $customRoleIds),
                    );
                } elseif ($dataScope === '3' && $deptId !== null) {
                    $nested->orWhere($deptAlias . '.dept_id', $deptId);
                } elseif ($dataScope === '4' && $deptId !== null) {
                    $nested->orWhereIn(
                        $deptAlias . '.dept_id',
                        SysDeptModel::query()
                            ->select('dept_id')
                            ->where('dept_id', $deptId)
                            ->orWhereRaw('find_in_set(?, ancestors)', [$deptId]),
                    );
                } elseif ($dataScope === '5' && $userAlias !== null) {
                    $nested->orWhere($userAlias . '.user_id', $userId);
                } elseif ($dataScope === '5') {
                    $nested->orWhereRaw('1 = 0');
                }
            }
        });
    }

    public function applyDeptScope(
        Builder $query,
        LoginUser $loginUser,
        string $permission,
        string $deptAlias = TableName::SYS_DEPT,
    ): Builder {
        return $this->applyUserScope($query, $loginUser, $permission, $deptAlias, null);
    }

    /**
     * @return array{all: bool, allowed: bool, customRoleIds: list<int>, dataScopes: list<string>}
     */
    private function resolveScope(LoginUser $loginUser, string $permission): array
    {
        $all = false;
        $allowed = false;
        $customRoleIds = [];
        $dataScopes = [];

        foreach ($loginUser->user->roles as $role) {
            if ($role->status !== '0' || !$this->roleAllowsPermission($role, $permission)) {
                continue;
            }
            $allowed = true;
            if ($role->dataScope === '1') {
                $all = true;
                break;
            }
            if (in_array($role->dataScope, ['2', '3', '4', '5'], true)) {
                if ($role->dataScope === '2') {
                    $customRoleIds[] = $role->roleId;
                }
                $dataScopes[] = $role->dataScope;
            }
        }

        return [
            'all' => $all,
            'allowed' => $allowed && $dataScopes !== [],
            'customRoleIds' => array_values(array_unique($customRoleIds)),
            'dataScopes' => array_values(array_unique($dataScopes)),
        ];
    }

    private function roleAllowsPermission(SysRole $role, string $permission): bool
    {
        if ($permission === '') {
            return true;
        }

        return in_array('*:*:*', $role->permissions, true)
            || in_array($permission, $role->permissions, true);
    }
}
