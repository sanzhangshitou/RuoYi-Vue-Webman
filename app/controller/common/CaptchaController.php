<?php

declare(strict_types=1);

namespace app\controller\common;

use app\common\ApiResult;
use app\service\common\CaptchaService;
use support\Response;

final class CaptchaController
{
    public function __construct(
        private readonly CaptchaService $captchaService = new CaptchaService(),
    ) {
    }

    public function image(): Response
    {
        $enabled = $this->captchaService->isEnabled();
        if (!$enabled) {
            return json(ApiResult::successWith(['captchaEnabled' => false]));
        }

        $captcha = $this->captchaService->generate();

        return json(ApiResult::successWith([
            'captchaEnabled' => true,
            'uuid' => $captcha['uuid'],
            'img' => $captcha['img'],
        ]));
    }
}
