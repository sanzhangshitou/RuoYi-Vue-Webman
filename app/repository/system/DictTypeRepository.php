<?php

declare(strict_types=1);

namespace app\repository\system;

use app\dto\PageRequest;
use app\entity\system\SysDictType;
use app\model\system\SysDictType as SysDictTypeModel;

final class DictTypeRepository
{
    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysDictType>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $total = (int) $this->applyFilters(SysDictTypeModel::query(), $filters)->count();
        $rows = $this->applyFilters($this->baseQuery(), $filters)
            ->forPage($page->pageNum, $page->pageSize)
            ->get();

        $types = [];
        foreach ($rows as $row) {
            $types[] = SysDictType::fromRow($row->getAttributes());
        }

        return ['rows' => $types, 'total' => $total];
    }

    /**
     * @return list<SysDictType>
     */
    public function findAll(): array
    {
        $types = [];
        foreach ($this->baseQuery()->get() as $row) {
            $types[] = SysDictType::fromRow($row->getAttributes());
        }

        return $types;
    }

    public function findById(int $dictId): ?SysDictType
    {
        $row = $this->baseQuery()->where('dict_id', $dictId)->first();

        return $row ? SysDictType::fromRow($row->getAttributes()) : null;
    }

    public function findByType(string $dictType): ?SysDictType
    {
        $row = $this->baseQuery()->where('dict_type', $dictType)->first();

        return $row ? SysDictType::fromRow($row->getAttributes()) : null;
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        $model = SysDictTypeModel::query()->create($data);

        return (int) $model->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $dictId, array $data): int
    {
        return SysDictTypeModel::query()->where('dict_id', $dictId)->update($data);
    }

    /**
     * @param list<int> $dictIds
     */
    public function deleteByIds(array $dictIds): int
    {
        if ($dictIds === []) {
            return 0;
        }

        return SysDictTypeModel::query()->whereIn('dict_id', $dictIds)->delete();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $dictName = trim((string) ($filters['dictName'] ?? ''));
        $dictType = trim((string) ($filters['dictType'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $beginTime = trim((string) ($params['beginTime'] ?? ''));
        $endTime = trim((string) ($params['endTime'] ?? ''));

        if ($dictName !== '') {
            $query->where('dict_name', 'like', '%' . $dictName . '%');
        }
        if ($dictType !== '') {
            $query->where('dict_type', 'like', '%' . $dictType . '%');
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($beginTime !== '') {
            $query->where('create_time', '>=', substr($beginTime, 0, 10) . ' 00:00:00');
        }
        if ($endTime !== '') {
            $query->where('create_time', '<=', substr($endTime, 0, 10) . ' 23:59:59');
        }

        return $query;
    }

    private function baseQuery()
    {
        return SysDictTypeModel::query()->select([
            'dict_id',
            'dict_name',
            'dict_type',
            'status',
            'create_by',
            'create_time',
            'update_by',
            'update_time',
            'remark',
        ]);
    }
}
