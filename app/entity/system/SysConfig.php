<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysConfig
{
    public function __construct(
        public readonly int $configId,
        public readonly string $configName,
        public readonly string $configKey,
        public readonly string $configValue,
        public readonly string $configType,
        public readonly ?string $createBy,
        public readonly ?string $createTime,
        public readonly ?string $updateBy,
        public readonly ?string $updateTime,
        public readonly ?string $remark,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['config_id'],
            (string) ($row['config_name'] ?? ''),
            (string) ($row['config_key'] ?? ''),
            (string) ($row['config_value'] ?? ''),
            (string) ($row['config_type'] ?? 'N'),
            self::nullableString($row['create_by'] ?? null),
            self::nullableString($row['create_time'] ?? null),
            self::nullableString($row['update_by'] ?? null),
            self::nullableString($row['update_time'] ?? null),
            self::nullableString($row['remark'] ?? null),
        );
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'configId' => $this->configId,
            'configName' => $this->configName,
            'configKey' => $this->configKey,
            'configValue' => $this->configValue,
            'configType' => $this->configType,
            'createBy' => $this->createBy,
            'createTime' => $this->createTime,
            'updateBy' => $this->updateBy,
            'updateTime' => $this->updateTime,
            'remark' => $this->remark,
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
