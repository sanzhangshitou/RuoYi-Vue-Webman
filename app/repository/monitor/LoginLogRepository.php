<?php

declare(strict_types=1);

namespace app\repository\monitor;

use app\dto\PageRequest;
use app\entity\monitor\SysLogininfor;
use app\model\monitor\SysLogininfor as SysLogininforModel;
use support\Log;
use Throwable;

final class LoginLogRepository
{
    /**
     * Login auditing must not hide the original authentication result.
     *
     * @param array{userName: string, status: string, ipaddr: string, loginLocation: string, browser: string, os: string, msg: string} $data
     */
    public function record(array $data): void
    {
        try {
            SysLogininforModel::query()->create([
                'user_name' => $data['userName'],
                'status' => $data['status'],
                'ipaddr' => $data['ipaddr'],
                'login_location' => $data['loginLocation'],
                'browser' => $data['browser'],
                'os' => $data['os'],
                'msg' => $data['msg'],
                'login_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            Log::warning('login.audit_failed', [
                'user_name' => $data['userName'],
                'status' => $data['status'],
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysLogininfor>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $count = $this->applyFilters(SysLogininforModel::query(), $filters)->count();
        $rows = $this->applyFilters(SysLogininforModel::query(), $filters)
            ->orderByDesc('info_id')
            ->forPage($page->pageNum, $page->pageSize)
            ->get();
        $items = [];
        foreach ($rows as $row) {
            $items[] = SysLogininfor::fromRow($row->getAttributes());
        }

        return ['rows' => $items, 'total' => (int) $count];
    }

    /**
     * @param list<int> $infoIds
     */
    public function delete(array $infoIds): int
    {
        if ($infoIds === []) {
            return 0;
        }

        return SysLogininforModel::query()->whereIn('info_id', $infoIds)->delete();
    }

    public function clean(): void
    {
        SysLogininforModel::query()->truncate();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $ipaddr = trim((string) ($filters['ipaddr'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $userName = trim((string) ($filters['userName'] ?? ''));
        if ($ipaddr !== '') {
            $query->where('ipaddr', 'like', '%' . $ipaddr . '%');
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($userName !== '') {
            $query->where('user_name', 'like', '%' . $userName . '%');
        }
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $beginTime = trim((string) ($params['beginTime'] ?? ''));
        $endTime = trim((string) ($params['endTime'] ?? ''));
        if ($beginTime !== '') {
            $query->where('login_time', '>=', $beginTime);
        }
        if ($endTime !== '') {
            $query->where('login_time', '<=', $endTime);
        }

        return $query;
    }
}
