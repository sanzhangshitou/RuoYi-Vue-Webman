<?php

declare(strict_types=1);

namespace app\dto;

final class SystemPostInput
{
    public function __construct(
        public readonly ?int $postId,
        public readonly string $postCode,
        public readonly string $postName,
        public readonly int $postSort,
        public readonly string $status,
        public readonly ?string $remark,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            isset($input['postId']) && $input['postId'] !== '' ? (int) $input['postId'] : null,
            trim((string) ($input['postCode'] ?? '')),
            trim((string) ($input['postName'] ?? '')),
            (int) ($input['postSort'] ?? 0),
            (string) ($input['status'] ?? '0'),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
        );
    }
}
