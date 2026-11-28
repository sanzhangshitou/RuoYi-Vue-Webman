<?php

declare(strict_types=1);

namespace app\entity\monitor;

final class SysLogininfor
{
    public function __construct(
        public readonly int $infoId,
        public readonly string $userName,
        public readonly string $ipaddr,
        public readonly string $loginLocation,
        public readonly string $browser,
        public readonly string $os,
        public readonly string $status,
        public readonly string $msg,
        public readonly ?string $loginTime,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['info_id'],
            (string) ($row['user_name'] ?? ''),
            (string) ($row['ipaddr'] ?? ''),
            (string) ($row['login_location'] ?? ''),
            (string) ($row['browser'] ?? ''),
            (string) ($row['os'] ?? ''),
            (string) ($row['status'] ?? ''),
            (string) ($row['msg'] ?? ''),
            isset($row['login_time']) ? (string) $row['login_time'] : null,
        );
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'infoId' => $this->infoId,
            'userName' => $this->userName,
            'ipaddr' => $this->ipaddr,
            'loginLocation' => $this->loginLocation,
            'browser' => $this->browser,
            'os' => $this->os,
            'status' => $this->status,
            'msg' => $this->msg,
            'loginTime' => $this->loginTime,
        ];
    }
}
