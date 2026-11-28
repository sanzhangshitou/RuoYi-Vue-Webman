<?php

declare(strict_types=1);

namespace app\dto;

final class LoginBody
{
    public function __construct(
        public readonly string $username,
        public readonly string $password,
        public readonly string $code,
        public readonly string $uuid,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            trim((string) ($input['username'] ?? '')),
            (string) ($input['password'] ?? ''),
            trim((string) ($input['code'] ?? '')),
            trim((string) ($input['uuid'] ?? '')),
        );
    }
}
