<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\MenuInput;
use app\entity\system\LoginUser;
use app\service\system\MenuService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemMenuController
{
    public function __construct(
        private readonly MenuService $menuService = new MenuService(),
    ) {
    }

    #[RequiresPermission('system:menu:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $menus = $this->menuService->findList($query, $loginUser->userId, $loginUser->user->isAdmin());

        return json(ApiResult::success(
            array_map(static fn ($menu): array => $menu->toArray(), $menus),
        ));
    }

    #[RequiresPermission('system:menu:query')]
    public function getInfo(int $menuId): Response
    {
        $menu = $this->menuService->findById($menuId);
        if ($menu === null) {
            throw new BusinessException('菜单不存在');
        }

        return json(ApiResult::success($menu->toArray()));
    }

    public function treeSelect(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $menus = $this->menuService->findList($query, $loginUser->userId, $loginUser->user->isAdmin());

        return json(ApiResult::success($this->menuService->buildTreeSelect($menus)));
    }

    public function roleMenuTreeSelect(int $roleId, Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $menus = $this->menuService->findList([], $loginUser->userId, $loginUser->user->isAdmin());

        return json(ApiResult::successWith([
            'checkedKeys' => $this->menuService->findMenuIdsByRoleId($roleId),
            'menus' => $this->menuService->buildTreeSelect($menus),
        ]));
    }

    #[RequiresPermission('system:menu:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->menuService->create(MenuInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:menu:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->menuService->update(MenuInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:menu:edit')]
    public function updateSort(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        $menuIds = array_map('intval', explode(',', (string) ($input['menuIds'] ?? '')));
        $orderNums = array_map('intval', explode(',', (string) ($input['orderNums'] ?? '')));
        $this->menuService->updateSort($menuIds, $orderNums);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:menu:remove')]
    public function remove(int $menuId): Response
    {
        $this->menuService->delete($menuId);

        return json(ApiResult::success());
    }
}
