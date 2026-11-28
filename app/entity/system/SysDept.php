<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysDept
{
    /**
     * @param list<SysDept> $children
     */
    public function __construct(
        public readonly int $deptId,
        public readonly ?int $parentId,
        public readonly string $ancestors,
        public readonly string $deptName,
        public readonly int $orderNum,
        public readonly ?string $leader,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly string $status,
        public readonly string $delFlag,
        public readonly ?string $parentName,
        public readonly ?string $createBy,
        public readonly ?string $createTime,
        public readonly ?string $updateBy,
        public readonly ?string $updateTime,
        public array $children = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['dept_id'],
            isset($row['parent_id']) ? (int) $row['parent_id'] : null,
            (string) ($row['ancestors'] ?? ''),
            (string) ($row['dept_name'] ?? ''),
            (int) ($row['order_num'] ?? 0),
            self::nullableString($row['leader'] ?? null),
            self::nullableString($row['phone'] ?? null),
            self::nullableString($row['email'] ?? null),
            (string) ($row['status'] ?? '0'),
            (string) ($row['del_flag'] ?? '0'),
            self::nullableString($row['parent_name'] ?? null),
            self::nullableString($row['create_by'] ?? null),
            self::nullableString($row['create_time'] ?? null),
            self::nullableString($row['update_by'] ?? null),
            self::nullableString($row['update_time'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'deptId' => $this->deptId,
            'parentId' => $this->parentId,
            'ancestors' => $this->ancestors,
            'deptName' => $this->deptName,
            'orderNum' => $this->orderNum,
            'leader' => $this->leader,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status,
            'delFlag' => $this->delFlag,
            'parentName' => $this->parentName,
            'createBy' => $this->createBy,
            'createTime' => $this->createTime,
            'updateBy' => $this->updateBy,
            'updateTime' => $this->updateTime,
            'children' => array_map(
                static fn (SysDept $dept): array => $dept->toArray(),
                $this->children,
            ),
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
