<?php

declare(strict_types=1);

namespace app\repository\system;

use app\constant\TableName;
use app\dto\PageRequest;
use app\entity\system\LoginUser;
use app\entity\system\SysUser;
use app\model\system\SysUser as SysUserModel;
use app\model\system\SysUserPost as SysUserPostModel;
use app\model\system\SysUserRole as SysUserRoleModel;
use app\service\system\DataScopeService;

final class UserRepository
{
    public function __construct(
        private readonly DataScopeService $dataScope = new DataScopeService(),
    ) {
    }

    public function findByUsername(string $username): ?SysUser
    {
        $row = $this->baseQuery()
            ->where(TableName::SYS_USER . '.user_name', $username)
            ->where(TableName::SYS_USER . '.del_flag', '0')
            ->first();

        return $row ? SysUser::fromRow($row->getAttributes()) : null;
    }

    public function findById(int $userId): ?SysUser
    {
        $row = $this->baseQuery()->where(TableName::SYS_USER . '.user_id', $userId)->first();

        return $row ? SysUser::fromRow($row->getAttributes()) : null;
    }

    public function updateLoginInfo(int $userId, string $ip, string $loginTime): void
    {
        SysUserModel::query()
            ->where('user_id', $userId)
            ->update([
                'login_ip' => $ip,
                'login_date' => $loginTime,
            ]);
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    public function paginate(
        array $filters,
        PageRequest $page,
        LoginUser $loginUser,
        string $permission,
    ): array {
        $countQuery = $this->applyFilters($this->baseQuery(), $filters);
        $this->dataScope->applyUserScope(
            $countQuery,
            $loginUser,
            $permission,
            'd',
            TableName::SYS_USER,
        );
        $total = (int) $countQuery->count(TableName::SYS_USER . '.user_id');
        $query = $this->applyFilters($this->baseQuery(), $filters)
            ->forPage($page->pageNum, $page->pageSize);
        $this->dataScope->applyUserScope(
            $query,
            $loginUser,
            $permission,
            'd',
            TableName::SYS_USER,
        );

        return [
            'rows' => $this->hydrateRows($query->get()),
            'total' => $total,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    public function paginateAllocated(
        array $filters,
        PageRequest $page,
        LoginUser $loginUser,
    ): array {
        return $this->paginateByRole($filters, $page, $loginUser, true);
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    public function paginateUnallocated(
        array $filters,
        PageRequest $page,
        LoginUser $loginUser,
    ): array {
        return $this->paginateByRole($filters, $page, $loginUser, false);
    }

    public function findByName(string $userName): ?SysUser
    {
        $row = SysUserModel::query()
            ->where('user_name', $userName)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysUser::fromRow($row->getAttributes()) : null;
    }

    public function findByPhone(string $phone): ?SysUser
    {
        $row = SysUserModel::query()
            ->where('phonenumber', $phone)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysUser::fromRow($row->getAttributes()) : null;
    }

    public function findByEmail(string $email): ?SysUser
    {
        $row = SysUserModel::query()
            ->where('email', $email)
            ->where('del_flag', '0')
            ->first();

        return $row ? SysUser::fromRow($row->getAttributes()) : null;
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function insert(array $data): int
    {
        return (int) SysUserModel::query()->create($data)->getKey();
    }

    /**
     * @param array<string, int|string|null> $data
     */
    public function update(int $userId, array $data): int
    {
        return SysUserModel::query()->where('user_id', $userId)->update($data);
    }

    /**
     * @param list<int> $userIds
     */
    public function softDelete(array $userIds): int
    {
        if ($userIds === []) {
            return 0;
        }

        return SysUserModel::query()->whereIn('user_id', $userIds)->update([
            'del_flag' => '2',
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param list<int> $roleIds
     */
    public function replaceRoles(int $userId, array $roleIds): void
    {
        SysUserRoleModel::query()->where('user_id', $userId)->delete();
        if ($roleIds === []) {
            return;
        }
        SysUserRoleModel::query()->insertOrIgnore(array_map(
            static fn (int $roleId): array => ['user_id' => $userId, 'role_id' => $roleId],
            array_values(array_unique($roleIds)),
        ));
    }

    /**
     * @param list<int> $postIds
     */
    public function replacePosts(int $userId, array $postIds): void
    {
        SysUserPostModel::query()->where('user_id', $userId)->delete();
        if ($postIds === []) {
            return;
        }
        SysUserPostModel::query()->insertOrIgnore(array_map(
            static fn (int $postId): array => ['user_id' => $userId, 'post_id' => $postId],
            array_values(array_unique($postIds)),
        ));
    }

    /**
     * @param list<int> $userIds
     */
    public function deleteRelations(array $userIds): void
    {
        if ($userIds === []) {
            return;
        }
        SysUserRoleModel::query()->whereIn('user_id', $userIds)->delete();
        SysUserPostModel::query()->whereIn('user_id', $userIds)->delete();
    }

    /**
     * @return list<int>
     */
    public function findPostIds(int $userId): array
    {
        return SysUserPostModel::query()
            ->where('user_id', $userId)
            ->pluck('post_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return list<string>
     */
    public function findRoleGroup(string $userName): array
    {
        return SysUserModel::query()
            ->join(TableName::SYS_USER_ROLE . ' as ur', TableName::SYS_USER . '.user_id', '=', 'ur.user_id')
            ->join(TableName::SYS_ROLE . ' as r', 'ur.role_id', '=', 'r.role_id')
            ->where(TableName::SYS_USER . '.user_name', $userName)
            ->where('r.del_flag', '0')
            ->orderBy('r.role_sort')
            ->pluck('r.role_name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->all();
    }

    /**
     * @return list<string>
     */
    public function findPostGroup(string $userName): array
    {
        return SysUserModel::query()
            ->join(TableName::SYS_USER_POST . ' as up', TableName::SYS_USER . '.user_id', '=', 'up.user_id')
            ->join(TableName::SYS_POST . ' as p', 'up.post_id', '=', 'p.post_id')
            ->where(TableName::SYS_USER . '.user_name', $userName)
            ->orderBy('p.post_sort')
            ->pluck('p.post_name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->all();
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysUser>, total: int}
     */
    private function paginateByRole(
        array $filters,
        PageRequest $page,
        LoginUser $loginUser,
        bool $allocated,
    ): array {
        $roleId = (int) ($filters['roleId'] ?? 0);
        if ($roleId <= 0) {
            throw new \InvalidArgumentException('角色主键不能为空');
        }

        $build = function () use ($filters, $roleId, $allocated, $loginUser) {
            $query = $this->baseQuery()
                ->distinct()
                ->leftJoin(
                    TableName::SYS_USER_ROLE . ' as ur',
                    TableName::SYS_USER . '.user_id',
                    '=',
                    'ur.user_id',
                );
            if ($allocated) {
                $query->where('ur.role_id', $roleId);
            } else {
                $query->whereNotIn(
                    TableName::SYS_USER . '.user_id',
                    SysUserRoleModel::query()
                        ->select('user_id')
                        ->where('role_id', $roleId),
                );
            }
            $userName = trim((string) ($filters['userName'] ?? ''));
            $phone = trim((string) ($filters['phonenumber'] ?? ''));
            if ($userName !== '') {
                $query->where(TableName::SYS_USER . '.user_name', 'like', '%' . $userName . '%');
            }
            if ($phone !== '') {
                $query->where(TableName::SYS_USER . '.phonenumber', 'like', '%' . $phone . '%');
            }
            $this->dataScope->applyUserScope(
                $query,
                $loginUser,
                'system:role:list',
                'd',
                TableName::SYS_USER,
            );

            return $query;
        };

        $total = (int) $build()->distinct()->count(TableName::SYS_USER . '.user_id');
        $rows = $build()->forPage($page->pageNum, $page->pageSize)->get();

        return ['rows' => $this->hydrateRows($rows), 'total' => $total];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters($query, array $filters)
    {
        $userId = (int) ($filters['userId'] ?? 0);
        $userName = trim((string) ($filters['userName'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $phone = trim((string) ($filters['phonenumber'] ?? ''));
        $deptId = (int) ($filters['deptId'] ?? 0);
        if ($userId > 0) {
            $query->where(TableName::SYS_USER . '.user_id', $userId);
        }
        if ($userName !== '') {
            $query->where(TableName::SYS_USER . '.user_name', 'like', '%' . $userName . '%');
        }
        if ($status !== '') {
            $query->where(TableName::SYS_USER . '.status', $status);
        }
        if ($phone !== '') {
            $query->where(TableName::SYS_USER . '.phonenumber', 'like', '%' . $phone . '%');
        }
        if ($deptId > 0) {
            $query->where(function ($nested) use ($deptId): void {
                $nested->where(TableName::SYS_USER . '.dept_id', $deptId)
                    ->orWhereIn(
                        TableName::SYS_USER . '.dept_id',
                        \app\model\system\SysDept::query()
                            ->select('dept_id')
                            ->whereRaw('find_in_set(?, ancestors)', [$deptId]),
                    );
            });
        }
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $beginTime = trim((string) ($params['beginTime'] ?? ''));
        $endTime = trim((string) ($params['endTime'] ?? ''));
        if ($beginTime !== '') {
            $query->where(TableName::SYS_USER . '.create_time', '>=', substr($beginTime, 0, 10) . ' 00:00:00');
        }
        if ($endTime !== '') {
            $query->where(TableName::SYS_USER . '.create_time', '<=', substr($endTime, 0, 10) . ' 23:59:59');
        }

        return $query;
    }

    /**
     * @param iterable<\Illuminate\Database\Eloquent\Model> $rows
     *
     * @return list<SysUser>
     */
    private function hydrateRows(iterable $rows): array
    {
        $users = [];
        foreach ($rows as $row) {
            $users[] = SysUser::fromRow($row->getAttributes());
        }

        return $users;
    }

    private function baseQuery()
    {
        $userTable = TableName::SYS_USER;

        return SysUserModel::query()
            ->leftJoin(TableName::SYS_DEPT . ' as d', $userTable . '.dept_id', '=', 'd.dept_id')
            ->select([
                $userTable . '.user_id',
                $userTable . '.dept_id',
                $userTable . '.user_name',
                $userTable . '.nick_name',
                $userTable . '.user_type',
                $userTable . '.email',
                $userTable . '.phonenumber',
                $userTable . '.sex',
                $userTable . '.avatar',
                $userTable . '.password',
                $userTable . '.status',
                $userTable . '.del_flag',
                $userTable . '.login_ip',
                $userTable . '.login_date',
                $userTable . '.pwd_update_date',
                $userTable . '.create_by',
                $userTable . '.create_time',
                $userTable . '.update_by',
                $userTable . '.update_time',
                $userTable . '.remark',
                'd.parent_id as dept_parent_id',
                'd.ancestors as dept_ancestors',
                'd.dept_name',
                'd.order_num as dept_order_num',
                'd.leader as dept_leader',
                'd.status as dept_status',
            ]);
    }
}
