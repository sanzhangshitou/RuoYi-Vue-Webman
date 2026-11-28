<?php

declare(strict_types=1);

namespace app\service\monitor;

use app\dto\PageRequest;
use app\service\system\TokenService;

final class OnlineUserService
{
    public function __construct(
        private readonly TokenService $tokenService = new TokenService(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $ipaddr = trim((string) ($filters['ipaddr'] ?? ''));
        $userName = trim((string) ($filters['userName'] ?? ''));
        $users = array_values(array_filter(
            $this->tokenService->listOnlineUsers(),
            static fn (array $user): bool => (
                $ipaddr === '' || str_contains($user['ipaddr'], $ipaddr)
            ) && (
                $userName === '' || str_contains($user['userName'], $userName)
            ),
        ));

        return [
            'rows' => array_slice($users, $page->offset(), $page->pageSize),
            'total' => count($users),
        ];
    }

    public function forceLogout(string $tokenId): void
    {
        $this->tokenService->forceLogout($tokenId);
    }
}
