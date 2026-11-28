<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Support\Carbon;

/**
 * System parameter table. Key/value configuration with Redis cache invalidation.
 *
 * @property int $config_id
 * @property string|null $config_name
 * @property string|null $config_key
 * @property string|null $config_value
 * @property string|null $config_type
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 */
final class SysConfig extends BaseModel
{
    public const TABLE = TableName::SYS_CONFIG;

    protected $table = self::TABLE;
    protected $primaryKey = 'config_id';
    protected $fillable = [
        'config_id',
        'config_name',
        'config_key',
        'config_value',
        'config_type',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'config_id' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];
}
