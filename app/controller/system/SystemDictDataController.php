<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\DictDataInput;
use app\dto\PageRequest;
use app\entity\system\LoginUser;
use app\service\system\DictService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemDictDataController
{
    public function __construct(
        private readonly DictService $dictService = new DictService(),
    ) {
    }

    #[RequiresPermission('system:dict:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $result = $this->dictService->paginateData($query, PageRequest::fromQuery($query));
        $rows = array_map(static fn ($data): array => $data->toArray(), $result['rows']);

        return json(ApiResult::table($rows, $result['total']));
    }

    #[RequiresPermission('system:dict:query')]
    public function getInfo(int $dictCode): Response
    {
        $data = $this->dictService->findDataById($dictCode);
        if ($data === null) {
            throw new BusinessException('字典数据不存在');
        }

        return json(ApiResult::success($data->toArray()));
    }

    public function byType(string $dictType): Response
    {
        return json(ApiResult::success($this->dictService->findDataByType($dictType)));
    }

    #[RequiresPermission('system:dict:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->dictService->createData(DictDataInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dict:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->dictService->updateData(DictDataInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dict:remove')]
    public function remove(string $dictCodes): Response
    {
        $dictCodes = array_map(
            static fn (string $id): int => (int) trim($id),
            explode(',', $dictCodes),
        );
        $this->dictService->deleteData($dictCodes);

        return json(ApiResult::success());
    }
}
