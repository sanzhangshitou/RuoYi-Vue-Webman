<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\NoticeInput;
use app\dto\PageRequest;
use app\entity\system\LoginUser;
use app\service\system\NoticeService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemNoticeController
{
    public function __construct(
        private readonly NoticeService $noticeService = new NoticeService(),
    ) {
    }

    #[RequiresPermission('system:notice:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $result = $this->noticeService->paginate($query, PageRequest::fromQuery($query));
        $rows = array_map(static fn ($notice): array => $notice->toArray(), $result['rows']);

        return json(ApiResult::table($rows, $result['total']));
    }

    public function getInfo(int $noticeId): Response
    {
        $notice = $this->noticeService->findById($noticeId);
        if ($notice === null) {
            throw new BusinessException('公告不存在');
        }

        return json(ApiResult::success($notice->toArray()));
    }

    #[RequiresPermission('system:notice:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->noticeService->create(NoticeInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:notice:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->noticeService->update(NoticeInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    public function listTop(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $notices = $this->noticeService->findTop($loginUser->userId);
        $rows = array_map(
            static fn ($notice): array => $notice->toArray(false),
            $notices,
        );
        $unreadCount = count(array_filter(
            $notices,
            static fn ($notice): bool => !$notice->isRead,
        ));

        return json(ApiResult::successWith([
            'data' => $rows,
            'unreadCount' => $unreadCount,
        ]));
    }

    public function markRead(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $noticeId = (int) ($request->post('noticeId') ?? $request->get('noticeId', 0));
        $this->noticeService->markRead($noticeId, $loginUser->userId);

        return json(ApiResult::success());
    }

    public function markReadAll(Request $request): Response
    {
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $ids = (string) ($request->post('ids') ?? $request->get('ids', ''));
        $noticeIds = array_map(
            static fn (string $id): int => (int) trim($id),
            array_filter(explode(',', $ids), static fn (string $id): bool => trim($id) !== ''),
        );
        $this->noticeService->markReadBatch($noticeIds, $loginUser->userId);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:notice:list')]
    public function readUsers(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $result = $this->noticeService->paginateReadUsers(
            (int) ($query['noticeId'] ?? 0),
            (string) ($query['searchValue'] ?? ''),
            PageRequest::fromQuery($query),
        );

        return json(ApiResult::table($result['rows'], $result['total']));
    }

    #[RequiresPermission('system:notice:remove')]
    public function remove(string $noticeIds): Response
    {
        $noticeIds = array_map(
            static fn (string $id): int => (int) trim($id),
            explode(',', $noticeIds),
        );
        $this->noticeService->delete($noticeIds);

        return json(ApiResult::success());
    }
}
