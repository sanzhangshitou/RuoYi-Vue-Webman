<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\PageRequest;
use app\dto\SystemPostInput;
use app\entity\system\SysPost;
use app\repository\system\PostRepository;
use support\exception\BusinessException;

final class PostService
{
    public function __construct(
        private readonly PostRepository $repository = new PostRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysPost>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        return $this->repository->paginate($filters, $page);
    }

    /**
     * @return list<SysPost>
     */
    public function findAll(): array
    {
        return $this->repository->findAll();
    }

    public function findById(int $postId): ?SysPost
    {
        return $this->repository->findById($postId);
    }

    public function create(SystemPostInput $input, string $operator): SysPost
    {
        $this->validate($input);
        $this->assertUnique($input);

        $postId = $this->repository->insert([
            'post_code' => $input->postCode,
            'post_name' => $input->postName,
            'post_sort' => $input->postSort,
            'status' => $input->status,
            'create_by' => $operator,
            'create_time' => date('Y-m-d H:i:s'),
            'update_by' => '',
            'update_time' => null,
            'remark' => $input->remark,
        ]);

        $post = $this->repository->findById($postId);
        if ($post === null) {
            throw new BusinessException('新增岗位失败');
        }

        return $post;
    }

    public function update(SystemPostInput $input, string $operator): SysPost
    {
        if ($input->postId === null || $input->postId <= 0) {
            throw new BusinessException('岗位主键不能为空');
        }
        $this->validate($input);
        if ($this->repository->findById($input->postId) === null) {
            throw new BusinessException('岗位不存在');
        }
        $this->assertUnique($input);

        $this->repository->update($input->postId, [
            'post_code' => $input->postCode,
            'post_name' => $input->postName,
            'post_sort' => $input->postSort,
            'status' => $input->status,
            'update_by' => $operator,
            'update_time' => date('Y-m-d H:i:s'),
            'remark' => $input->remark,
        ]);

        $post = $this->repository->findById($input->postId);
        if ($post === null) {
            throw new BusinessException('修改岗位失败');
        }

        return $post;
    }

    /**
     * @param list<int> $postIds
     */
    public function delete(array $postIds): void
    {
        $postIds = $this->normaliseIds($postIds);
        foreach ($postIds as $postId) {
            $post = $this->repository->findById($postId);
            if ($post === null) {
                throw new BusinessException('岗位不存在');
            }
            if ($this->repository->countUsers($postId) > 0) {
                throw new BusinessException(sprintf('%s已分配,不能删除', $post->postName));
            }
        }

        $this->repository->deleteByIds($postIds);
    }

    private function validate(SystemPostInput $input): void
    {
        if ($input->postCode === '') {
            throw new BusinessException('岗位编码不能为空');
        }
        if (mb_strlen($input->postCode) > 64) {
            throw new BusinessException('岗位编码长度不能超过64个字符');
        }
        if ($input->postName === '') {
            throw new BusinessException('岗位名称不能为空');
        }
        if (mb_strlen($input->postName) > 50) {
            throw new BusinessException('岗位名称长度不能超过50个字符');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('岗位状态不正确');
        }
    }

    private function assertUnique(SystemPostInput $input): void
    {
        $sameName = $this->repository->findByName($input->postName);
        if ($sameName !== null && $sameName->postId !== $input->postId) {
            throw new BusinessException('岗位名称已存在');
        }
        $sameCode = $this->repository->findByCode($input->postCode);
        if ($sameCode !== null && $sameCode->postId !== $input->postId) {
            throw new BusinessException('岗位编码已存在');
        }
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private function normaliseIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            throw new BusinessException('岗位主键不能为空');
        }

        return $ids;
    }
}
