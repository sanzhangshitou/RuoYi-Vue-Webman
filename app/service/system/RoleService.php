<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\PageRequest;
use app\dto\RoleInput;
use app\entity\system\LoginUser;
use app\entity\system\SysRole;
use app\model\system\SysRole as SysRoleModel;
use app\repository\system\DeptRepository;
use app\repository\system\MenuRepository;
use app\repository\system\RoleRepository;
use app\repository\system\UserRepository;
use support\exception\BusinessException;
use Throwable;

final class RoleService
{
    public function __construct(
        private readonly RoleRepository $repository = new RoleRepository(),
        private readonly DeptRepository $deptRepository = new DeptRepository(),
        private readonly MenuRepository $menuRepository = new MenuRepository(),
        private readonly UserRepository $userRepository = new UserRepository(),
        private readonly TokenService $tokenService = new TokenService(),
        private readonly PermissionService $permissionService = new PermissionService(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysRole>, total: int}
     */
    public function paginate(array $filters, PageRequest $page, LoginUser $loginUser): array
    {
        return $this->repository->paginate($filters, $page, $loginUser, 'system:role:list');
    }

    /**
     * @return list<SysRole>
     */
    public function findAll(LoginUser $loginUser, string $permission = 'system:role:query'): array
    {
        return $this->repository->findScoped([], $loginUser, $permission);
    }

    public function findById(int $roleId): ?SysRole
    {
        return $this->repository->findById($roleId);
    }

    public function checkDataScope(LoginUser $loginUser, array $roleIds, string $permission = 'system:role:edit'): void
    {
        if ($loginUser->user->isAdmin()) {
            return;
        }
        foreach ($roleIds as $roleId) {
            if ($this->repository->findScoped(['roleId' => $roleId], $loginUser, $permission) === []) {
                throw new BusinessException('没有权限访问角色数据！');
            }
        }
    }

    public function create(RoleInput $input, string $operator): SysRole
    {
        $this->validate($input);
        $this->assertUnique($input);
        $connection = (new SysRoleModel())->getConnection();
        $connection->beginTransaction();
        try {
            $roleId = $this->repository->insert([
                'role_name' => $input->roleName,
                'role_key' => $input->roleKey,
                'role_sort' => $input->roleSort,
                'data_scope' => $input->dataScope,
                'menu_check_strictly' => $input->menuCheckStrictly ? 1 : 0,
                'dept_check_strictly' => $input->deptCheckStrictly ? 1 : 0,
                'status' => $input->status,
                'del_flag' => '0',
                'remark' => $input->remark,
                'create_by' => $operator,
                'create_time' => date('Y-m-d H:i:s'),
            ]);
            $this->repository->replaceMenus($roleId, $input->menuIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $this->repository->findById($roleId)
            ?? throw new BusinessException('新增角色失败');
    }

    public function update(RoleInput $input, LoginUser $loginUser): SysRole
    {
        if ($input->roleId === null || $input->roleId <= 0) {
            throw new BusinessException('角色主键不能为空');
        }
        if (!in_array($input->dataScope, ['1', '2', '3', '4', '5'], true)) {
            throw new BusinessException('数据范围不正确');
        }
        $this->checkAllowed($input->roleId);
        $this->checkDataScope($loginUser, [$input->roleId]);
        $this->validate($input);
        $this->assertUnique($input);

        $connection = (new SysRoleModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->update($input->roleId, [
                'role_name' => $input->roleName,
                'role_key' => $input->roleKey,
                'role_sort' => $input->roleSort,
                'data_scope' => $input->dataScope,
                'menu_check_strictly' => $input->menuCheckStrictly ? 1 : 0,
                'dept_check_strictly' => $input->deptCheckStrictly ? 1 : 0,
                'status' => $input->status,
                'remark' => $input->remark,
                'update_by' => $loginUser->username,
                'update_time' => date('Y-m-d H:i:s'),
            ]);
            $this->repository->replaceMenus($input->roleId, $input->menuIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
        $this->tokenService->refreshPermissionsByRoleId(
            $input->roleId,
            $this->userRepository,
            $this->permissionService,
        );

        return $this->repository->findById($input->roleId)
            ?? throw new BusinessException('修改角色失败');
    }

    public function updateDataScope(RoleInput $input, LoginUser $loginUser): void
    {
        if ($input->roleId === null || $input->roleId <= 0) {
            throw new BusinessException('角色主键不能为空');
        }
        if (!in_array($input->dataScope, ['1', '2', '3', '4', '5'], true)) {
            throw new BusinessException('数据范围不正确');
        }
        $this->checkAllowed($input->roleId);
        $this->checkDataScope($loginUser, [$input->roleId]);
        $connection = (new SysRoleModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->update($input->roleId, [
                'data_scope' => $input->dataScope,
                'dept_check_strictly' => $input->deptCheckStrictly ? 1 : 0,
                'update_by' => $loginUser->username,
                'update_time' => date('Y-m-d H:i:s'),
            ]);
            $this->repository->replaceDepts($input->roleId, $input->deptIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
        $this->tokenService->refreshPermissionsByRoleId(
            $input->roleId,
            $this->userRepository,
            $this->permissionService,
        );
    }

    public function updateStatus(int $roleId, string $status, LoginUser $loginUser): void
    {
        $this->checkAllowed($roleId);
        $this->checkDataScope($loginUser, [$roleId]);
        if (!in_array($status, ['0', '1'], true)) {
            throw new BusinessException('角色状态不正确');
        }
        $this->repository->update($roleId, [
            'status' => $status,
            'update_by' => $loginUser->username,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
        $this->tokenService->refreshPermissionsByRoleId(
            $roleId,
            $this->userRepository,
            $this->permissionService,
        );
    }

    /**
     * @param list<int> $roleIds
     */
    public function delete(array $roleIds, LoginUser $loginUser): void
    {
        $roleIds = array_values(array_unique(array_filter($roleIds, static fn (int $id): bool => $id > 0)));
        if ($roleIds === []) {
            throw new BusinessException('角色主键不能为空');
        }
        foreach ($roleIds as $roleId) {
            $this->checkAllowed($roleId);
            $this->checkDataScope($loginUser, [$roleId], 'system:role:remove');
            $role = $this->repository->findById($roleId);
            if ($role === null) {
                throw new BusinessException('角色不存在');
            }
            if ($this->repository->countUsers($roleId) > 0) {
                throw new BusinessException(sprintf('%s已分配,不能删除', $role->roleName));
            }
        }

        $connection = (new SysRoleModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->deleteRoleMenus($roleIds);
            $this->repository->deleteRoleDepts($roleIds);
            $this->repository->deleteByIds($roleIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    public function cancelUser(int $userId, int $roleId, LoginUser $loginUser): void
    {
        $this->checkAllowed($roleId);
        $this->checkDataScope($loginUser, [$roleId]);
        $this->repository->deleteUserRole($userId, $roleId);
        $this->tokenService->refreshPermissionsByRoleId(
            $roleId,
            $this->userRepository,
            $this->permissionService,
        );
    }

    /**
     * @param list<int> $userIds
     */
    public function cancelUsers(int $roleId, array $userIds, LoginUser $loginUser): void
    {
        $this->checkAllowed($roleId);
        $this->checkDataScope($loginUser, [$roleId]);
        $this->repository->deleteUserRoles($roleId, $userIds);
        $this->tokenService->refreshPermissionsByRoleId(
            $roleId,
            $this->userRepository,
            $this->permissionService,
        );
    }

    /**
     * @param list<int> $userIds
     */
    public function selectUsers(int $roleId, array $userIds, LoginUser $loginUser): void
    {
        $this->checkAllowed($roleId);
        $this->checkDataScope($loginUser, [$roleId]);
        $this->repository->insertUserRoles($roleId, $userIds);
        $this->tokenService->refreshPermissionsByUserIds(
            $userIds,
            $this->userRepository,
            $this->permissionService,
        );
    }

    /**
     * @return list<int>
     */
    public function findDeptIds(int $roleId): array
    {
        $role = $this->repository->findById($roleId);
        if ($role === null) {
            throw new BusinessException('角色不存在');
        }

        return $this->deptRepository->findIdsByRoleId($roleId, $role->deptCheckStrictly);
    }

    /**
     * @return list<int>
     */
    public function findMenuIds(int $roleId): array
    {
        $role = $this->repository->findById($roleId);
        if ($role === null) {
            throw new BusinessException('角色不存在');
        }

        return $this->menuRepository->findIdsByRoleId($roleId, $role->menuCheckStrictly);
    }

    private function checkAllowed(int $roleId): void
    {
        if ($roleId <= 0) {
            throw new BusinessException('角色主键不能为空');
        }
        if ($roleId === 1) {
            throw new BusinessException('不允许操作超级管理员角色');
        }
    }

    private function validate(RoleInput $input): void
    {
        if ($input->roleName === '') {
            throw new BusinessException('角色名称不能为空');
        }
        if (mb_strlen($input->roleName) > 30) {
            throw new BusinessException('角色名称长度不能超过30个字符');
        }
        if ($input->roleKey === '') {
            throw new BusinessException('权限字符不能为空');
        }
        if (mb_strlen($input->roleKey) > 100) {
            throw new BusinessException('权限字符长度不能超过100个字符');
        }
        if ($input->roleSort < 0) {
            throw new BusinessException('显示顺序不能小于0');
        }
        if (!in_array($input->dataScope, ['1', '2', '3', '4', '5'], true)) {
            throw new BusinessException('数据范围不正确');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('角色状态不正确');
        }
    }

    private function assertUnique(RoleInput $input): void
    {
        $sameName = $this->repository->findByName($input->roleName);
        if ($sameName !== null && $sameName->roleId !== $input->roleId) {
            throw new BusinessException('角色名称已存在');
        }
        $sameKey = $this->repository->findByKey($input->roleKey);
        if ($sameKey !== null && $sameKey->roleId !== $input->roleId) {
            throw new BusinessException('角色权限已存在');
        }
    }
}
