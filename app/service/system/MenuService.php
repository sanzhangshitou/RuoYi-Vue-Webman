<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\MenuInput;
use app\entity\system\SysMenu;
use app\entity\system\SysUser;
use app\repository\system\MenuRepository;
use app\repository\system\RoleRepository;
use support\exception\BusinessException;
use Throwable;

final class MenuService
{
    public function __construct(
        private readonly MenuRepository $repository = new MenuRepository(),
        private readonly RoleRepository $roleRepository = new RoleRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return list<SysMenu>
     */
    public function findList(array $filters, int $userId, bool $isAdmin): array
    {
        return $this->repository->findList($filters, $isAdmin ? null : $userId);
    }

    public function findById(int $menuId): ?SysMenu
    {
        return $this->repository->findById($menuId);
    }

    public function create(MenuInput $input, string $operator): SysMenu
    {
        $this->validate($input);
        $this->assertUnique($input);
        $this->assertRouteUnique($input);
        $menuId = $this->repository->insert([
            'menu_name' => $input->menuName,
            'parent_id' => $input->parentId,
            'order_num' => $input->orderNum,
            'path' => $input->path,
            'component' => $input->component,
            'query' => $input->query,
            'route_name' => $input->routeName,
            'is_frame' => $input->isFrame,
            'is_cache' => $input->isCache,
            'menu_type' => $input->menuType,
            'visible' => $input->visible,
            'status' => $input->status,
            'perms' => $input->perms,
            'icon' => $input->icon,
            'remark' => $input->remark,
            'create_by' => $operator,
            'create_time' => date('Y-m-d H:i:s'),
        ]);
        $menu = $this->repository->findById($menuId);
        if ($menu === null) {
            throw new BusinessException('新增菜单失败');
        }

        return $menu;
    }

    public function update(MenuInput $input, string $operator): SysMenu
    {
        if ($input->menuId === null || $input->menuId <= 0) {
            throw new BusinessException('菜单主键不能为空');
        }
        $existing = $this->repository->findById($input->menuId);
        if ($existing === null) {
            throw new BusinessException('菜单不存在');
        }
        $this->validate($input);
        $this->assertUnique($input);
        if ($this->checkParentCycle($input)) {
            throw new BusinessException('上级菜单不能选择自己或自己的子菜单');
        }
        $this->assertRouteUnique($input);

        $this->repository->update($input->menuId, [
            'menu_name' => $input->menuName,
            'parent_id' => $input->parentId,
            'order_num' => $input->orderNum,
            'path' => $input->path,
            'component' => $input->component,
            'query' => $input->query,
            'route_name' => $input->routeName,
            'is_frame' => $input->isFrame,
            'is_cache' => $input->isCache,
            'menu_type' => $input->menuType,
            'visible' => $input->visible,
            'status' => $input->status,
            'perms' => $input->perms,
            'icon' => $input->icon,
            'remark' => $input->remark,
            'update_by' => $operator,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
        $menu = $this->repository->findById($input->menuId);
        if ($menu === null) {
            throw new BusinessException('修改菜单失败');
        }

        return $menu;
    }

    /**
     * @param list<int> $menuIds
     * @param list<int> $orderNums
     */
    public function updateSort(array $menuIds, array $orderNums): void
    {
        if ($menuIds === [] || count($menuIds) !== count($orderNums)) {
            throw new BusinessException('排序参数不正确');
        }

        $connection = (new \app\model\system\SysMenu())->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($menuIds as $index => $menuId) {
                $this->repository->updateSort($menuId, $orderNums[$index]);
            }
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw new BusinessException('保存排序异常，请联系管理员');
        }
    }

    public function delete(int $menuId): void
    {
        if ($this->repository->hasChildren($menuId)) {
            throw new BusinessException('存在子菜单,不允许删除');
        }
        if ($this->repository->existsRoleMenu($menuId)) {
            throw new BusinessException('菜单已分配,不允许删除');
        }
        $this->repository->delete($menuId);
    }

    /**
     * @return list<int>
     */
    public function findMenuIdsByRoleId(int $roleId): array
    {
        $role = $this->roleRepository->findById($roleId);
        if ($role === null) {
            throw new BusinessException('角色不存在');
        }

        return $this->repository->findIdsByRoleId($roleId, $role->menuCheckStrictly);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRouters(SysUser $user): array
    {
        $menus = $user->isAdmin()
            ? $this->repository->findAllRouterMenus()
            : $this->repository->findRouterMenusByUserId($user->userId);

        $tree = $this->buildTree($menus, 0);

        return $this->buildRouters($tree);
    }

    /**
     * @param list<SysMenu> $menus
     *
     * @return list<SysMenu>
     */
    public function buildTree(array $menus, int $parentId = 0): array
    {
        $result = [];
        foreach ($menus as $menu) {
            if ($menu->parentId !== $parentId) {
                continue;
            }
            $menu->children = $this->buildTree($menus, $menu->menuId);
            $result[] = $menu;
        }

        return $result;
    }

    /**
     * @param list<SysMenu> $menus
     *
     * @return list<array<string, mixed>>
     */
    public function buildTreeSelect(array $menus): array
    {
        $tree = $this->buildMenuTree($menus);

        return array_map(fn (SysMenu $menu): array => $this->treeSelectNode($menu), $tree);
    }

    /**
     * @param list<SysMenu> $menus
     *
     * @return list<SysMenu>
     */
    private function buildMenuTree(array $menus): array
    {
        $ids = array_map(static fn (SysMenu $menu): int => $menu->menuId, $menus);
        $roots = [];
        foreach ($menus as $menu) {
            if (!in_array($menu->parentId, $ids, true)) {
                $this->attachMenuChildren($menu, $menus);
                $roots[] = $menu;
            }
        }

        return $roots === [] ? $menus : $roots;
    }

    /**
     * @param list<SysMenu> $menus
     */
    private function attachMenuChildren(SysMenu $parent, array $menus): void
    {
        foreach ($menus as $menu) {
            if ($menu->parentId === $parent->menuId) {
                $this->attachMenuChildren($menu, $menus);
                $parent->children[] = $menu;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function treeSelectNode(SysMenu $menu): array
    {
        return [
            'id' => $menu->menuId,
            'label' => $menu->menuName,
            'children' => array_map(
                fn (SysMenu $child): array => $this->treeSelectNode($child),
                $menu->children,
            ),
        ];
    }

    /**
     * @param list<SysMenu> $menus
     *
     * @return list<array<string, mixed>>
     */
    private function buildRouters(array $menus): array
    {
        $routers = [];
        foreach ($menus as $menu) {
            $router = [];
            if ($menu->visible === '1') {
                $router['hidden'] = true;
            }

            $name = $this->getRouteName($menu);
            if ($name !== '') {
                $router['name'] = $name;
            }
            $router['path'] = $this->getRouterPath($menu);
            $router['component'] = $this->getComponent($menu);
            if ($menu->query !== null && $menu->query !== '') {
                $router['query'] = $menu->query;
            }
            $router['meta'] = $this->buildMeta($menu);

            if ($menu->menuType === 'M' && $menu->children !== []) {
                $router['alwaysShow'] = true;
                $router['redirect'] = 'noRedirect';
                $router['children'] = $this->buildRouters($menu->children);
            } elseif ($this->isMenuFrame($menu)) {
                unset($router['meta']);
                $childPath = $menu->path;
                $child = [
                    'path' => $childPath,
                    'component' => (string) $menu->component,
                    'name' => $this->routeName($menu->routeName !== '' ? $menu->routeName : $childPath),
                    'meta' => $this->buildMeta($menu),
                ];
                if ($menu->query !== null && $menu->query !== '') {
                    $child['query'] = $menu->query;
                }
                $router['children'] = [$child];
            } elseif ($menu->parentId === 0 && $this->isInnerLink($menu)) {
                $router['meta'] = $this->meta($menu->menuName, $menu->icon);
                $router['path'] = '/';
                $routerPath = $this->innerLinkReplaceEach($menu->path);
                $router['children'] = [[
                    'path' => $routerPath,
                    'component' => 'InnerLink',
                    'name' => $this->routeName($menu->routeName !== '' ? $menu->routeName : $routerPath),
                    'meta' => $this->meta($menu->menuName, $menu->icon, false, $menu->path),
                ]];
            }

            $routers[] = $router;
        }

        return $routers;
    }

    private function getRouteName(SysMenu $menu): string
    {
        if ($this->isMenuFrame($menu)) {
            return '';
        }

        return $this->routeName($menu->routeName !== '' ? $menu->routeName : $menu->path);
    }

    private function routeName(string $name): string
    {
        return $name === '' ? '' : ucfirst($name);
    }

    private function getRouterPath(SysMenu $menu): string
    {
        $path = $menu->path;
        if ($menu->parentId !== 0 && $this->isInnerLink($menu)) {
            $path = $this->innerLinkReplaceEach($path);
        }
        if ($menu->parentId === 0 && $menu->menuType === 'M' && $menu->isFrame === '1') {
            return '/' . $path;
        }
        if ($this->isMenuFrame($menu)) {
            return '/';
        }

        return $path;
    }

    private function getComponent(SysMenu $menu): string
    {
        if ($menu->component !== null && $menu->component !== '' && !$this->isMenuFrame($menu)) {
            return $menu->component;
        }
        if (
            ($menu->component === null || $menu->component === '')
            && $menu->parentId !== 0
            && $this->isInnerLink($menu)
        ) {
            return 'InnerLink';
        }
        if (($menu->component === null || $menu->component === '') && $menu->parentId !== 0 && $menu->menuType === 'M') {
            return 'ParentView';
        }

        return 'Layout';
    }

    private function isMenuFrame(SysMenu $menu): bool
    {
        return $menu->parentId === 0 && $menu->menuType === 'C' && $menu->isFrame === '1';
    }

    private function isInnerLink(SysMenu $menu): bool
    {
        return $menu->isFrame === '0'
            && (str_starts_with($menu->path, 'http://') || str_starts_with($menu->path, 'https://'));
    }

    /**
     * @return array<string, string|bool>
     */
    private function buildMeta(SysMenu $menu): array
    {
        return $this->meta(
            $menu->menuName,
            $menu->icon,
            $menu->isCache === '1',
            $this->isHttp($menu->path) ? $menu->path : null,
        );
    }

    /**
     * @return array<string, string|bool>
     */
    private function meta(string $title, string $icon, bool $noCache = false, ?string $link = null): array
    {
        $meta = ['title' => $title];
        if ($icon !== '') {
            $meta['icon'] = $icon;
        }
        if ($noCache) {
            $meta['noCache'] = true;
        }
        if ($link !== null && $link !== '') {
            $meta['link'] = $link;
        }

        return $meta;
    }

    private function isHttp(string $path): bool
    {
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }

    private function innerLinkReplaceEach(string $path): string
    {
        return str_replace(
            ['http://', 'https://', 'www.', '.', ':'],
            ['', '', '', '/', '/'],
            $path,
        );
    }

    private function validate(MenuInput $input): void
    {
        if ($input->menuName === '') {
            throw new BusinessException('菜单名称不能为空');
        }
        if (mb_strlen($input->menuName) > 50) {
            throw new BusinessException('菜单名称长度不能超过50个字符');
        }
        if ($input->orderNum < 0) {
            throw new BusinessException('显示顺序不能小于0');
        }
        if (mb_strlen($input->path) > 200) {
            throw new BusinessException('路由地址不能超过200个字符');
        }
        if (mb_strlen($input->component) > 255) {
            throw new BusinessException('组件路径不能超过255个字符');
        }
        if (mb_strlen($input->perms) > 100) {
            throw new BusinessException('权限标识长度不能超过100个字符');
        }
        if (!in_array($input->menuType, ['M', 'C', 'F'], true)) {
            throw new BusinessException('菜单类型不正确');
        }
        if (!in_array($input->isFrame, ['0', '1'], true)) {
            throw new BusinessException('外链标识不正确');
        }
        if ($input->isFrame === '0' && !$this->isHttp($input->path)) {
            throw new BusinessException('地址必须以http(s)://开头');
        }
        foreach ([$input->isCache, $input->visible, $input->status] as $value) {
            if (!in_array($value, ['0', '1'], true)) {
                throw new BusinessException('菜单状态参数不正确');
            }
        }
        if ($input->parentId > 0 && $this->repository->findById($input->parentId) === null) {
            throw new BusinessException('上级菜单不存在');
        }
    }

    private function assertUnique(MenuInput $input): void
    {
        $existing = $this->repository->findByNameAndParent($input->menuName, $input->parentId);
        if ($existing !== null && $existing->menuId !== $input->menuId) {
            throw new BusinessException('菜单名称已存在');
        }
    }

    private function assertRouteUnique(MenuInput $input): void
    {
        if ($input->menuType === 'F') {
            return;
        }
        $routeName = $input->routeName !== '' ? $input->routeName : $input->path;
        foreach ($this->repository->findByPathOrRouteName($input->path, $routeName) as $menu) {
            if ($menu->menuId === $input->menuId) {
                continue;
            }
            $dbPath = $menu->path;
            $dbRouteName = $menu->routeName !== '' ? $menu->routeName : $dbPath;
            if (
                strcasecmp($input->path, $dbPath) === 0
                && ($input->parentId === $menu->parentId || $input->parentId === 0)
            ) {
                throw new BusinessException('同级或根目录下已存在相同路由地址');
            }
            if (strcasecmp($routeName, $dbRouteName) === 0) {
                throw new BusinessException('路由名称已存在');
            }
        }
    }

    private function checkParentCycle(MenuInput $input): bool
    {
        if ($input->menuId === null) {
            return false;
        }
        $visited = [];
        $currentId = $input->parentId;
        while ($currentId > 0 && !isset($visited[$currentId])) {
            if ($currentId === $input->menuId) {
                return true;
            }
            $visited[$currentId] = true;
            $parent = $this->repository->findById($currentId);
            if ($parent === null) {
                break;
            }
            $currentId = $parent->parentId;
        }

        return false;
    }
}
