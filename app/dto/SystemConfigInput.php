<?php

declare(strict_types=1);

namespace app\dto;

final class SystemConfigInput
{
    public function __construct(
        public readonly ?int $configId,
        public readonly string $configName,
        public readonly string $configKey,
        public readonly string $configValue,
        public readonly string $configType,
        public readonly ?string $remark,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        $configId = isset($input['configId']) && $input['configId'] !== ''
            ? (int) $input['configId']
            : null;

        return new self(
            $configId,
            trim((string) ($input['configName'] ?? '')),
            trim((string) ($input['configKey'] ?? '')),
            trim((string) ($input['configValue'] ?? '')),
            strtoupper(trim((string) ($input['configType'] ?? 'N'))),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
        );
    }
}
