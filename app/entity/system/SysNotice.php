<?php

declare(strict_types=1);

namespace app\entity\system;

final class SysNotice
{
    public function __construct(
        public readonly int $noticeId,
        public readonly string $noticeTitle,
        public readonly string $noticeType,
        public readonly ?string $noticeContent,
        public readonly string $status,
        public readonly ?string $createBy,
        public readonly ?string $createTime,
        public readonly ?string $updateBy,
        public readonly ?string $updateTime,
        public readonly ?string $remark,
        public readonly bool $isRead = false,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['notice_id'],
            (string) ($row['notice_title'] ?? ''),
            (string) ($row['notice_type'] ?? ''),
            self::nullableString($row['notice_content'] ?? null),
            (string) ($row['status'] ?? '0'),
            self::nullableString($row['create_by'] ?? null),
            self::nullableString($row['create_time'] ?? null),
            self::nullableString($row['update_by'] ?? null),
            self::nullableString($row['update_time'] ?? null),
            self::nullableString($row['remark'] ?? null),
            (bool) ($row['is_read'] ?? false),
        );
    }

    /**
     * @return array<string, int|bool|string|null>
     */
    public function toArray(bool $includeContent = true): array
    {
        $data = [
            'noticeId' => $this->noticeId,
            'noticeTitle' => $this->noticeTitle,
            'noticeType' => $this->noticeType,
            'status' => $this->status,
            'createBy' => $this->createBy,
            'createTime' => $this->createTime,
            'updateBy' => $this->updateBy,
            'updateTime' => $this->updateTime,
            'remark' => $this->remark,
            'isRead' => $this->isRead,
        ];
        if ($includeContent) {
            $data['noticeContent'] = $this->noticeContent;
        }

        return $data;
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
