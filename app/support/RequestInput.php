<?php

declare(strict_types=1);

namespace app\support;

use support\Request;

final class RequestInput
{
    public static function value(Request $request, string $key, mixed $default = null): mixed
    {
        $post = $request->post();
        if (is_array($post) && array_key_exists($key, $post)) {
            return $post[$key];
        }

        return $request->get($key, $default);
    }

    /**
     * Accepts JSON arrays, repeated query arrays, and comma-separated strings.
     *
     * @return list<int>
     */
    public static function intList(mixed $value): array
    {
        if (is_string($value)) {
            $value = $value === '' ? [] : explode(',', $value);
        }
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $value),
            static fn (int $id): bool => $id > 0,
        )));
    }
}
