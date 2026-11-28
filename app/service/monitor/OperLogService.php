<?php

declare(strict_types=1);

namespace app\service\monitor;

use app\dto\PageRequest;
use app\repository\monitor\OperLogRepository;
use support\exception\BusinessException;

final class OperLogService
{
    public function __construct(
        private readonly OperLogRepository $repository = new OperLogRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<\app\entity\monitor\SysOperLog>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        return $this->repository->paginate($filters, $page);
    }

    /**
     * @param list<int> $operIds
     */
    public function delete(array $operIds): void
    {
        $operIds = array_values(array_unique(array_filter($operIds, static fn (int $id): bool => $id > 0)));
        if ($operIds === []) {
            throw new BusinessException('日志主键不能为空');
        }
        $this->repository->delete($operIds);
    }

    public function clean(): void
    {
        $this->repository->clean();
    }
}
