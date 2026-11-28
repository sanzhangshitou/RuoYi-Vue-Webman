<?php

declare(strict_types=1);

namespace app\model\monitor;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Support\Carbon;

/**
 * Operation audit table. Records write requests captured by AuthMiddleware.
 *
 * @property int $oper_id
 * @property string|null $title
 * @property int|null $business_type
 * @property string|null $method
 * @property string|null $request_method
 * @property int|null $operator_type
 * @property string|null $oper_name
 * @property string|null $dept_name
 * @property string|null $oper_url
 * @property string|null $oper_ip
 * @property string|null $oper_location
 * @property string|null $oper_param
 * @property string|null $json_result
 * @property int|null $status
 * @property string|null $error_msg
 * @property Carbon|null $oper_time
 * @property int|null $cost_time
 */
final class SysOperLog extends BaseModel
{
    public const TABLE = TableName::SYS_OPER_LOG;

    protected $table = self::TABLE;
    protected $primaryKey = 'oper_id';
    protected $fillable = [
        'oper_id',
        'title',
        'business_type',
        'method',
        'request_method',
        'operator_type',
        'oper_name',
        'dept_name',
        'oper_url',
        'oper_ip',
        'oper_location',
        'oper_param',
        'json_result',
        'status',
        'error_msg',
        'oper_time',
        'cost_time',
    ];
    protected $casts = [
        'oper_id' => 'integer',
        'business_type' => 'integer',
        'operator_type' => 'integer',
        'status' => 'integer',
        'oper_time' => 'datetime',
        'cost_time' => 'integer',
    ];
}
