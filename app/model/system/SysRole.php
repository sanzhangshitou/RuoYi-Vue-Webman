<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Role table. Holds permission scope and links users, menus and departments.
 *
 * @property int $role_id
 * @property string $role_name
 * @property string $role_key
 * @property int $role_sort
 * @property string|null $data_scope
 * @property bool|null $menu_check_strictly
 * @property bool|null $dept_check_strictly
 * @property string $status
 * @property string|null $del_flag
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read Collection<int, SysUser> $users
 * @property-read Collection<int, SysMenu> $menus
 * @property-read Collection<int, SysDept> $depts
 */
final class SysRole extends BaseModel
{
    public const TABLE = TableName::SYS_ROLE;

    protected $table = self::TABLE;
    protected $primaryKey = 'role_id';
    protected $fillable = [
        'role_id',
        'role_name',
        'role_key',
        'role_sort',
        'data_scope',
        'menu_check_strictly',
        'dept_check_strictly',
        'status',
        'del_flag',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'role_id' => 'integer',
        'role_sort' => 'integer',
        'menu_check_strictly' => 'boolean',
        'dept_check_strictly' => 'boolean',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            SysUser::class,
            TableName::SYS_USER_ROLE,
            'role_id',
            'user_id',
        );
    }

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            SysMenu::class,
            TableName::SYS_ROLE_MENU,
            'role_id',
            'menu_id',
        );
    }

    public function depts(): BelongsToMany
    {
        return $this->belongsToMany(
            SysDept::class,
            TableName::SYS_ROLE_DEPT,
            'role_id',
            'dept_id',
        );
    }
}
