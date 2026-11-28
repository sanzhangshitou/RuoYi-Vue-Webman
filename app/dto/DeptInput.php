<?php

declare(strict_types=1);

namespace app\dto;

final class DeptInput
{
    public function __construct(
        public readonly ?int $deptId,
        public readonly int $parentId,
        public readonly string $deptName,
        public readonly int $orderNum,
        public readonly ?string $leader,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly string $status,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            isset($input['deptId']) && $input['deptId'] !== '' ? (int) $input['deptId'] : null,
            (int) ($input['parentId'] ?? 0),
            trim((string) ($input['deptName'] ?? '')),
            (int) ($input['orderNum'] ?? 0),
            isset($input['leader']) ? trim((string) $input['leader']) : null,
            isset($input['phone']) ? trim((string) $input['phone']) : null,
            isset($input['email']) ? trim((string) $input['email']) : null,
            (string) ($input['status'] ?? '0'),
        );
    }
}
