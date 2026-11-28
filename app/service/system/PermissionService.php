<?php

declare(strict_types=1);

namespace app\service\system;

use app\entity\system\LoginUser;
use app\entity\system\SysRole;
use app\entity\system\SysUser;
use app\repository\system\MenuRepository;
use app\repository\system\RoleRepository;

final class PermissionService
{
    public function __construct(
        private readonly RoleRepository $roleRepository = new RoleRepository(),
        private readonly MenuRepository $menuRepository = new MenuRepository(),
    ) {
    }

    /**
     * @return array{roles: list<SysRole>, roleKeys: list<string>}
     */
    public function attachRoles(SysUser $user): array
    {
        $user->roles = $this->roleRepository->findByUserId($user->userId);

        return [
            'roles' => $user->roles,
            'roleKeys' => array_values(array_unique(array_map(
                static fn (SysRole $role): string => $role->roleKey,
                $user->roles,
            ))),
        ];
    }

    /**
     * @param list<SysRole> $roles
     *
     * @return list<string>
     */
    public function getMenuPermissions(SysUser $user, array $roles): array
    {
        if ($user->isAdmin()) {
            return ['*:*:*'];
        }

        if ($roles === []) {
            return $this->expandPermissionStrings(
                $this->menuRepository->findPermissionStringsByUserId($user->userId),
            );
        }

        $permissions = [];
        $activeRoleIds = [];
        foreach ($roles as $role) {
            if ($role->status !== '0' || $role->isAdmin()) {
                continue;
            }
            $activeRoleIds[] = $role->roleId;
            $rolePermissions = $this->expandPermissionStrings(
                $this->menuRepository->findPermissionStringsByRoleIds([$role->roleId]),
            );
            $role->permissions = $rolePermissions;
            array_push($permissions, ...$rolePermissions);
        }

        return array_values(array_unique($permissions));
    }

    public function hasPermission(LoginUser $loginUser, string $permission): bool
    {
        return in_array('*:*:*', $loginUser->permissions, true)
            || in_array($permission, $loginUser->permissions, true);
    }

    /**
     * @param list<string> $permissionStrings
     *
     * @return list<string>
     */
    private function expandPermissionStrings(array $permissionStrings): array
    {
        $permissions = [];
        foreach ($permissionStrings as $permissionString) {
            foreach (explode(',', $permissionString) as $permission) {
                $permission = trim($permission);
                if ($permission !== '') {
                    $permissions[] = $permission;
                }
            }
        }

        $permissions = array_values(array_unique($permissions));
        sort($permissions);

        return $permissions;
    }
}
