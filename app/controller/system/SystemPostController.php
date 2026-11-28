<?php

declare(strict_types=1);

namespace app\controller\system;

use app\annotation\RequiresPermission;
use app\common\ApiResult;
use app\dto\PageRequest;
use app\dto\SystemPostInput;
use app\entity\system\LoginUser;
use app\service\system\PostService;
use support\exception\BusinessException;
use support\Request;
use support\Response;

final class SystemPostController
{
    public function __construct(
        private readonly PostService $postService = new PostService(),
    ) {
    }

    #[RequiresPermission('system:post:list')]
    public function list(Request $request): Response
    {
        /** @var array<string, mixed> $query */
        $query = $request->get();
        $result = $this->postService->paginate($query, PageRequest::fromQuery($query));
        $rows = array_map(static fn ($post): array => $post->toArray(), $result['rows']);

        return json(ApiResult::table($rows, $result['total']));
    }

    #[RequiresPermission('system:post:query')]
    public function getInfo(int $postId): Response
    {
        $post = $this->postService->findById($postId);
        if ($post === null) {
            throw new BusinessException('岗位不存在');
        }

        return json(ApiResult::success($post->toArray()));
    }

    #[RequiresPermission('system:post:add')]
    public function add(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->postService->create(SystemPostInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:post:edit')]
    public function edit(Request $request): Response
    {
        /** @var array<string, mixed> $input */
        $input = $request->post();
        /** @var LoginUser $loginUser */
        $loginUser = $request->loginUser;
        $this->postService->update(SystemPostInput::fromArray($input), $loginUser->username);

        return json(ApiResult::success());
    }

    #[RequiresPermission('system:post:remove')]
    public function remove(string $postIds): Response
    {
        $this->postService->delete($this->parseIds($postIds));

        return json(ApiResult::success());
    }

    public function optionSelect(): Response
    {
        $posts = array_map(
            static fn ($post): array => $post->toArray(),
            $this->postService->findAll(),
        );

        return json(ApiResult::success($posts));
    }

    /**
     * @return list<int>
     */
    private function parseIds(string $ids): array
    {
        return array_map(static fn (string $id): int => (int) trim($id), explode(',', $ids));
    }
}
