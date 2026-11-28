<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\dto\RoleInput;
use app\entity\system\LoginUser;
use app\service\system\DeptService;
use app\service\system\RoleService;
use app\service\system\UserService;
use app\support\RequestInput;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemRoleController
{
    public function __construct(
        private readonly RoleService $roleService = new RoleService(),
        private readonly DeptService $deptService = new DeptService(),
        private readonly UserService $userService = new UserService(),
    ) {
    }

    #[RequiresPermission('system:role:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $result = $this->roleService->paginate($query, PageRequest::fromQuery($query), $loginUser);

        return json(ApiResult::table(
            array_map(static fn ($role): array => $role->toArray(), $result['rows']),
            $result['total'],
        ));
    }

    #[RequiresPermission('system:role:query')]
    public function getInfo(int $roleId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->checkDataScope($loginUser, [$roleId], 'system:role:query');
        $role = $this->roleService->findById($roleId);
        if ($role === null) {
            throw new BusinessException('角色不存在');
        }

        return json(ApiResult::success($role->toArray()));
    }

    #[RequiresPermission('system:role:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->create(RoleInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->update(RoleInput::fromArray($input), $loginUser);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:edit')]
    public function dataScope(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->updateDataScope(RoleInput::fromArray($input), $loginUser);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:edit')]
    public function changeStatus(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->updateStatus(
            (int) ($input['roleId'] ?? 0),
            (string) ($input['status'] ?? ''),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:remove')]
    public function remove(string $roleIds, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->delete(
            array_map('intval', explode(',', $roleIds)),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:query')]
    public function optionSelect(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::success(
            array_map(
                static fn ($role): array => $role->toArray(),
                $this->roleService->findAll($loginUser),
            ),
        ));
    }

    #[RequiresPermission('system:role:list')]
    public function allocatedList(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $result = $this->userService->paginateAllocated($query, PageRequest::fromQuery($query), $loginUser);

        return json(ApiResult::table(
            array_map(static fn ($user): array => $user->toArray(), $result['rows']),
            $result['total'],
        ));
    }

    #[RequiresPermission('system:role:list')]
    public function unallocatedList(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $result = $this->userService->paginateUnallocated($query, PageRequest::fromQuery($query), $loginUser);

        return json(ApiResult::table(
            array_map(static fn ($user): array => $user->toArray(), $result['rows']),
            $result['total'],
        ));
    }

    #[RequiresPermission('system:role:edit')]
    public function cancel(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->cancelUser(
            (int) RequestInput::value($request, 'userId', 0),
            (int) RequestInput::value($request, 'roleId', 0),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:edit')]
    public function cancelAll(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->cancelUsers(
            (int) RequestInput::value($request, 'roleId', 0),
            RequestInput::intList(RequestInput::value($request, 'userIds', [])),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:edit')]
    public function selectAll(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->roleService->selectUsers(
            (int) RequestInput::value($request, 'roleId', 0),
            RequestInput::intList(RequestInput::value($request, 'userIds', [])),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:role:query')]
    public function deptTree(int $roleId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::successWith([
            'checkedKeys' => $this->roleService->findDeptIds($roleId),
            'depts' => $this->deptService->findTreeSelect([], $loginUser, 'system:role:query'),
        ]));
    }

}
