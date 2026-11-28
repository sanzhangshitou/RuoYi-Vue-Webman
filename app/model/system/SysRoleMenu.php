<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;

/**
 * Pivot table granting menus to roles. Composite key, no auto increment.
 *
 * @property int $role_id
 * @property int $menu_id
 */
final class SysRoleMenu extends BaseModel
{
    public const TABLE = TableName::SYS_ROLE_MENU;

    protected $table = self::TABLE;
    protected $primaryKey = 'role_id';
    public $incrementing = false;
    protected $fillable = ['role_id', 'menu_id'];
}
