<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Dictionary data table. Individual label/value options belonging to a dictionary type.
 *
 * @property int $dict_code
 * @property int|null $dict_sort
 * @property string|null $dict_label
 * @property string|null $dict_value
 * @property string|null $dict_type
 * @property string|null $css_class
 * @property string|null $list_class
 * @property string|null $is_default
 * @property string|null $status
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read SysDictType|null $type
 */
final class SysDictData extends BaseModel
{
    public const TABLE = TableName::SYS_DICT_DATA;

    protected $table = self::TABLE;
    protected $primaryKey = 'dict_code';
    protected $fillable = [
        'dict_code',
        'dict_sort',
        'dict_label',
        'dict_value',
        'dict_type',
        'css_class',
        'list_class',
        'is_default',
        'status',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'dict_code' => 'integer',
        'dict_sort' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(SysDictType::class, 'dict_type', 'dict_type');
    }
}
