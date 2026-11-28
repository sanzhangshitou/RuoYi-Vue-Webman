<?php

declare(strict_types=1);

namespace app\controller\monitor;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\service\monitor\OperLogService;
use support\Request;
use support\Response;

final class SysOperlogController
{
    public function __construct(
        private readonly OperLogService $service = new OperLogService(),
    ) {
    }

    #[RequiresPermission('monitor:operlog:list')]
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

    #[RequiresPermission('monitor:operlog:remove')]
    public function remove(string $operIds): Response
    {
        $this->service->delete(array_map('intval', explode(',', $operIds)));

        return json(ApiResult::success());
    }

    #[RequiresPermission('monitor:operlog:remove')]
    public function clean(): Response
    {
        $this->service->clean();

        return json(ApiResult::success());
    }
}
