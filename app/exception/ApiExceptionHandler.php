<?php

declare(strict_types=1);

namespace app\exception;

use app\common\ApiResult;
use support\Log;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;

final class ApiExceptionHandler extends \support\exception\Handler
{
    public function render(Request $request, Throwable $exception): Response
    {
        if (method_exists($exception, 'render')) {
            $response = $exception->render($request);
            if ($response !== null) {
                return $response;
            }
        }

        $this->report($exception);
        $message = config('app.debug')
            ? $exception->getMessage()
            : '系统异常，请联系管理员';

        Log::error('api.unhandled_exception', [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'path' => $request->path(),
        ]);

        return json(ApiResult::error($message));
    }
}
