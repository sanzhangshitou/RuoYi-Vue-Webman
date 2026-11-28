<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\DeptInput;
use app\entity\system\LoginUser;
use app\entity\system\SysDept;
use app\model\system\SysDept as SysDeptModel;
use app\repository\system\DeptRepository;
use support\exception\BusinessException;
use Throwable;

final class DeptService
{
    public function __construct(
        private readonly DeptRepository $repository = new DeptRepository(),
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
        string $permission = 'system:dept:list',
    ): array {
        return $this->repository->findList($filters, $loginUser, $permission);
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return list<array<string, mixed>>
     */
    public function findTreeSelect(
        array $filters,
        ?LoginUser $loginUser = null,
        string $permission = 'system:dept:list',
    ): array {
        return $this->buildTreeSelect($this->findList($filters, $loginUser, $permission));
    }

    public function findById(int $deptId): ?SysDept
    {
        return $this->repository->findById($deptId);
    }

    public function checkDataScope(LoginUser $loginUser, int $deptId, string $permission): void
    {
        if ($loginUser->user->isAdmin()) {
            return;
        }
        $depts = $this->repository->findList(
            ['deptId' => $deptId],
            $loginUser,
            $permission,
        );
        if ($depts === []) {
            throw new BusinessException('没有权限访问部门数据！');
        }
    }

    public function create(DeptInput $input, string $operator): SysDept
    {
        $this->validate($input);
        $parent = $this->repository->findById($input->parentId);
        if ($parent === null) {
            throw new BusinessException('上级部门不存在');
        }
        if ($parent->status !== '0') {
            throw new BusinessException('部门停用，不允许新增');
        }
        $this->assertUnique($input);

        $deptId = $this->repository->insert([
            'parent_id' => $input->parentId,
            'ancestors' => $parent->ancestors . ',' . $parent->deptId,
            'dept_name' => $input->deptName,
            'order_num' => $input->orderNum,
            'leader' => $input->leader,
            'phone' => $input->phone,
            'email' => $input->email,
            'status' => $input->status,
            'del_flag' => '0',
            'create_by' => $operator,
            'create_time' => date('Y-m-d H:i:s'),
        ]);

        $dept = $this->repository->findById($deptId);
        if ($dept === null) {
            throw new BusinessException('新增部门失败');
        }

        return $dept;
    }

    public function update(DeptInput $input, LoginUser $loginUser, string $permission): SysDept
    {
        if ($input->deptId === null || $input->deptId <= 0) {
            throw new BusinessException('部门主键不能为空');
        }
        $this->validate($input);
        $this->checkDataScope($loginUser, $input->deptId, $permission);
        $oldDept = $this->repository->findById($input->deptId);
        $newParent = $this->repository->findById($input->parentId);
        if ($oldDept === null || $newParent === null) {
            throw new BusinessException('部门不存在');
        }
        if ($input->parentId === $input->deptId) {
            throw new BusinessException('上级部门不能是自己');
        }
        if ($this->isDescendant($input->parentId, $input->deptId)) {
            throw new BusinessException('上级部门不能选择自己的子部门');
        }
        if ($input->status === '1' && $this->repository->countNormalChildren($input->deptId) > 0) {
            throw new BusinessException('该部门包含未停用的子部门！');
        }
        $this->assertUnique($input);

        $newAncestors = $newParent->ancestors . ',' . $newParent->deptId;
        $connection = (new SysDeptModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->update($input->deptId, [
                'parent_id' => $input->parentId,
                'ancestors' => $newAncestors,
                'dept_name' => $input->deptName,
                'order_num' => $input->orderNum,
                'leader' => $input->leader,
                'phone' => $input->phone,
                'email' => $input->email,
                'status' => $input->status,
                'update_by' => $loginUser->username,
                'update_time' => date('Y-m-d H:i:s'),
            ]);
            foreach ($this->repository->findDescendants($input->deptId) as $child) {
                $this->repository->updateAncestors(
                    $child->deptId,
                    preg_replace(
                        '/^' . preg_quote($oldDept->ancestors, '/') . '/',
                        $newAncestors,
                        $child->ancestors,
                        1,
                    ) ?: $child->ancestors,
                );
            }
            if ($input->status === '0' && $newAncestors !== '0') {
                $ancestorIds = array_map('intval', explode(',', $newAncestors));
                $this->repository->updateStatusNormal($ancestorIds);
            }
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        $dept = $this->repository->findById($input->deptId);
        if ($dept === null) {
            throw new BusinessException('修改部门失败');
        }

        return $dept;
    }

    /**
     * @param list<int> $deptIds
     * @param list<int> $orderNums
     */
    public function updateSort(array $deptIds, array $orderNums): void
    {
        if ($deptIds === [] || count($deptIds) !== count($orderNums)) {
            throw new BusinessException('排序参数不正确');
        }

        $connection = (new SysDeptModel())->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($deptIds as $index => $deptId) {
                $this->repository->updateSort($deptId, $orderNums[$index]);
            }
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw new BusinessException('保存排序异常，请联系管理员');
        }
    }

    public function delete(int $deptId, LoginUser $loginUser): void
    {
        if ($this->repository->hasChildren($deptId)) {
            throw new BusinessException('存在下级部门,不允许删除');
        }
        if ($this->repository->countUsers($deptId) > 0) {
            throw new BusinessException('部门存在用户,不允许删除');
        }
        $this->checkDataScope($loginUser, $deptId, 'system:dept:remove');
        $this->repository->delete($deptId);
    }

    /**
     * @param list<SysDept> $depts
     *
     * @return list<array<string, mixed>>
     */
    public function buildTreeSelect(array $depts): array
    {
        return array_map(fn (SysDept $dept): array => $this->treeSelectNode($dept), $this->buildTree($depts));
    }

    /**
     * @param list<SysDept> $depts
     *
     * @return list<SysDept>
     */
    public function buildTree(array $depts): array
    {
        $ids = array_map(static fn (SysDept $dept): int => $dept->deptId, $depts);
        $roots = [];
        foreach ($depts as $dept) {
            if ($dept->parentId === null || !in_array($dept->parentId, $ids, true)) {
                $this->attachChildren($dept, $depts);
                $roots[] = $dept;
            }
        }

        return $roots === [] ? $depts : $roots;
    }

    /**
     * @param list<SysDept> $depts
     */
    private function attachChildren(SysDept $parent, array $depts): void
    {
        foreach ($depts as $child) {
            if ($child->parentId === $parent->deptId) {
                $this->attachChildren($child, $depts);
                $parent->children[] = $child;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function treeSelectNode(SysDept $dept): array
    {
        return [
            'id' => $dept->deptId,
            'label' => $dept->deptName,
            'children' => array_map(
                fn (SysDept $child): array => $this->treeSelectNode($child),
                $dept->children,
            ),
        ];
    }

    private function validate(DeptInput $input): void
    {
        if ($input->deptName === '') {
            throw new BusinessException('部门名称不能为空');
        }
        if (mb_strlen($input->deptName) > 30) {
            throw new BusinessException('部门名称长度不能超过30个字符');
        }
        if ($input->orderNum < 0) {
            throw new BusinessException('显示顺序不能小于0');
        }
        if ($input->phone !== null && mb_strlen($input->phone) > 11) {
            throw new BusinessException('联系电话长度不能超过11个字符');
        }
        if ($input->email !== null && $input->email !== '' && !filter_var($input->email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessException('邮箱格式不正确');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('部门状态不正确');
        }
    }

    private function assertUnique(DeptInput $input): void
    {
        $existing = $this->repository->findByNameAndParent($input->deptName, $input->parentId);
        if ($existing !== null && $existing->deptId !== $input->deptId) {
            throw new BusinessException('部门名称已存在');
        }
    }

    private function isDescendant(int $candidateParentId, int $deptId): bool
    {
        $parent = $this->repository->findById($candidateParentId);
        if ($parent === null || $parent->ancestors === '') {
            return false;
        }

        return in_array($deptId, array_map('intval', explode(',', $parent->ancestors)), true);
    }
}
