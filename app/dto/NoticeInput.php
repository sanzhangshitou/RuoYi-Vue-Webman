<?php

declare(strict_types=1);

namespace app\dto;

final class NoticeInput
{
    public function __construct(
        public readonly ?int $noticeId,
        public readonly string $noticeTitle,
        public readonly string $noticeType,
        public readonly string $noticeContent,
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
            isset($input['noticeId']) && $input['noticeId'] !== '' ? (int) $input['noticeId'] : null,
            trim((string) ($input['noticeTitle'] ?? '')),
            (string) ($input['noticeType'] ?? '1'),
            trim((string) ($input['noticeContent'] ?? '')),
            (string) ($input['status'] ?? '0'),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
        );
    }
}
