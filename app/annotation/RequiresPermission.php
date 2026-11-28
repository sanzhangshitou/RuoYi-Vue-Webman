<?php

declare(strict_types=1);

namespace app\annotation;

use Attribute;

/**
 * Declares a permission required to execute a controller action.
 *
 * Multiple attributes are combined with AND semantics.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class RequiresPermission
{
    public function __construct(
        public readonly string $permission,
    ) {
    }
}
