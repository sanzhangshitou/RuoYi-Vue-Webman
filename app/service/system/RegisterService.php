<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\LoginBody;
use app\repository\monitor\LoginLogRepository;
use app\repository\system\UserRepository;
use app\service\common\CaptchaService;
use support\exception\BusinessException;
use Webman\Http\Request;

final class RegisterService
{
    public function __construct(
        private readonly ConfigService $configService = new ConfigService(),
        private readonly CaptchaService $captchaService = new CaptchaService(),
        private readonly UserRepository $userRepository = new UserRepository(),
        private readonly LoginLogRepository $loginLogRepository = new LoginLogRepository(),
    ) {
    }

    public function register(LoginBody $body, Request $request): void
    {
        $enabled = filter_var(
            $this->configService->getValueByKey('sys.account.registerUser'),
            FILTER_VALIDATE_BOOLEAN,
        );
        if (!$enabled) {
            throw new BusinessException('当前系统没有开启注册功能！');
        }

        $this->captchaService->validate($body->code, $body->uuid);
        if ($body->username === '' || $body->password === '') {
            throw new BusinessException('用户名和密码不能为空');
        }
        if (mb_strlen($body->username) < 2 || mb_strlen($body->username) > 20) {
            throw new BusinessException('账户长度必须在2到20个字符之间');
        }
        if (mb_strlen($body->password) < 5 || mb_strlen($body->password) > 20) {
            throw new BusinessException('密码长度必须在5到20个字符之间');
        }
        if ($this->userRepository->findByName($body->username) !== null) {
            throw new BusinessException('注册账号已存在');
        }

        $now = date('Y-m-d H:i:s');
        $this->userRepository->insert([
            'user_name' => $body->username,
            'nick_name' => $body->username,
            'user_type' => '00',
            'email' => '',
            'phonenumber' => '',
            'sex' => '2',
            'avatar' => '',
            'password' => password_hash($body->password, PASSWORD_BCRYPT),
            'status' => '0',
            'del_flag' => '0',
            'pwd_update_date' => $now,
            'create_by' => $body->username,
            'create_time' => $now,
        ]);
        $this->loginLogRepository->record([
            'userName' => $body->username,
            'status' => '0',
            'ipaddr' => $request->getRealIp(),
            'loginLocation' => '',
            'browser' => '',
            'os' => '',
            'msg' => '注册成功',
        ]);
    }
}
