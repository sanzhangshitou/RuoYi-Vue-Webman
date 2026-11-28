<?php

declare(strict_types=1);

namespace app\repository\system;

use app\dto\PageRequest;
use app\entity\system\SysPost;
use app\model\system\SysPost as SysPostModel;
use app\model\system\SysUserPost as SysUserPostModel;

final class PostRepository
{
    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysPost>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $total = (int) $this->applyFilters(SysPostModel::query(), $filters)->count();
        $rows = $this->applyFilters($this->baseQuery(), $filters)
            ->forPage($page->pageNum, $page->pageSize)
            ->get();

        $posts = [];
        foreach ($rows as $row) {
            $posts[] = SysPost::fromRow($row->getAttributes());
        }

        return ['rows' => $posts, 'total' => $total];
    }

    /**
     * @return list<SysPost>
     */
    public function findAll(): array
    {
        $posts = [];
        foreach ($this->baseQuery()->get() as $row) {
            $posts[] = SysPost::fromRow($row->getAttributes());
        }

        return $posts;
    }

    public function findById(int $postId): ?SysPost
    {
        $row = $this->baseQuery()->where('post_id', $postId)->first();

        return $row ? SysPost::fromRow($row->getAttributes()) : null;
    }

    public function findByName(string $postName): ?SysPost
    {
        $row = $this->baseQuery()->where('post_name', $postName)->first();

        return $row ? SysPost::fromRow($row->getAttributes()) : null;
    }

    public function findByCode(string $postCode): ?SysPost
    {
        $row = $this->baseQuery()->where('post_code', $postCode)->first();

        return $row ? SysPost::fromRow($row->getAttributes()) : null;
    }

    public function countUsers(int $postId): int
    {
        return (int) SysUserPostModel::query()->where('post_id', $postId)->count();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        $model = SysPostModel::query()->create($data);

        return (int) $model->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $postId, array $data): int
    {
        return SysPostModel::query()->where('post_id', $postId)->update($data);
    }

    /**
     * @param list<int> $postIds
     */
    public function deleteByIds(array $postIds): int
    {
        if ($postIds === []) {
            return 0;
        }

        return SysPostModel::query()->whereIn('post_id', $postIds)->delete();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $postCode = trim((string) ($filters['postCode'] ?? ''));
        $postName = trim((string) ($filters['postName'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        if ($postCode !== '') {
            $query->where('post_code', 'like', '%' . $postCode . '%');
        }
        if ($postName !== '') {
            $query->where('post_name', 'like', '%' . $postName . '%');
        }
        if ($status !== '') {
            $query->where('status', $status);
        }

        return $query;
    }

    private function baseQuery()
    {
        return SysPostModel::query()->select([
            'post_id',
            'post_code',
            'post_name',
            'post_sort',
            'status',
            'create_by',
            'create_time',
            'update_by',
            'update_time',
            'remark',
        ]);
    }
}
