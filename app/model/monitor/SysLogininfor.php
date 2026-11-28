<?php

declare(strict_types=1);

namespace app\model\monitor;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Support\Carbon;

/**
 * Login audit table. Records every successful and failed authentication attempt.
 *
 * @property int $info_id
 * @property string|null $user_name
 * @property string|null $ipaddr
 * @property string|null $login_location
 * @property string|null $browser
 * @property string|null $os
 * @property string|null $status
 * @property string|null $msg
 * @property Carbon|null $login_time
 */
final class SysLogininfor extends BaseModel
{
    public const TABLE = TableName::SYS_LOGININFOR;

    protected $table = self::TABLE;
    protected $primaryKey = 'info_id';
    protected $fillable = [
        'info_id',
        'user_name',
        'ipaddr',
        'login_location',
        'browser',
        'os',
        'status',
        'msg',
        'login_time',
    ];
    protected $casts = [
        'info_id' => 'integer',
        'login_time' => 'datetime',
    ];
}
