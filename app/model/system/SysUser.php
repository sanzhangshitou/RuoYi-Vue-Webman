<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * User account table. Owns identity, status, login metadata and role/post links.
 *
 * @property int $user_id
 * @property int|null $dept_id
 * @property string $user_name
 * @property string $nick_name
 * @property string|null $user_type
 * @property string|null $email
 * @property string|null $phonenumber
 * @property string|null $sex
 * @property string|null $avatar
 * @property string|null $password
 * @property string|null $status
 * @property string|null $del_flag
 * @property string|null $login_ip
 * @property Carbon|null $login_date
 * @property Carbon|null $pwd_update_date
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read SysDept|null $dept
 * @property-read Collection<int, SysRole> $roles
 * @property-read Collection<int, SysPost> $posts
 */
final class SysUser extends BaseModel
{
    public const TABLE = TableName::SYS_USER;

    protected $table = self::TABLE;
    protected $primaryKey = 'user_id';
    protected $hidden = ['password'];
    protected $fillable = [
        'user_id',
        'dept_id',
        'user_name',
        'nick_name',
        'user_type',
        'email',
        'phonenumber',
        'sex',
        'avatar',
        'password',
        'status',
        'del_flag',
        'login_ip',
        'login_date',
        'pwd_update_date',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'user_id' => 'integer',
        'dept_id' => 'integer',
        'login_date' => 'datetime',
        'pwd_update_date' => 'datetime',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function dept(): BelongsTo
    {
        return $this->belongsTo(SysDept::class, 'dept_id', 'dept_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            SysRole::class,
            TableName::SYS_USER_ROLE,
            'user_id',
            'role_id',
        );
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(
            SysPost::class,
            TableName::SYS_USER_POST,
            'user_id',
            'post_id',
        );
    }
}
