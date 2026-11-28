<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Department table. Self-referencing tree used by data scopes and org structure.
 *
 * @property int $dept_id
 * @property int|null $parent_id
 * @property string|null $ancestors
 * @property string|null $dept_name
 * @property int|null $order_num
 * @property string|null $leader
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $status
 * @property string|null $del_flag
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property-read SysDept|null $parent
 * @property-read Collection<int, SysDept> $children
 * @property-read Collection<int, SysUser> $users
 */
final class SysDept extends BaseModel
{
    public const TABLE = TableName::SYS_DEPT;

    protected $table = self::TABLE;
    protected $primaryKey = 'dept_id';
    protected $fillable = [
        'dept_id',
        'parent_id',
        'ancestors',
        'dept_name',
        'order_num',
        'leader',
        'phone',
        'email',
        'status',
        'del_flag',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
    ];
    protected $casts = [
        'dept_id' => 'integer',
        'parent_id' => 'integer',
        'order_num' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'dept_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'dept_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(SysUser::class, 'dept_id', 'dept_id');
    }
}
