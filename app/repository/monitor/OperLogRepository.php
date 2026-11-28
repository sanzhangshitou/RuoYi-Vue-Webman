<?php

declare(strict_types=1);

namespace app\repository\monitor;

use app\dto\PageRequest;
use app\entity\monitor\SysOperLog;
use app\model\monitor\SysOperLog as SysOperLogModel;
use support\Log;
use Throwable;

final class OperLogRepository
{
    /**
     * @param array<string, mixed> $data
     */
    public function record(array $data): void
    {
        try {
            SysOperLogModel::query()->create($data);
        } catch (Throwable $exception) {
            Log::warning('operation.audit_failed', [
                'oper_url' => $data['oper_url'] ?? '',
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysOperLog>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $count = $this->applyFilters(SysOperLogModel::query(), $filters)->count();
        $rows = $this->applyFilters(SysOperLogModel::query(), $filters)
            ->orderByDesc('oper_id')
            ->forPage($page->pageNum, $page->pageSize)
            ->get();
        $items = [];
        foreach ($rows as $row) {
            $items[] = SysOperLog::fromRow($row->getAttributes());
        }

        return ['rows' => $items, 'total' => (int) $count];
    }

    /**
     * @param list<int> $operIds
     */
    public function delete(array $operIds): int
    {
        if ($operIds === []) {
            return 0;
        }

        return SysOperLogModel::query()->whereIn('oper_id', $operIds)->delete();
    }

    public function clean(): void
    {
        SysOperLogModel::query()->truncate();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $operIp = trim((string) ($filters['operIp'] ?? ''));
        $title = trim((string) ($filters['title'] ?? ''));
        $operName = trim((string) ($filters['operName'] ?? ''));
        if ($operIp !== '') {
            $query->where('oper_ip', 'like', '%' . $operIp . '%');
        }
        if ($title !== '') {
            $query->where('title', 'like', '%' . $title . '%');
        }
        if ($operName !== '') {
            $query->where('oper_name', 'like', '%' . $operName . '%');
        }
        if (isset($filters['businessType']) && $filters['businessType'] !== '') {
            $query->where('business_type', (int) $filters['businessType']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $beginTime = trim((string) ($params['beginTime'] ?? ''));
        $endTime = trim((string) ($params['endTime'] ?? ''));
        if ($beginTime !== '') {
            $query->where('oper_time', '>=', $beginTime);
        }
        if ($endTime !== '') {
            $query->where('oper_time', '<=', $endTime);
        }

        return $query;
    }
}
