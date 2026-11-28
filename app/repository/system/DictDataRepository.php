<?php

declare(strict_types=1);

namespace app\repository\system;

use app\dto\PageRequest;
use app\entity\system\SysDictData;
use app\model\system\SysDictData as SysDictDataModel;

final class DictDataRepository
{
    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysDictData>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $total = (int) $this->applyFilters(SysDictDataModel::query(), $filters)->count();
        $rows = $this->applyFilters($this->baseQuery(), $filters)
            ->orderBy('dict_sort')
            ->forPage($page->pageNum, $page->pageSize)
            ->get();

        $data = [];
        foreach ($rows as $row) {
            $data[] = SysDictData::fromRow($row->getAttributes());
        }

        return ['rows' => $data, 'total' => $total];
    }

    /**
     * @return list<SysDictData>
     */
    public function findByType(string $dictType, bool $activeOnly = true): array
    {
        $query = $this->baseQuery()->where('dict_type', $dictType);
        if ($activeOnly) {
            $query->where('status', '0');
        }

        $data = [];
        foreach ($query->orderBy('dict_sort')->get() as $row) {
            $data[] = SysDictData::fromRow($row->getAttributes());
        }

        return $data;
    }

    public function findById(int $dictCode): ?SysDictData
    {
        $row = $this->baseQuery()->where('dict_code', $dictCode)->first();

        return $row ? SysDictData::fromRow($row->getAttributes()) : null;
    }

    /**
     * @param list<int> $dictCodes
     *
     * @return list<SysDictData>
     */
    public function findByIds(array $dictCodes): array
    {
        if ($dictCodes === []) {
            return [];
        }

        $data = [];
        foreach ($this->baseQuery()->whereIn('dict_code', $dictCodes)->get() as $row) {
            $data[] = SysDictData::fromRow($row->getAttributes());
        }

        return $data;
    }

    public function countByType(string $dictType): int
    {
        return (int) SysDictDataModel::query()->where('dict_type', $dictType)->count();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        $model = SysDictDataModel::query()->create($data);

        return (int) $model->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $dictCode, array $data): int
    {
        return SysDictDataModel::query()->where('dict_code', $dictCode)->update($data);
    }

    /**
     * @param list<int> $dictCodes
     */
    public function deleteByIds(array $dictCodes): int
    {
        if ($dictCodes === []) {
            return 0;
        }

        return SysDictDataModel::query()->whereIn('dict_code', $dictCodes)->delete();
    }

    public function updateType(string $oldType, string $newType): int
    {
        return SysDictDataModel::query()
            ->where('dict_type', $oldType)
            ->update(['dict_type' => $newType]);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $dictType = trim((string) ($filters['dictType'] ?? ''));
        $dictLabel = trim((string) ($filters['dictLabel'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        if ($dictType !== '') {
            $query->where('dict_type', $dictType);
        }
        if ($dictLabel !== '') {
            $query->where('dict_label', 'like', '%' . $dictLabel . '%');
        }
        if ($status !== '') {
            $query->where('status', $status);
        }

        return $query;
    }

    private function baseQuery()
    {
        return SysDictDataModel::query()->select([
            'dict_code',
            'dict_sort',
            'dict_label',
            'dict_value',
            'dict_type',
            'css_class',
            'list_class',
            'is_default',
            'status',
            'create_by',
            'create_time',
            'update_by',
            'update_time',
            'remark',
        ]);
    }
}
