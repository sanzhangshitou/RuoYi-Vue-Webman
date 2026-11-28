<?php

declare(strict_types=1);

namespace app\repository\system;

use app\constant\TableName;
use app\dto\PageRequest;
use app\entity\system\SysNotice;
use app\model\system\SysNotice as SysNoticeModel;
use app\model\system\SysNoticeRead as SysNoticeReadModel;

final class NoticeRepository
{
    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysNotice>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $total = (int) $this->applyFilters(SysNoticeModel::query(), $filters)->count();
        $rows = $this->applyFilters($this->baseQuery(), $filters)
            ->orderByDesc('notice_id')
            ->forPage($page->pageNum, $page->pageSize)
            ->get();

        $notices = [];
        foreach ($rows as $row) {
            $notices[] = SysNotice::fromRow($row->getAttributes());
        }

        return ['rows' => $notices, 'total' => $total];
    }

    public function findById(int $noticeId): ?SysNotice
    {
        $row = $this->baseQuery()->where('notice_id', $noticeId)->first();

        return $row ? SysNotice::fromRow($row->getAttributes()) : null;
    }

    /**
     * @return list<SysNotice>
     */
    public function findTopWithReadStatus(int $userId, int $limit): array
    {
        $noticeTable = TableName::SYS_NOTICE;
        $rows = SysNoticeModel::query()
            ->leftJoin(TableName::SYS_NOTICE_READ . ' as r', function ($join) use ($noticeTable, $userId): void {
                $join->on('r.notice_id', '=', $noticeTable . '.notice_id')
                    ->where('r.user_id', '=', $userId);
            })
            ->where($noticeTable . '.status', '0')
            ->select([
                $noticeTable . '.notice_id',
                $noticeTable . '.notice_title',
                $noticeTable . '.notice_type',
                $noticeTable . '.status',
                $noticeTable . '.create_by',
                $noticeTable . '.create_time',
            ])
            ->selectRaw('case when r.notice_id is not null then 1 else 0 end as is_read')
            ->orderByDesc($noticeTable . '.notice_id')
            ->limit($limit)
            ->get();

        $notices = [];
        foreach ($rows as $row) {
            $notices[] = SysNotice::fromRow($row->getAttributes());
        }

        return $notices;
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        $model = SysNoticeModel::query()->create($data);

        return (int) $model->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $noticeId, array $data): int
    {
        return SysNoticeModel::query()->where('notice_id', $noticeId)->update($data);
    }

    /**
     * @param list<int> $noticeIds
     */
    public function deleteByIds(array $noticeIds): int
    {
        if ($noticeIds === []) {
            return 0;
        }

        return SysNoticeModel::query()->whereIn('notice_id', $noticeIds)->delete();
    }

    public function markRead(int $noticeId, int $userId): void
    {
        SysNoticeReadModel::query()->insertOrIgnore([
            'notice_id' => $noticeId,
            'user_id' => $userId,
            'read_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param list<int> $noticeIds
     */
    public function markReadBatch(array $noticeIds, int $userId): void
    {
        if ($noticeIds === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $rows = array_map(
            static fn (int $noticeId): array => [
                'notice_id' => $noticeId,
                'user_id' => $userId,
                'read_time' => $now,
            ],
            $noticeIds,
        );
        SysNoticeReadModel::query()->insertOrIgnore($rows);
    }

    /**
     * @param list<int> $noticeIds
     */
    public function deleteReadByNoticeIds(array $noticeIds): int
    {
        if ($noticeIds === []) {
            return 0;
        }

        return SysNoticeReadModel::query()->whereIn('notice_id', $noticeIds)->delete();
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function paginateReadUsers(int $noticeId, string $searchValue, PageRequest $page): array
    {
        $readTable = TableName::SYS_NOTICE_READ;
        $query = SysNoticeReadModel::query()
            ->join(TableName::SYS_USER . ' as u', 'u.user_id', '=', $readTable . '.user_id')
            ->leftJoin(TableName::SYS_DEPT . ' as d', 'd.dept_id', '=', 'u.dept_id')
            ->where($readTable . '.notice_id', $noticeId)
            ->where('u.del_flag', '0');
        if ($searchValue !== '') {
            $query->where(function ($nested) use ($searchValue): void {
                $nested->where('u.user_name', 'like', '%' . $searchValue . '%')
                    ->orWhere('u.nick_name', 'like', '%' . $searchValue . '%');
            });
        }

        $total = (int) (clone $query)->count();
        $rows = $query
            ->select([
                'u.user_id as userId',
                'u.user_name as userName',
                'u.nick_name as nickName',
                'd.dept_name as deptName',
                'u.phonenumber',
                $readTable . '.read_time as readTime',
            ])
            ->orderByDesc($readTable . '.read_time')
            ->forPage($page->pageNum, $page->pageSize)
            ->get();

        return [
            'rows' => array_map(
                static fn (\Illuminate\Database\Eloquent\Model $row): array => $row->getAttributes(),
                $rows->all(),
            ),
            'total' => $total,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $noticeTitle = trim((string) ($filters['noticeTitle'] ?? ''));
        $noticeType = trim((string) ($filters['noticeType'] ?? ''));
        $createBy = trim((string) ($filters['createBy'] ?? ''));
        if ($noticeTitle !== '') {
            $query->where('notice_title', 'like', '%' . $noticeTitle . '%');
        }
        if ($noticeType !== '') {
            $query->where('notice_type', $noticeType);
        }
        if ($createBy !== '') {
            $query->where('create_by', 'like', '%' . $createBy . '%');
        }

        return $query;
    }

    private function baseQuery()
    {
        return SysNoticeModel::query()->select([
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
        ]);
    }
}
