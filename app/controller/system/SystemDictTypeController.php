<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\DictTypeInput;
use app\dto\PageRequest;
use app\entity\system\LoginUser;
use app\service\system\DictService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemDictTypeController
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
        $result = $this->dictService->paginateTypes($query, PageRequest::fromQuery($query));
        $rows = array_map(static fn ($type): array => $type->toArray(), $result['rows']);

        return json(ApiResult::table($rows, $result['total']));
    }

    #[RequiresPermission('system:dict:query')]
    public function getInfo(int $dictId): Response
    {
        $type = $this->dictService->findTypeById($dictId);
        if ($type === null) {
            throw new BusinessException('字典类型不存在');
        }

        return json(ApiResult::success($type->toArray()));
    }

    #[RequiresPermission('system:dict:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->dictService->createType(DictTypeInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dict:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->dictService->updateType(DictTypeInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dict:remove')]
    public function remove(string $dictIds): Response
    {
        $this->dictService->deleteTypes($this->parseIds($dictIds));

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:dict:remove')]
    public function refreshCache(): Response
    {
        $this->dictService->resetCache();

        return json(ApiResult::success());
    }

    public function optionSelect(): Response
    {
        $types = array_map(
            static fn ($type): array => $type->toArray(),
            $this->dictService->findAllTypes(),
        );

        return json(ApiResult::success($types));
    }

    /**
     * @return list<int>
     */
    private function parseIds(string $ids): array
    {
        return array_map(static fn (string $id): int => (int) trim($id), explode(',', $ids));
    }
}
