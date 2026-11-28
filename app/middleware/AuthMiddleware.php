<?php

declare(strict_types=1);

namespace app\middleware;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\entity\system\LoginUser;
use app\repository\monitor\OperLogRepository;
use app\service\system\PermissionService;
use app\service\system\TokenService;
use ReflectionClass;
use ReflectionMethod;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

final class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $loginUser = (new TokenService())->getLoginUser($request);
        if ($loginUser === null) {
            return json(ApiResult::error('认证失败，无法访问系统资源', 401));
        }

        $request->loginUser = $loginUser;
        $permissions = $this->requiredPermissions($request);
        $permissionService = new PermissionService();
        foreach ($permissions as $permission) {
            if (!$permissionService->hasPermission($loginUser, $permission)) {
                return json(ApiResult::error('没有权限，请联系管理员授权', 403));
            }
        }
        $permission = implode(',', $permissions);

        $startedAt = microtime(true);
        try {
            $response = $handler($request);
            $this->recordOperation($request, $loginUser, $permission, $response, $startedAt);

            return $response;
        } catch (Throwable $exception) {
            $this->recordOperation($request, $loginUser, $permission, null, $startedAt, $exception);
            throw $exception;
        }
    }

    /**
     * @return list<string>
     */
    private function requiredPermissions(Request $request): array
    {
        $callback = $request->route?->getCallback();
        if (!is_array($callback) || count($callback) < 2 || !is_string($callback[0])) {
            return [];
        }

        $controller = $callback[0];
        $method = (string) $callback[1];
        if (!class_exists($controller) || !method_exists($controller, $method)) {
            return [];
        }

        $permissions = [];
        $classAttributes = (new ReflectionClass($controller))
            ->getAttributes(RequiresPermission::class);
        $methodAttributes = (new ReflectionMethod($controller, $method))
            ->getAttributes(RequiresPermission::class);

        foreach ([...$classAttributes, ...$methodAttributes] as $attribute) {
            /** @var RequiresPermission $instance */
            $instance = $attribute->newInstance();
            $permission = trim($instance->permission);
            if ($permission !== '') {
                $permissions[] = $permission;
            }
        }

        return array_values(array_unique($permissions));
    }

    private function recordOperation(
        Request $request,
        LoginUser $loginUser,
        string $permission,
        ?Response $response,
        float $startedAt,
        ?Throwable $exception = null,
    ): void {
        $writeMethod = in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $loggedRead = str_starts_with($request->path(), '/monitor/logininfor/unlock/');
        if (!$writeMethod && !$loggedRead) {
            return;
        }

        $result = $response === null ? [] : json_decode($response->rawBody(), true);
        $resultCode = is_array($result) ? (int) ($result['code'] ?? 200) : 200;
        $parameters = $this->sanitize($request->post());
        $dept = $loginUser->user->dept;

        (new OperLogRepository())->record([
            'title' => $this->title($permission, $request->path()),
            'business_type' => $this->businessType($request),
            'method' => $request->method() . ' ' . $request->path(),
            'request_method' => $request->method(),
            'operator_type' => 1,
            'oper_name' => $loginUser->username,
            'dept_name' => is_array($dept) ? (string) ($dept['deptName'] ?? '') : '',
            'oper_url' => $request->path(),
            'oper_ip' => $request->getRealIp(),
            'oper_location' => $loginUser->loginLocation,
            'oper_param' => mb_substr(json_encode(
                $parameters,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ) ?: '{}', 0, 2000),
            'json_result' => is_array($result)
                ? mb_substr(json_encode([
                    'code' => $result['code'] ?? null,
                    'msg' => $result['msg'] ?? '',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}', 0, 2000)
                : '',
            'status' => $exception !== null || $resultCode !== 200 ? 1 : 0,
            'error_msg' => $exception?->getMessage()
                ?? (is_array($result) && $resultCode !== 200 ? (string) ($result['msg'] ?? '') : ''),
            'oper_time' => date('Y-m-d H:i:s'),
            'cost_time' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);
    }

    private function businessType(Request $request): int
    {
        return match ($request->method()) {
            'POST' => 1,
            'PUT', 'PATCH' => 2,
            'DELETE' => 3,
            default => 0,
        };
    }

    private function title(string $permission, string $path): string
    {
        return match (true) {
            str_starts_with($permission, 'system:config') => '参数管理',
            str_starts_with($permission, 'system:post') => '岗位管理',
            str_starts_with($permission, 'system:dict') => '字典管理',
            str_starts_with($permission, 'system:notice') => '通知公告',
            str_starts_with($permission, 'system:dept') => '部门管理',
            str_starts_with($permission, 'system:menu') => '菜单管理',
            str_starts_with($permission, 'system:role') => '角色管理',
            str_starts_with($permission, 'system:user:profile') => '个人信息',
            str_starts_with($permission, 'system:user') => '用户管理',
            str_starts_with($permission, 'monitor:logininfor') => '登录日志',
            str_starts_with($permission, 'monitor:operlog') => '操作日志',
            str_starts_with($permission, 'monitor:online') => '在线用户',
            str_contains($path, '/system/user/profile') => '个人信息',
            str_starts_with($path, '/common/') => '文件管理',
            default => '后台操作',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitize(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $sensitive = ['password', 'oldpassword', 'newpassword', 'token', 'secret', 'authorization'];
        $result = [];
        foreach ($value as $key => $item) {
            if (in_array(strtolower((string) $key), $sensitive, true)) {
                $result[$key] = '***';
            } elseif (is_array($item)) {
                $result[$key] = $this->sanitize($item);
            } else {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
