<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Job post table. Categorises users and supports post-based filtering.
 *
 * @property int $post_id
 * @property string $post_code
 * @property string $post_name
 * @property int $post_sort
 * @property string $status
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read Collection<int, SysUser> $users
 */
final class SysPost extends BaseModel
{
    public const TABLE = TableName::SYS_POST;

    protected $table = self::TABLE;
    protected $primaryKey = 'post_id';
    protected $fillable = [
        'post_id',
        'post_code',
        'post_name',
        'post_sort',
        'status',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'post_id' => 'integer',
        'post_sort' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            SysUser::class,
            TableName::SYS_USER_POST,
            'post_id',
            'user_id',
        );
    }
}
