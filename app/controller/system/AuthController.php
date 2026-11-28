<?php

declare(strict_types=1);

namespace app\controller\system;

use app\common\ApiResult;
use app\dto\LoginBody;
use app\entity\system\LoginUser;
use app\repository\system\UserRepository;
use app\service\system\AuthService;
use app\service\system\MenuService;
use support\Request;
use support\Response;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService = new AuthService(),
        private readonly MenuService $menuService = new MenuService(),
    ) {
    }

    public function login(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        $token = $this->authService->login(LoginBody::fromArray($input), $request);

        return json(ApiResult::successWith(['token' => $token]));
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout($request);

        return json(ApiResult::success(null, '退出成功'));
    }

    public function getInfo(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $loginUser = $this->authService->refreshLoginUser($loginUser);
        $roles = array_values(array_unique(array_map(
            static fn ($role): string => $role->roleKey,
            $loginUser->user->roles,
        )));

        return json(ApiResult::successWith([
            'user' => $loginUser->user->toArray(),
            'roles' => $roles,
            'permissions' => $loginUser->permissions,
            'pwdChrtype' => $this->authService->getPasswordCharacterRule(),
            'isDefaultModifyPwd' => $this->authService->shouldRemindInitialPassword(
                $loginUser->user->pwdUpdateDate,
            ),
            'isPasswordExpired' => $this->authService->isPasswordExpired(
                $loginUser->user->pwdUpdateDate,
            ),
        ]));
    }

    public function getRouters(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::success($this->menuService->getRouters($loginUser->user)));
    }

    public function unlockScreen(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        /** @var array<string, mixed> $input */
        $input = $request->post();
        $password = (string) ($input['password'] ?? '');
        if ($password === '') {
            return json(ApiResult::error('密码不能为空'));
        }
        $user = (new UserRepository())->findByUsername($loginUser->username);
        if ($user === null) {
            return json(ApiResult::error('服务器超时，请重新登录'));
        }
        if (!password_verify($password, $user->password)) {
            return json(ApiResult::error('密码错误，请重新输入'));
        }

        return json(ApiResult::success(null, '解锁成功'));
    }
}
