<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Notice read receipt table. Join record linking a notice to a user who read it.
 *
 * @property int $read_id
 * @property int $notice_id
 * @property int $user_id
 * @property Carbon $read_time
 * @property-read SysNotice|null $notice
 * @property-read SysUser|null $user
 */
final class SysNoticeRead extends BaseModel
{
    public const TABLE = TableName::SYS_NOTICE_READ;

    protected $table = self::TABLE;
    protected $primaryKey = 'read_id';
    protected $fillable = [
        'read_id',
        'notice_id',
        'user_id',
        'read_time',
    ];
    protected $casts = [
        'read_id' => 'integer',
        'notice_id' => 'integer',
        'user_id' => 'integer',
        'read_time' => 'datetime',
    ];

    public function notice(): BelongsTo
    {
        return $this->belongsTo(SysNotice::class, 'notice_id', 'notice_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(SysUser::class, 'user_id', 'user_id');
    }
}
