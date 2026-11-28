<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysPost
{
    public function __construct(
        public readonly int $postId,
        public readonly string $postCode,
        public readonly string $postName,
        public readonly int $postSort,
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
            (int) $row['post_id'],
            (string) ($row['post_code'] ?? ''),
            (string) ($row['post_name'] ?? ''),
            (int) ($row['post_sort'] ?? 0),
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
            'postId' => $this->postId,
            'postCode' => $this->postCode,
            'postName' => $this->postName,
            'postSort' => $this->postSort,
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
