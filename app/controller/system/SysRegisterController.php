<?php

declare(strict_types=1);

namespace app\controller\system;

use app\common\ApiResult;
use app\dto\LoginBody;
use app\service\system\RegisterService;
use support\Request;
use support\Response;

final class SysRegisterController
{
    public function __construct(
        private readonly RegisterService $service = new RegisterService(),
    ) {
    }

    public function register(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        $this->service->register(LoginBody::fromArray($input), $request);

        return json(ApiResult::success());
    }
}
