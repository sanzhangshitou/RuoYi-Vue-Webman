<?php

declare(strict_types=1);

namespace app\model\system;

use app\constant\TableName;
use app\model\common\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Notice table. System announcements with per-user read tracking.
 *
 * @property int $notice_id
 * @property string $notice_title
 * @property string $notice_type
 * @property string|null $notice_content
 * @property string|null $status
 * @property string|null $create_by
 * @property Carbon|null $create_time
 * @property string|null $update_by
 * @property Carbon|null $update_time
 * @property string|null $remark
 * @property-read Collection<int, SysNoticeRead> $reads
 */
final class SysNotice extends BaseModel
{
    public const TABLE = TableName::SYS_NOTICE;

    protected $table = self::TABLE;
    protected $primaryKey = 'notice_id';
    protected $fillable = [
        'notice_id',
        'notice_title',
        'notice_type',
        'notice_content',
        'status',
        'create_by',
        'create_time',
        'update_by',
        'update_time',
        'remark',
    ];
    protected $casts = [
        'notice_id' => 'integer',
        'create_time' => 'datetime',
        'update_time' => 'datetime',
    ];

    public function reads(): HasMany
    {
        return $this->hasMany(SysNoticeRead::class, 'notice_id', 'notice_id');
    }
}
