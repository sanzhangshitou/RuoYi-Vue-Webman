<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\dto\SystemConfigInput;
use app\entity\system\LoginUser;
use app\service\system\ConfigService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemConfigController
{
    public function __construct(
        private readonly ConfigService $configService = new ConfigService(),
    ) {
    }

    #[RequiresPermission('system:config:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $page = PageRequest::fromQuery($query);
        $result = $this->configService->paginate($query, $page);
        $rows = array_map(static fn ($config): array => $config->toArray(), $result['rows']);

        return json(ApiResult::table($rows, $result['total']));
    }

    #[RequiresPermission('system:config:query')]
    public function getInfo(int $configId): Response
    {
        $config = $this->configService->findById($configId);
        if ($config === null) {
            throw new BusinessException('参数配置不存在');
        }

        return json(ApiResult::success($config->toArray()));
    }

    public function getConfigKey(string $configKey): Response
    {
        return json(ApiResult::success($this->configService->getValueByKey($configKey)));
    }

    #[RequiresPermission('system:config:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->configService->create(
            SystemConfigInput::fromArray($input),
            $loginUser->username,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:config:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->configService->update(
            SystemConfigInput::fromArray($input),
            $loginUser->username,
        );

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:config:remove')]
    public function remove(string $configIds): Response
    {
        $ids = array_map(
            static fn (string $value): int => (int) trim($value),
            explode(',', $configIds),
        );
        $this->configService->delete($ids);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:config:remove')]
    public function refreshCache(): Response
    {
        $this->configService->resetCache();

        return json(ApiResult::success());
    }
}
