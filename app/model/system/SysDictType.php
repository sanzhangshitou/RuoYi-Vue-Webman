<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Dictionary type table. Groups dictionary data entries under a dict_type key.
 *
 * @property int $dict_id
 * @property string|null $dict_name
 * @property string|null $dict_type
 * @property string|null $status
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read Collection<int, SysDictData> $data
 */
final class SysDictType extends BaseModel
{
    public const TABLE = TableName::SYS_DICT_TYPE;

    protected $table = self::TABLE;
    protected $primaryKey = 'dict_id';
    protected $fillable = [
        'dict_id',
        'dict_name',
        'dict_type',
        'status',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'dict_id' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function data(): HasMany
    {
        return $this->hasMany(SysDictData::class, 'dict_type', 'dict_type');
    }
}
