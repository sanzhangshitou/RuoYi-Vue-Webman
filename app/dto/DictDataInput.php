<?php

declare(strict_types=1);

namespace app\dto;

final class DictDataInput
{
    public function __construct(
        public readonly ?int $dictCode,
        public readonly int $dictSort,
        public readonly string $dictLabel,
        public readonly string $dictValue,
        public readonly string $dictType,
        public readonly ?string $cssClass,
        public readonly ?string $listClass,
        public readonly string $isDefault,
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
            isset($input['dictCode']) && $input['dictCode'] !== '' ? (int) $input['dictCode'] : null,
            (int) ($input['dictSort'] ?? 0),
            trim((string) ($input['dictLabel'] ?? '')),
            trim((string) ($input['dictValue'] ?? '')),
            trim((string) ($input['dictType'] ?? '')),
            isset($input['cssClass']) ? trim((string) $input['cssClass']) : null,
            isset($input['listClass']) ? trim((string) $input['listClass']) : null,
            strtoupper((string) ($input['isDefault'] ?? 'N')),
            (string) ($input['status'] ?? '0'),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
        );
    }
}
