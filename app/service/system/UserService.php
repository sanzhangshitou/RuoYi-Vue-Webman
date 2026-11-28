<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\PageRequest;
use app\dto\UserInput;
use app\entity\system\LoginUser;
use app\entity\system\SysRole;
use app\entity\system\SysUser;
use app\model\system\SysUser as SysUserModel;
use app\repository\system\DeptRepository;
use app\repository\system\PostRepository;
use app\repository\system\RoleRepository;
use app\repository\system\UserRepository;
use support\exception\BusinessException;
use Throwable;

final class UserService
{
    public function __construct(
        private readonly UserRepository $repository = new UserRepository(),
        private readonly RoleRepository $roleRepository = new RoleRepository(),
        private readonly DeptRepository $deptRepository = new DeptRepository(),
        private readonly PostRepository $postRepository = new PostRepository(),
        private readonly RoleService $roleService = new RoleService(),
        private readonly DeptService $deptService = new DeptService(),
        private readonly ConfigService $configService = new ConfigService(),
        private readonly TokenService $tokenService = new TokenService(),
        private readonly PermissionService $permissionService = new PermissionService(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    public function paginate(array $filters, PageRequest $page, LoginUser $loginUser): array
    {
        return $this->repository->paginate($filters, $page, $loginUser, 'system:user:list');
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    public function paginateAllocated(array $filters, PageRequest $page, LoginUser $loginUser): array
    {
        return $this->repository->paginateAllocated($filters, $page, $loginUser);
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    public function paginateUnallocated(array $filters, PageRequest $page, LoginUser $loginUser): array
    {
        return $this->repository->paginateUnallocated($filters, $page, $loginUser);
    }

    public function findById(int $userId): ?SysUser
    {
        $user = $this->repository->findById($userId);
        if ($user !== null) {
            $user->roles = $this->roleRepository->findByUserId($userId);
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormData(?int $userId, LoginUser $loginUser): array
    {
        $result = [];
        $roleIds = [];
        $postIds = [];
        if ($userId !== null && $userId > 0) {
            $this->checkDataScope($loginUser, $userId, 'system:user:query');
            $user = $this->findById($userId);
            if ($user === null) {
                throw new BusinessException('用户不存在');
            }
            $result['data'] = $user->toArray();
            $roleIds = array_map(static fn (SysRole $role): int => $role->roleId, $user->roles);
            $postIds = $this->repository->findPostIds($userId);
        }

        $roles = $this->roleService->findAll($loginUser, 'system:user:query');
        $result['roles'] = array_values(array_map(
            static fn (SysRole $role): array => $role->toArray(),
            $userId !== null && $userId === 1
                ? $roles
                : array_filter($roles, static fn (SysRole $role): bool => $role->roleId !== 1),
        ));
        $result['posts'] = array_map(
            static fn ($post): array => $post->toArray(),
            $this->postRepository->findAll(),
        );
        $result['postIds'] = $postIds;
        $result['roleIds'] = $roleIds;

        return $result;
    }

    public function create(UserInput $input, LoginUser $loginUser): SysUser
    {
        $this->validate($input, true);
        $this->checkDeptAndRoleScopes($input, $loginUser);
        $this->assertUnique($input);

        $connection = (new SysUserModel())->getConnection();
        $connection->beginTransaction();
        try {
            $userId = $this->repository->insert([
                'dept_id' => $input->deptId,
                'user_name' => $input->userName,
                'nick_name' => $input->nickName,
                'user_type' => '00',
                'email' => $input->email,
                'phonenumber' => $input->phonenumber,
                'sex' => $input->sex,
                'avatar' => '',
                'password' => password_hash($input->password, PASSWORD_BCRYPT),
                'status' => $input->status,
                'del_flag' => '0',
                'create_by' => $loginUser->username,
                'create_time' => date('Y-m-d H:i:s'),
                'remark' => $input->remark,
            ]);
            $this->repository->replaceRoles($userId, $input->roleIds);
            $this->repository->replacePosts($userId, $input->postIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
        return $this->findById($userId) ?? throw new BusinessException('新增用户失败');
    }

    public function update(UserInput $input, LoginUser $loginUser): SysUser
    {
        if ($input->userId === null || $input->userId <= 0) {
            throw new BusinessException('用户主键不能为空');
        }
        $this->checkAllowed($input->userId);
        $this->checkDataScope($loginUser, $input->userId, 'system:user:edit');
        $this->validate($input, false);
        $this->checkDeptAndRoleScopes($input, $loginUser);
        $this->assertUnique($input);

        $connection = (new SysUserModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->update($input->userId, [
                'dept_id' => $input->deptId,
                'user_name' => $input->userName,
                'nick_name' => $input->nickName,
                'email' => $input->email,
                'phonenumber' => $input->phonenumber,
                'sex' => $input->sex,
                'status' => $input->status,
                'remark' => $input->remark,
                'update_by' => $loginUser->username,
                'update_time' => date('Y-m-d H:i:s'),
            ]);
            $this->repository->replaceRoles($input->userId, $input->roleIds);
            $this->repository->replacePosts($input->userId, $input->postIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
        $this->tokenService->refreshPermissionsByUserIds(
            [$input->userId],
            $this->repository,
            $this->permissionService,
        );

        return $this->findById($input->userId) ?? throw new BusinessException('修改用户失败');
    }

    /**
     * @param list<int> $userIds
     */
    public function delete(array $userIds, LoginUser $loginUser): void
    {
        $userIds = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));
        if ($userIds === []) {
            throw new BusinessException('用户主键不能为空');
        }
        if (in_array($loginUser->userId, $userIds, true)) {
            throw new BusinessException('当前用户不能删除');
        }
        foreach ($userIds as $userId) {
            $this->checkAllowed($userId);
            $this->checkDataScope($loginUser, $userId, 'system:user:remove');
        }

        $connection = (new SysUserModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->deleteRelations($userIds);
            $this->repository->softDelete($userIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
        $this->tokenService->refreshPermissionsByUserIds(
            $userIds,
            $this->repository,
            $this->permissionService,
        );
    }

    public function resetPassword(int $userId, string $password, LoginUser $loginUser): void
    {
        $this->checkAllowed($userId);
        $this->checkDataScope($loginUser, $userId, 'system:user:resetPwd');
        $this->validatePassword($password);
        $this->repository->update($userId, [
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'pwd_update_date' => date('Y-m-d H:i:s'),
            'update_by' => $loginUser->username,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    public function changeStatus(int $userId, string $status, LoginUser $loginUser): void
    {
        $this->checkAllowed($userId);
        $this->checkDataScope($loginUser, $userId, 'system:user:edit');
        if (!in_array($status, ['0', '1'], true)) {
            throw new BusinessException('用户状态不正确');
        }
        $this->repository->update($userId, [
            'status' => $status,
            'update_by' => $loginUser->username,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
        $this->tokenService->refreshPermissionsByUserIds(
            [$userId],
            $this->repository,
            $this->permissionService,
        );
    }

    /**
     * @param list<int> $roleIds
     */
    public function authorizeRoles(int $userId, array $roleIds, LoginUser $loginUser): void
    {
        $this->checkDataScope($loginUser, $userId, 'system:user:edit');
        $this->roleService->checkDataScope($loginUser, $roleIds, 'system:user:edit');
        $this->repository->replaceRoles($userId, $roleIds);
        $this->tokenService->refreshPermissionsByUserIds(
            [$userId],
            $this->repository,
            $this->permissionService,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getAuthorizationData(int $userId, LoginUser $loginUser): array
    {
        $this->checkDataScope($loginUser, $userId, 'system:user:query');
        $user = $this->findById($userId);
        if ($user === null) {
            throw new BusinessException('用户不存在');
        }
        $userRoleIds = array_map(static fn (SysRole $role): int => $role->roleId, $user->roles);
        $roles = array_values(array_map(
            static fn (SysRole $role): array => array_merge($role->toArray(), [
                'flag' => in_array($role->roleId, $userRoleIds, true),
            ]),
            array_filter(
                $this->roleService->findAll($loginUser, 'system:user:query'),
                static fn (SysRole $role): bool => $userId === 1 || $role->roleId !== 1,
            ),
        ));

        return ['user' => $user->toArray(), 'roles' => $roles];
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfile(LoginUser $loginUser): array
    {
        $user = $this->findById($loginUser->userId);
        if ($user === null) {
            throw new BusinessException('用户不存在');
        }

        return [
            'data' => $user->toArray(),
            'roleGroup' => implode(',', $this->repository->findRoleGroup($user->userName)),
            'postGroup' => implode(',', $this->repository->findPostGroup($user->userName)),
        ];
    }

    public function updateProfile(UserInput $input, LoginUser $loginUser): SysUser
    {
        $userId = $loginUser->userId;
        $this->assertUniqueContact($input, $userId);
        $this->validate($input, false, false);
        $this->repository->update($userId, [
            'nick_name' => $input->nickName,
            'email' => $input->email,
            'phonenumber' => $input->phonenumber,
            'sex' => $input->sex,
            'update_by' => $loginUser->username,
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        return $this->findById($userId) ?? throw new BusinessException('修改个人信息异常');
    }

    public function changeOwnPassword(string $oldPassword, string $newPassword, LoginUser $loginUser): void
    {
        $user = $this->repository->findById($loginUser->userId);
        if ($user === null || !password_verify($oldPassword, $user->password)) {
            throw new BusinessException('修改密码失败，旧密码错误');
        }
        if (password_verify($newPassword, $user->password)) {
            throw new BusinessException('新密码不能与旧密码相同');
        }
        $this->validatePassword($newPassword);
        $this->repository->update($loginUser->userId, [
            'password' => password_hash($newPassword, PASSWORD_BCRYPT),
            'pwd_update_date' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    public function updateAvatar(int $userId, string $avatar): void
    {
        $this->repository->update($userId, [
            'avatar' => $avatar,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    private function checkAllowed(int $userId): void
    {
        if ($userId === 1) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
    }

    private function checkDataScope(LoginUser $loginUser, int $userId, string $permission): void
    {
        if ($loginUser->user->isAdmin()) {
            return;
        }
        $result = $this->repository->paginate(
            ['userId' => $userId],
            new PageRequest(1, 1),
            $loginUser,
            $permission,
        );
        if ($result['rows'] === []) {
            throw new BusinessException('没有权限访问用户数据！');
        }
    }

    private function checkDeptAndRoleScopes(UserInput $input, LoginUser $loginUser): void
    {
        if ($input->deptId !== null && $input->deptId > 0) {
            $this->deptService->checkDataScope($loginUser, $input->deptId, 'system:user:list');
        }
        $this->roleService->checkDataScope($loginUser, $input->roleIds, 'system:user:edit');
    }

    private function validate(UserInput $input, bool $requirePassword, bool $requireUserName = true): void
    {
        if ($requireUserName && $input->userName === '') {
            throw new BusinessException('用户账号不能为空');
        }
        if (mb_strlen($input->userName) > 30) {
            throw new BusinessException('用户账号长度不能超过30个字符');
        }
        if ($input->nickName === '' || mb_strlen($input->nickName) > 30) {
            throw new BusinessException('用户昵称不能为空且不能超过30个字符');
        }
        if ($input->email !== '' && !filter_var($input->email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessException('邮箱格式不正确');
        }
        if (mb_strlen($input->email) > 50) {
            throw new BusinessException('邮箱长度不能超过50个字符');
        }
        if (mb_strlen($input->phonenumber) > 11) {
            throw new BusinessException('手机号码长度不能超过11个字符');
        }
        if (!in_array($input->sex, ['0', '1', '2'], true)) {
            throw new BusinessException('用户性别不正确');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('用户状态不正确');
        }
        if ($requirePassword) {
            $this->validatePassword($input->password);
        }
    }

    private function validatePassword(string $password): void
    {
        if (mb_strlen($password) < 5 || mb_strlen($password) > 20) {
            throw new BusinessException('用户密码长度必须介于5和20之间');
        }
    }

    private function assertUnique(UserInput $input): void
    {
        $sameName = $this->repository->findByName($input->userName);
        if ($sameName !== null && $sameName->userId !== $input->userId) {
            throw new BusinessException('登录账号已存在');
        }
        $this->assertUniqueContact($input, $input->userId);
    }

    private function assertUniqueContact(UserInput $input, ?int $userId): void
    {
        if ($input->phonenumber !== '') {
            $samePhone = $this->repository->findByPhone($input->phonenumber);
            if ($samePhone !== null && $samePhone->userId !== $userId) {
                throw new BusinessException('手机号码已存在');
            }
        }
        if ($input->email !== '') {
            $sameEmail = $this->repository->findByEmail($input->email);
            if ($sameEmail !== null && $sameEmail->userId !== $userId) {
                throw new BusinessException('邮箱账号已存在');
            }
        }
    }
}
