<?php

declare(strict_types=1);

namespace app\common;

/**
 * RuoYi AjaxResult-compatible response payload.
 */
final class ApiResult
{
    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    public static function successWith(array $extra = [], string $msg = '操作成功'): array
    {
        $result = self::success(null, $msg);

        return array_merge($result, $extra);
    }

    /**
     * @return array<string, mixed>
     */
    public static function success(mixed $data = null, string $msg = '操作成功'): array
    {
        $result = [
            'code' => 200,
            'msg' => $msg,
        ];

        if ($data !== null) {
            $result['data'] = $data;
        }

        return $result;
    }

    /**
     * @param array<string, mixed>|null $data
     *
     * @return array<string, mixed>
     */
    public static function error(string $msg = '操作失败', int $code = 500, ?array $data = null): array
    {
        $result = [
            'code' => $code,
            'msg' => $msg,
        ];

        if ($data !== null) {
            $result['data'] = $data;
        }

        return $result;
    }

    /**
     * @param array<int, mixed> $rows
     *
     * @return array{code: int, msg: string, rows: array<int, mixed>, total: int}
     */
    public static function table(array $rows, int $total, string $msg = '查询成功'): array
    {
        return [
            'code' => 200,
            'msg' => $msg,
            'rows' => $rows,
            'total' => $total,
        ];
    }
}
