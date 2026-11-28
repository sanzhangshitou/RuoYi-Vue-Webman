<?php

declare(strict_types=1);

namespace app\service\monitor;

use app\dto\PageRequest;
use app\repository\monitor\LoginLogRepository;
use support\exception\BusinessException;

final class LoginLogService
{
    public function __construct(
        private readonly LoginLogRepository $repository = new LoginLogRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<\app\entity\monitor\SysLogininfor>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        return $this->repository->paginate($filters, $page);
    }

    /**
     * @param list<int> $infoIds
     */
    public function delete(array $infoIds): void
    {
        $infoIds = array_values(array_unique(array_filter($infoIds, static fn (int $id): bool => $id > 0)));
        if ($infoIds === []) {
            throw new BusinessException('日志主键不能为空');
        }
        $this->repository->delete($infoIds);
    }

    public function clean(): void
    {
        $this->repository->clean();
    }
}
