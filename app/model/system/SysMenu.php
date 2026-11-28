<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Menu and permission table. Self-referencing tree backing dynamic routes and buttons.
 *
 * @property int $menu_id
 * @property string $menu_name
 * @property int|null $parent_id
 * @property int|null $order_num
 * @property string|null $path
 * @property string|null $component
 * @property string|null $query
 * @property string|null $route_name
 * @property int|null $is_frame
 * @property int|null $is_cache
 * @property string|null $menu_type
 * @property string|null $visible
 * @property string|null $status
 * @property string|null $perms
 * @property string|null $icon
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read SysMenu|null $parent
 * @property-read Collection<int, SysMenu> $children
 * @property-read Collection<int, SysRole> $roles
 */
final class SysMenu extends BaseModel
{
    public const TABLE = TableName::SYS_MENU;

    protected $table = self::TABLE;
    protected $primaryKey = 'menu_id';
    protected $fillable = [
        'menu_id',
        'menu_name',
        'parent_id',
        'order_num',
        'path',
        'component',
        'query',
        'route_name',
        'is_frame',
        'is_cache',
        'menu_type',
        'visible',
        'status',
        'perms',
        'icon',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'menu_id' => 'integer',
        'parent_id' => 'integer',
        'order_num' => 'integer',
        'is_frame' => 'integer',
        'is_cache' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'menu_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'menu_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            SysRole::class,
            TableName::SYS_ROLE_MENU,
            'menu_id',
            'role_id',
        );
    }
}
