<?php

declare(strict_types=1);

namespace app\dto;

final class UserInput
{
    /**
     * @param list<int> $roleIds
     * @param list<int> $postIds
     */
    public function __construct(
        public readonly ?int $userId,
        public readonly ?int $deptId,
        public readonly string $userName,
        public readonly string $nickName,
        public readonly string $email,
        public readonly string $phonenumber,
        public readonly string $sex,
        public readonly string $password,
        public readonly string $status,
        public readonly ?string $remark,
        public readonly array $roleIds,
        public readonly array $postIds,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            isset($input['userId']) && $input['userId'] !== '' ? (int) $input['userId'] : null,
            isset($input['deptId']) && $input['deptId'] !== '' ? (int) $input['deptId'] : null,
            trim((string) ($input['userName'] ?? '')),
            trim((string) ($input['nickName'] ?? '')),
            trim((string) ($input['email'] ?? '')),
            trim((string) ($input['phonenumber'] ?? '')),
            (string) ($input['sex'] ?? '0'),
            (string) ($input['password'] ?? ''),
            (string) ($input['status'] ?? '0'),
            isset($input['remark']) ? trim((string) $input['remark']) : null,
            self::intList($input['roleIds'] ?? []),
            self::intList($input['postIds'] ?? []),
        );
    }

    /**
     * @return list<int>
     */
    private static function intList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $value)));
    }
}
