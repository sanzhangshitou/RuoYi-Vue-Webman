<?php

declare(strict_types=1);

namespace app\controller\system;

use app\common\ApiResult;
use app\dto\UserInput;
use app\entity\system\LoginUser;
use app\service\common\FileStorageService;
use app\service\system\TokenService;
use app\service\system\UserService;
use support\exception\BusinessException;
use support\Request;
use support\Response;
use Webman\Http\UploadFile;

final class SysProfileController
{
    public function __construct(
        private readonly UserService $userService = new UserService(),
        private readonly TokenService $tokenService = new TokenService(),
        private readonly FileStorageService $storage = new FileStorageService(),
    ) {
    }

    public function profile(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;

        return json(ApiResult::successWith($this->userService->getProfile($loginUser)));
    }

    public function updateProfile(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $user = $this->userService->updateProfile(UserInput::fromArray($input), $loginUser);
        $refreshed = new LoginUser(
            $loginUser->jti,
            $loginUser->userId,
            $loginUser->deptId,
            $loginUser->username,
            $loginUser->ipaddr,
            $loginUser->loginLocation,
            $loginUser->browser,
            $loginUser->os,
            $loginUser->loginTime,
            $loginUser->expireTime,
            $loginUser->permissions,
            $user,
        );
        $this->tokenService->saveLoginUser($refreshed);

        return json(ApiResult::success());
    }

    public function updatePassword(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $oldPassword = (string) ($input['oldPassword'] ?? '');
        $newPassword = (string) ($input['newPassword'] ?? '');
        if ($oldPassword === '' || $newPassword === '') {
            throw new BusinessException('旧密码和新密码不能为空');
        }
        $this->userService->changeOwnPassword($oldPassword, $newPassword, $loginUser);

        return json(ApiResult::success());
    }

    public function avatar(Request $request): Response
    {
        $file = $request->file('avatarfile');
        if (!$file instanceof UploadFile) {
            throw new BusinessException('请选择头像文件');
        }
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $stored = $this->storage->storeImage($file, 'avatar');
        $oldAvatar = $loginUser->user->avatar;
        $this->userService->updateAvatar($loginUser->userId, $stored['url']);
        $this->storage->deleteByUrl($oldAvatar);

        $user = $this->userService->findById($loginUser->userId);
        if ($user !== null) {
            $request->loginUser = new LoginUser(
                $loginUser->jti,
                $loginUser->userId,
                $loginUser->deptId,
                $loginUser->username,
                $loginUser->ipaddr,
                $loginUser->loginLocation,
                $loginUser->browser,
                $loginUser->os,
                $loginUser->loginTime,
                $loginUser->expireTime,
                $loginUser->permissions,
                $user,
            );
            $this->tokenService->saveLoginUser($request->loginUser);
        }

        return json(ApiResult::successWith(['imgUrl' => $stored['url']]));
    }
}
