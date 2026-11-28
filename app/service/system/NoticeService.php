<?php

declare(strict_types=1);

namespace app\service\system;

use app\dto\NoticeInput;
use app\dto\PageRequest;
use app\entity\system\SysNotice;
use app\model\system\SysNotice as SysNoticeModel;
use app\repository\system\NoticeRepository;
use support\exception\BusinessException;
use Throwable;

final class NoticeService
{
    public function __construct(
        private readonly NoticeRepository $repository = new NoticeRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysNotice>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        return $this->repository->paginate($filters, $page);
    }

    public function findById(int $noticeId): ?SysNotice
    {
        return $this->repository->findById($noticeId);
    }

    public function create(NoticeInput $input, string $operator): SysNotice
    {
        $this->validate($input);
        $noticeId = $this->repository->insert([
            'notice_title' => $input->noticeTitle,
            'notice_type' => $input->noticeType,
            'notice_content' => $input->noticeContent,
            'status' => $input->status,
            'remark' => $input->remark,
            'create_by' => $operator,
            'create_time' => date('Y-m-d H:i:s'),
        ]);

        $notice = $this->repository->findById($noticeId);
        if ($notice === null) {
            throw new BusinessException('新增公告失败');
        }

        return $notice;
    }

    public function update(NoticeInput $input, string $operator): SysNotice
    {
        if ($input->noticeId === null || $input->noticeId <= 0) {
            throw new BusinessException('公告主键不能为空');
        }
        $this->validate($input);
        if ($this->repository->findById($input->noticeId) === null) {
            throw new BusinessException('公告不存在');
        }

        $this->repository->update($input->noticeId, [
            'notice_title' => $input->noticeTitle,
            'notice_type' => $input->noticeType,
            'notice_content' => $input->noticeContent,
            'status' => $input->status,
            'remark' => $input->remark,
            'update_by' => $operator,
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        $notice = $this->repository->findById($input->noticeId);
        if ($notice === null) {
            throw new BusinessException('修改公告失败');
        }

        return $notice;
    }

    /**
     * @return list<SysNotice>
     */
    public function findTop(int $userId): array
    {
        return $this->repository->findTopWithReadStatus($userId, 5);
    }

    public function markRead(int $noticeId, int $userId): void
    {
        if ($noticeId <= 0) {
            throw new BusinessException('公告主键不能为空');
        }
        $this->repository->markRead($noticeId, $userId);
    }

    /**
     * @param list<int> $noticeIds
     */
    public function markReadBatch(array $noticeIds, int $userId): void
    {
        $noticeIds = array_values(array_unique(array_filter(
            $noticeIds,
            static fn (int $noticeId): bool => $noticeId > 0,
        )));
        $this->repository->markReadBatch($noticeIds, $userId);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function paginateReadUsers(
        int $noticeId,
        string $searchValue,
        PageRequest $page,
    ): array {
        if ($noticeId <= 0) {
            throw new BusinessException('公告主键不能为空');
        }

        return $this->repository->paginateReadUsers($noticeId, trim($searchValue), $page);
    }

    /**
     * @param list<int> $noticeIds
     */
    public function delete(array $noticeIds): void
    {
        $noticeIds = array_values(array_unique(array_filter(
            $noticeIds,
            static fn (int $noticeId): bool => $noticeId > 0,
        )));
        if ($noticeIds === []) {
            throw new BusinessException('公告主键不能为空');
        }

        $connection = (new SysNoticeModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->deleteReadByNoticeIds($noticeIds);
            $this->repository->deleteByIds($noticeIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    private function validate(NoticeInput $input): void
    {
        if ($input->noticeTitle === '') {
            throw new BusinessException('公告标题不能为空');
        }
        if (mb_strlen($input->noticeTitle) > 50) {
            throw new BusinessException('公告标题不能超过50个字符');
        }
        if (!in_array($input->noticeType, ['1', '2'], true)) {
            throw new BusinessException('公告类型只能为通知或公告');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('公告状态不正确');
        }
    }
}
