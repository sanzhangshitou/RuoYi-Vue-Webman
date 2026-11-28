<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysDictType
{
    public function __construct(
        public readonly int $dictId,
        public readonly string $dictName,
        public readonly string $dictType,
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
            (int) $row['dict_id'],
            (string) ($row['dict_name'] ?? ''),
            (string) ($row['dict_type'] ?? ''),
            (string) ($row['status'] ?? '0'),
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
            'dictId' => $this->dictId,
            'dictName' => $this->dictName,
            'dictType' => $this->dictType,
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
