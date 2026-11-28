<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;

/**
 * Pivot table assigning roles to users. Composite key, no auto increment.
 *
 * @property int $user_id
 * @property int $role_id
 */
final class SysUserRole extends BaseModel
{
    public const TABLE = TableName::SYS_USER_ROLE;

    protected $table = self::TABLE;
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $fillable = ['user_id', 'role_id'];
}
