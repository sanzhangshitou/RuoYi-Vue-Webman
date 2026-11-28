<?php

declare(strict_types=1);

namespace app\repository\system;

use app\dto\PageRequest;
use app\entity\system\SysConfig;
use app\model\system\SysConfig as SysConfigModel;

final class ConfigRepository
{
    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysConfig>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $countQuery = $this->applyFilters(SysConfigModel::query(), $filters);
        $total = (int) $countQuery->count();

        $rows = $this->applyFilters($this->baseQuery(), $filters)
            ->forPage($page->pageNum, $page->pageSize)
            ->get();

        $configs = [];
        foreach ($rows as $row) {
            $configs[] = SysConfig::fromRow($row->getAttributes());
        }

        return [
            'rows' => $configs,
            'total' => $total,
        ];
    }

    public function findById(int $configId): ?SysConfig
    {
        $row = $this->baseQuery()->where('config_id', $configId)->first();

        return $row ? SysConfig::fromRow($row->getAttributes()) : null;
    }

    public function findByKey(string $configKey): ?SysConfig
    {
        $row = $this->baseQuery()->where('config_key', $configKey)->first();

        return $row ? SysConfig::fromRow($row->getAttributes()) : null;
    }

    /**
     * @param list<int> $configIds
     *
     * @return list<SysConfig>
     */
    public function findByIds(array $configIds): array
    {
        if ($configIds === []) {
            return [];
        }

        $rows = $this->baseQuery()->whereIn('config_id', $configIds)->get();
        $configs = [];
        foreach ($rows as $row) {
            $configs[] = SysConfig::fromRow($row->getAttributes());
        }

        return $configs;
    }

    /**
     * @return list<SysConfig>
     */
    public function findAll(): array
    {
        $rows = $this->baseQuery()->get();
        $configs = [];
        foreach ($rows as $row) {
            $configs[] = SysConfig::fromRow($row->getAttributes());
        }

        return $configs;
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        $model = SysConfigModel::query()->create($data);

        return (int) $model->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $configId, array $data): int
    {
        return SysConfigModel::query()->where('config_id', $configId)->update($data);
    }

    /**
     * @param list<int> $configIds
     */
    public function deleteByIds(array $configIds): int
    {
        if ($configIds === []) {
            return 0;
        }

        return SysConfigModel::query()->whereIn('config_id', $configIds)->delete();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $configName = trim((string) ($filters['configName'] ?? ''));
        $configKey = trim((string) ($filters['configKey'] ?? ''));
        $configType = trim((string) ($filters['configType'] ?? ''));
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $beginTime = trim((string) ($params['beginTime'] ?? ''));
        $endTime = trim((string) ($params['endTime'] ?? ''));

        if ($configName !== '') {
            $query->where('config_name', 'like', '%' . $configName . '%');
        }
        if ($configKey !== '') {
            $query->where('config_key', 'like', '%' . $configKey . '%');
        }
        if ($configType !== '') {
            $query->where('config_type', $configType);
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
        return SysConfigModel::query()->select([
            'config_id',
            'config_name',
            'config_key',
            'config_value',
            'config_type',
            'create_by',
            'create_time',
            'update_by',
            'update_time',
            'remark',
        ]);
    }
}
