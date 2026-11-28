<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\LoginBody;
use app\entity\system\LoginUser;
use app\repository\monitor\LoginLogRepository;
use app\repository\system\UserRepository;
use app\service\common\CaptchaService;
use app\support\IpMatcher;
use support\exception\BusinessException;
use Throwable;
use Webman\Http\Request;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $userRepository = new UserRepository(),
        private readonly PermissionService $permissionService = new PermissionService(),
        private readonly ConfigService $configService = new ConfigService(),
        private readonly CaptchaService $captchaService = new CaptchaService(),
        private readonly TokenService $tokenService = new TokenService(),
        private readonly LoginLogRepository $loginLogRepository = new LoginLogRepository(),
        private readonly IpMatcher $ipMatcher = new IpMatcher(),
        private readonly LoginAttemptService $loginAttemptService = new LoginAttemptService(),
    ) {
    }

    public function login(LoginBody $body, Request $request): string
    {
        try {
            $this->captchaService->validate($body->code, $body->uuid);
            $this->preCheck($body->username, $body->password, $request);

            $user = $this->userRepository->findByUsername($body->username);
            if ($user === null) {
                throw new BusinessException('用户不存在/密码错误');
            }
            if ($user->delFlag === '2') {
                throw new BusinessException('对不起，您的账号已被删除');
            }
            if ($user->status === '1') {
                throw new BusinessException('对不起，您的账号已停用');
            }
            $this->loginAttemptService->assertNotLocked($body->username);
            if ($user->password === '' || !password_verify($body->password, $user->password)) {
                $this->loginAttemptService->fail($body->username);
                throw new BusinessException('用户不存在/密码错误');
            }
            $this->loginAttemptService->clear($body->username);

            $roleData = $this->permissionService->attachRoles($user);
            $permissions = $this->permissionService->getMenuPermissions($user, $roleData['roles']);
            $token = $this->tokenService->createToken($user, $request, $permissions);
            $this->userRepository->updateLoginInfo($user->userId, $request->getRealIp(), date('Y-m-d H:i:s'));
        } catch (Throwable $exception) {
            $this->recordLogin((string) ($body->username ?? ''), '1', $request, $exception->getMessage());
            throw $exception;
        }

        $this->recordLogin($body->username, '0', $request, '登录成功');

        return $token;
    }

    /**
     * Refresh user, role and permission data for getInfo.
     */
    public function refreshLoginUser(LoginUser $loginUser): LoginUser
    {
        $user = $this->userRepository->findById($loginUser->userId);
        if ($user === null) {
            throw new BusinessException('登录用户不存在', 401);
        }
        if ($user->delFlag === '2') {
            throw new BusinessException('对不起，您的账号已被删除', 401);
        }
        if ($user->status === '1') {
            throw new BusinessException('对不起，您的账号已停用', 401);
        }

        $roleData = $this->permissionService->attachRoles($user);
        $permissions = $this->permissionService->getMenuPermissions($user, $roleData['roles']);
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
            $permissions,
            $user,
        );
        $this->tokenService->saveLoginUser($refreshed);

        return $refreshed;
    }

    public function logout(Request $request): void
    {
        $this->tokenService->revoke($request);
    }

    public function getPasswordCharacterRule(): string
    {
        $value = $this->configService->getValueByKey('sys.account.chrtype');

        return $value === '' ? '0' : $value;
    }

    public function shouldRemindInitialPassword(?string $pwdUpdateDate): bool
    {
        $value = $this->configService->getValueByKey('sys.account.initPasswordModify');

        return $value === '1' && $pwdUpdateDate === null;
    }

    public function isPasswordExpired(?string $pwdUpdateDate): bool
    {
        $days = (int) $this->configService->getValueByKey('sys.account.passwordValidateDays');
        if ($days <= 0) {
            return false;
        }
        if ($pwdUpdateDate === null || $pwdUpdateDate === '') {
            return true;
        }

        $updatedAt = strtotime($pwdUpdateDate);
        if ($updatedAt === false) {
            return true;
        }

        return (int) floor((time() - $updatedAt) / 86400) > $days;
    }

    private function preCheck(string $username, string $password, Request $request): void
    {
        if ($username === '' || $password === '') {
            throw new BusinessException('用户不存在/密码错误');
        }

        $config = (array) config('ruoyi.user', []);
        if (
            mb_strlen($username) < (int) ($config['username_min_length'] ?? 2)
            || mb_strlen($username) > (int) ($config['username_max_length'] ?? 20)
            || mb_strlen($password) < (int) ($config['password_min_length'] ?? 5)
            || mb_strlen($password) > (int) ($config['password_max_length'] ?? 20)
        ) {
            throw new BusinessException('用户不存在/密码错误');
        }

        $blackList = $this->configService->getValueByKey('sys.login.blackIPList');
        if ($this->ipMatcher->matches($blackList, $request->getRealIp())) {
            throw new BusinessException('很遗憾，访问IP已被列入系统黑名单');
        }
    }

    private function recordLogin(string $username, string $status, Request $request, string $message): void
    {
        $userAgent = (string) $request->header('user-agent', '');
        $this->loginLogRepository->record([
            'userName' => mb_substr($username, 0, 50),
            'status' => $status,
            'ipaddr' => $request->getRealIp(),
            'loginLocation' => '',
            'browser' => mb_substr($this->detectBrowser($userAgent), 0, 50),
            'os' => mb_substr($this->detectOs($userAgent), 0, 50),
            'msg' => mb_substr($message, 0, 255),
        ]);
    }

    private function detectBrowser(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Unknown',
        };
    }

    private function detectOs(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown',
        };
    }
}
