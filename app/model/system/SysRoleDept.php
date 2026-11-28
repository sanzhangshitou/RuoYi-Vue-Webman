<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;

/**
 * Pivot table binding custom data-scope departments to roles. Composite key, no auto increment.
 *
 * @property int $role_id
 * @property int $dept_id
 */
final class SysRoleDept extends BaseModel
{
    public const TABLE = TableName::SYS_ROLE_DEPT;

    protected $table = self::TABLE;
    protected $primaryKey = 'role_id';
    public $incrementing = false;
    protected $fillable = ['role_id', 'dept_id'];
}
