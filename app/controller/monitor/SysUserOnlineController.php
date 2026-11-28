<?php

declare(strict_types=1);

namespace app\controller\monitor;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\service\monitor\OnlineUserService;
use support\Request;
use support\Response;

final class SysUserOnlineController
{
    public function __construct(
        private readonly OnlineUserService $service = new OnlineUserService(),
    ) {
    }

    #[RequiresPermission('monitor:online:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $result = $this->service->paginate($query, PageRequest::fromQuery($query));

        return json(ApiResult::table($result['rows'], $result['total']));
    }

    #[RequiresPermission('monitor:online:forceLogout')]
    public function forceLogout(string $tokenId): Response
    {
        $this->service->forceLogout($tokenId);

        return json(ApiResult::success());
    }
}
