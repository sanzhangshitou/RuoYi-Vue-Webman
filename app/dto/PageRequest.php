<?php

declare(strict_types=1);

namespace app\dto;

/**
 * Normalised RuoYi pageNum/pageSize request.
 */
final class PageRequest
{
    private const MAX_PAGE_SIZE = 500;

    public function __construct(
        public readonly int $pageNum,
        public readonly int $pageSize,
    ) {
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function fromQuery(array $query): self
    {
        $pageNum = max(1, (int) ($query['pageNum'] ?? 1));
        $pageSize = (int) ($query['pageSize'] ?? 10);
        $pageSize = min(self::MAX_PAGE_SIZE, max(1, $pageSize));

        return new self($pageNum, $pageSize);
    }

    public function offset(): int
    {
        return ($this->pageNum - 1) * $this->pageSize;
    }
}
