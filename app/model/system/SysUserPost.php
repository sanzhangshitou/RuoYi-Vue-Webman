<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;

/**
 * Pivot table assigning posts to users. Composite key, no auto increment.
 *
 * @property int $user_id
 * @property int $post_id
 */
final class SysUserPost extends BaseModel
{
    public const TABLE = TableName::SYS_USER_POST;

    protected $table = self::TABLE;
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $fillable = ['user_id', 'post_id'];
}
