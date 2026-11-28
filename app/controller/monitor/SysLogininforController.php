<?php

declare(strict_types=1);

namespace app\controller\monitor;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\service\monitor\LoginLogService;
use app\service\system\LoginAttemptService;
use support\Request;
use support\Response;

final class SysLogininforController
{
    public function __construct(
        private readonly LoginLogService $service = new LoginLogService(),
    ) {
    }

    #[RequiresPermission('monitor:logininfor:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $result = $this->service->paginate($query, PageRequest::fromQuery($query));

        return json(ApiResult::table(
            array_map(static fn ($item): array => $item->toArray(), $result['rows']),
            $result['total'],
        ));
    }

    #[RequiresPermission('monitor:logininfor:remove')]
    public function remove(string $infoIds): Response
    {
        $this->service->delete(array_map('intval', explode(',', $infoIds)));

        return json(ApiResult::success());
    }

    #[RequiresPermission('monitor:logininfor:remove')]
    public function clean(): Response
    {
        $this->service->clean();

        return json(ApiResult::success());
    }

    #[RequiresPermission('monitor:logininfor:unlock')]
    public function unlock(string $userName): Response
    {
        (new LoginAttemptService())->clear($userName);

        return json(ApiResult::success());
    }
}
