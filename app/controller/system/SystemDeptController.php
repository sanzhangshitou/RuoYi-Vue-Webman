<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\DeptInput;
use app\entity\system\LoginUser;
use app\service\system\DeptService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemDeptController
{
    public function __construct(
        private readonly DeptService $deptService = new DeptService(),
    ) {
    }

    #[RequiresPermission('system:dept:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $depts = $this->deptService->findList($query, $loginUser, 'system:dept:list');

        return json(ApiResult::success(
            array_map(static fn ($dept): array => $dept->toArray(), $depts),
        ));
    }

    #[RequiresPermission('system:dept:list')]
    public function excludeChild(int $deptId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $depts = $this->deptService->findList([], $loginUser, 'system:dept:list');
        $depts = array_values(array_filter(
            $depts,
            static fn ($dept): bool => $dept->deptId !== $deptId
                && !in_array($deptId, array_map('intval', explode(',', $dept->ancestors)), true),
        ));

        return json(ApiResult::success(
            array_map(static fn ($dept): array => $dept->toArray(), $depts),
        ));
    }

    #[RequiresPermission('system:dept:query')]
    public function getInfo(int $deptId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->deptService->checkDataScope($loginUser, $deptId, 'system:dept:query');
        $dept = $this->deptService->findById($deptId);
        if ($dept === null) {
            throw new BusinessException('部门不存在');
        }

        return json(ApiResult::success($dept->toArray()));
    }

    #[RequiresPermission('system:dept:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->deptService->create(DeptInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dept:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->deptService->update(DeptInput::fromArray($input), $loginUser, 'system:dept:edit');

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dept:edit')]
    public function updateSort(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        $deptIds = array_map('intval', explode(',', (string) ($input['deptIds'] ?? '')));
        $orderNums = array_map('intval', explode(',', (string) ($input['orderNums'] ?? '')));
        $this->deptService->updateSort($deptIds, $orderNums);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dept:remove')]
    public function remove(int $deptId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->deptService->delete($deptId, $loginUser);

        return json(ApiResult::success());
    }
}
