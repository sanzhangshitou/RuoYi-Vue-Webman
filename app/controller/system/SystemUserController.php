<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\dto\UserInput;
use app\entity\system\LoginUser;
use app\service\system\DeptService;
use app\service\system\UserService;
use app\support\RequestInput;
use support\Request;
use support\Response;

final class SystemUserController
{
    public function __construct(
        private readonly UserService $userService = new UserService(),
        private readonly DeptService $deptService = new DeptService(),
    ) {
    }

    #[RequiresPermission('system:user:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $result = $this->userService->paginate($query, PageRequest::fromQuery($query), $loginUser);

        return json(ApiResult::table(
            array_map(static fn ($user): array => $user->toArray(), $result['rows']),
            $result['total'],
        ));
    }

    #[RequiresPermission('system:user:query')]
    public function getInfo(Request $request, ?int $userId = null): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::successWith(
            $this->userService->getFormData($userId, $loginUser),
        ));
    }

    #[RequiresPermission('system:user:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->userService->create(UserInput::fromArray($input), $loginUser);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:user:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->userService->update(UserInput::fromArray($input), $loginUser);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:user:remove')]
    public function remove(string $userIds, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->userService->delete(
            array_map('intval', explode(',', $userIds)),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:user:resetPwd')]
    public function resetPassword(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->userService->resetPassword(
            (int) ($input['userId'] ?? 0),
            (string) ($input['password'] ?? ''),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:user:edit')]
    public function changeStatus(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->userService->changeStatus(
            (int) ($input['userId'] ?? 0),
            (string) ($input['status'] ?? ''),
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:user:query')]
    public function authRole(int $userId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::successWith(
            $this->userService->getAuthorizationData($userId, $loginUser),
        ));
    }

    #[RequiresPermission('system:user:edit')]
    public function authorizeRole(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $roleIds = RequestInput::intList(RequestInput::value($request, 'roleIds', []));
        $this->userService->authorizeRoles(
            (int) RequestInput::value($request, 'userId', 0),
            $roleIds,
            $loginUser,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:user:list')]
    public function deptTree(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::success(
            $this->deptService->findTreeSelect($query, $loginUser, 'system:user:list'),
        ));
    }
}
