<?php

declare(strict_types=1);

namespace app\model\common;

use support\Model;

/**
 * Base class for all RuoYi Eloquent models.
 *
 * RuoYi tables use snake_case columns and manage create_time/update_time in the
 * application layer, so Eloquent timestamps are disabled here and every subclass
 * declares a TABLE constant referencing TableName plus its own $fillable/$casts.
 */
abstract class BaseModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $keyType = 'int';

    public $incrementing = true;
}
