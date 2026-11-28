<?php

declare(strict_types=1);

namespace app\dto;

final class DictTypeInput
{
    public function __construct(
        public readonly ?int $dictId,
        public readonly string $dictName,
        public readonly string $dictType,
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
            isset($input['dictId']) && $input['dictId'] !== '' ? (int) $input['dictId'] : null,
            trim((string) ($input['dictName'] ?? '')),
            trim((string) ($input['dictType'] ?? '')),
            (string) ($input['status'] ?? '0'),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
        );
    }
}
