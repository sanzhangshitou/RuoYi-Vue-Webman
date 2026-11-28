<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysDictData
{
    public function __construct(
        public readonly int $dictCode,
        public readonly int $dictSort,
        public readonly string $dictLabel,
        public readonly string $dictValue,
        public readonly string $dictType,
        public readonly ?string $cssClass,
        public readonly ?string $listClass,
        public readonly string $isDefault,
        public readonly string $status,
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
            (int) $row['dict_code'],
            (int) ($row['dict_sort'] ?? 0),
            (string) ($row['dict_label'] ?? ''),
            (string) ($row['dict_value'] ?? ''),
            (string) ($row['dict_type'] ?? ''),
            self::nullableString($row['css_class'] ?? null),
            self::nullableString($row['list_class'] ?? null),
            (string) ($row['is_default'] ?? 'N'),
            (string) ($row['status'] ?? '0'),
            self::nullableString($row['create_by'] ?? null),
            self::nullableString($row['create_time'] ?? null),
            self::nullableString($row['update_by'] ?? null),
            self::nullableString($row['update_time'] ?? null),
            self::nullableString($row['remark'] ?? null),
        );
    }

    /**
     * @return array<string, int|bool|string|null>
     */
    public function toArray(): array
    {
        return [
            'dictCode' => $this->dictCode,
            'dictSort' => $this->dictSort,
            'dictLabel' => $this->dictLabel,
            'dictValue' => $this->dictValue,
            'dictType' => $this->dictType,
            'cssClass' => $this->cssClass,
            'listClass' => $this->listClass,
            'isDefault' => $this->isDefault,
            'default' => $this->isDefault === 'Y',
            'status' => $this->status,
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
