<?php

declare(strict_types=1);

namespace app\service\system;

use app\constant\CacheKey;
use app\dto\DictDataInput;
use app\dto\DictTypeInput;
use app\dto\PageRequest;
use app\entity\system\SysDictData;
use app\entity\system\SysDictType;
use app\model\system\SysDictType as SysDictTypeModel;
use app\repository\system\DictDataRepository;
use app\repository\system\DictTypeRepository;
use app\support\RedisStore;
use support\exception\BusinessException;
use Throwable;

final class DictService
{
    public function __construct(
        private readonly DictTypeRepository $typeRepository = new DictTypeRepository(),
        private readonly DictDataRepository $dataRepository = new DictDataRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysDictType>, total: int}
     */
    public function paginateTypes(array $filters, PageRequest $page): array
    {
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        $this->validateDateFilters($params);

        return $this->typeRepository->paginate($filters, $page);
    }

    /**
     * @return list<SysDictType>
     */
    public function findAllTypes(): array
    {
        return $this->typeRepository->findAll();
    }

    public function findTypeById(int $dictId): ?SysDictType
    {
        return $this->typeRepository->findById($dictId);
    }

    public function createType(DictTypeInput $input, string $operator): SysDictType
    {
        $this->validateType($input);
        $this->assertTypeUnique($input);

        $dictId = $this->typeRepository->insert([
            'dict_name' => $input->dictName,
            'dict_type' => $input->dictType,
            'status' => $input->status,
            'create_by' => $operator,
            'create_time' => date('Y-m-d H:i:s'),
            'update_by' => '',
            'update_time' => null,
            'remark' => $input->remark,
        ]);
        $this->cacheData($input->dictType, []);

        $type = $this->typeRepository->findById($dictId);
        if ($type === null) {
            throw new BusinessException('新增字典类型失败');
        }

        return $type;
    }

    public function updateType(DictTypeInput $input, string $operator): SysDictType
    {
        if ($input->dictId === null || $input->dictId <= 0) {
            throw new BusinessException('字典主键不能为空');
        }
        $this->validateType($input);
        $this->assertTypeUnique($input);

        $existing = $this->typeRepository->findById($input->dictId);
        if ($existing === null) {
            throw new BusinessException('字典类型不存在');
        }

        $connection = (new SysDictTypeModel())->getConnection();
        $connection->beginTransaction();
        try {
            if ($existing->dictType !== $input->dictType) {
                $this->dataRepository->updateType($existing->dictType, $input->dictType);
            }
            $this->typeRepository->update($input->dictId, [
                'dict_name' => $input->dictName,
                'dict_type' => $input->dictType,
                'status' => $input->status,
                'update_by' => $operator,
                'update_time' => date('Y-m-d H:i:s'),
                'remark' => $input->remark,
            ]);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        if ($existing->dictType !== $input->dictType) {
            RedisStore::delete($this->cacheKey($existing->dictType));
        }
        $this->reloadTypeCache($input->dictType);

        $type = $this->typeRepository->findById($input->dictId);
        if ($type === null) {
            throw new BusinessException('修改字典类型失败');
        }

        return $type;
    }

    /**
     * @param list<int> $dictIds
     */
    public function deleteTypes(array $dictIds): void
    {
        $dictIds = $this->normaliseIds($dictIds, '字典主键不能为空');
        $types = [];
        foreach ($dictIds as $dictId) {
            $type = $this->typeRepository->findById($dictId);
            if ($type === null) {
                throw new BusinessException('字典类型不存在');
            }
            if ($this->dataRepository->countByType($type->dictType) > 0) {
                throw new BusinessException(sprintf('%s已分配,不能删除', $type->dictName));
            }
            $types[] = $type;
        }

        $this->typeRepository->deleteByIds($dictIds);
        foreach ($types as $type) {
            RedisStore::delete($this->cacheKey($type->dictType));
        }
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysDictData>, total: int}
     */
    public function paginateData(array $filters, PageRequest $page): array
    {
        return $this->dataRepository->paginate($filters, $page);
    }

    public function findDataById(int $dictCode): ?SysDictData
    {
        return $this->dataRepository->findById($dictCode);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findDataByType(string $dictType): array
    {
        $cacheKey = $this->cacheKey($dictType);
        if ($dictType !== '' && RedisStore::exists($cacheKey)) {
            $cached = RedisStore::getJson($cacheKey);
            return is_array($cached) ? array_values($cached) : [];
        }

        $data = $this->dataRepository->findByType($dictType);
        $rows = array_map(static fn (SysDictData $item): array => $item->toArray(), $data);
        if ($dictType !== '') {
            $this->cacheData($dictType, $rows);
        }

        return $rows;
    }

    public function createData(DictDataInput $input, string $operator): SysDictData
    {
        $this->validateData($input);
        $dictCode = $this->dataRepository->insert([
            'dict_sort' => $input->dictSort,
            'dict_label' => $input->dictLabel,
            'dict_value' => $input->dictValue,
            'dict_type' => $input->dictType,
            'css_class' => $input->cssClass,
            'list_class' => $input->listClass,
            'is_default' => $input->isDefault,
            'status' => $input->status,
            'create_by' => $operator,
            'create_time' => date('Y-m-d H:i:s'),
            'update_by' => '',
            'update_time' => null,
            'remark' => $input->remark,
        ]);
        $this->reloadTypeCache($input->dictType);

        $data = $this->dataRepository->findById($dictCode);
        if ($data === null) {
            throw new BusinessException('新增字典数据失败');
        }

        return $data;
    }

    public function updateData(DictDataInput $input, string $operator): SysDictData
    {
        if ($input->dictCode === null || $input->dictCode <= 0) {
            throw new BusinessException('字典编码不能为空');
        }
        $this->validateData($input);
        $existing = $this->dataRepository->findById($input->dictCode);
        if ($existing === null) {
            throw new BusinessException('字典数据不存在');
        }

        $this->dataRepository->update($input->dictCode, [
            'dict_sort' => $input->dictSort,
            'dict_label' => $input->dictLabel,
            'dict_value' => $input->dictValue,
            'dict_type' => $input->dictType,
            'css_class' => $input->cssClass,
            'list_class' => $input->listClass,
            'is_default' => $input->isDefault,
            'status' => $input->status,
            'update_by' => $operator,
            'update_time' => date('Y-m-d H:i:s'),
            'remark' => $input->remark,
        ]);

        if ($existing->dictType !== $input->dictType) {
            $this->reloadTypeCache($existing->dictType);
        }
        $this->reloadTypeCache($input->dictType);

        $data = $this->dataRepository->findById($input->dictCode);
        if ($data === null) {
            throw new BusinessException('修改字典数据失败');
        }

        return $data;
    }

    /**
     * @param list<int> $dictCodes
     */
    public function deleteData(array $dictCodes): void
    {
        $dictCodes = $this->normaliseIds($dictCodes, '字典编码不能为空');
        $items = $this->dataRepository->findByIds($dictCodes);
        if (count($items) !== count($dictCodes)) {
            throw new BusinessException('部分字典数据不存在，请刷新后重试');
        }

        $this->dataRepository->deleteByIds($dictCodes);
        $types = array_values(array_unique(array_map(
            static fn (SysDictData $item): string => $item->dictType,
            $items,
        )));
        foreach ($types as $dictType) {
            $this->reloadTypeCache($dictType);
        }
    }

    public function resetCache(): void
    {
        RedisStore::clear(CacheKey::SYS_DICT . '*');
        foreach ($this->typeRepository->findAll() as $type) {
            $this->reloadTypeCache($type->dictType);
        }
    }

    private function reloadTypeCache(string $dictType): void
    {
        if ($dictType === '') {
            return;
        }
        $rows = array_map(
            static fn (SysDictData $item): array => $item->toArray(),
            $this->dataRepository->findByType($dictType),
        );
        $this->cacheData($dictType, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function cacheData(string $dictType, array $rows): void
    {
        RedisStore::setJson($this->cacheKey($dictType), $rows);
    }

    private function cacheKey(string $dictType): string
    {
        return CacheKey::SYS_DICT . $dictType;
    }

    private function validateType(DictTypeInput $input): void
    {
        if ($input->dictName === '') {
            throw new BusinessException('字典名称不能为空');
        }
        if (mb_strlen($input->dictName) > 100) {
            throw new BusinessException('字典类型名称长度不能超过100个字符');
        }
        if ($input->dictType === '') {
            throw new BusinessException('字典类型不能为空');
        }
        if (mb_strlen($input->dictType) > 100) {
            throw new BusinessException('字典类型长度不能超过100个字符');
        }
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $input->dictType)) {
            throw new BusinessException('字典类型必须以字母开头，且只能为（小写字母，数字，下划线）');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('字典状态不正确');
        }
    }

    private function assertTypeUnique(DictTypeInput $input): void
    {
        $existing = $this->typeRepository->findByType($input->dictType);
        if ($existing !== null && $existing->dictId !== $input->dictId) {
            throw new BusinessException('字典类型已存在');
        }
    }

    private function validateData(DictDataInput $input): void
    {
        if ($input->dictLabel === '') {
            throw new BusinessException('字典标签不能为空');
        }
        if (mb_strlen($input->dictLabel) > 100) {
            throw new BusinessException('字典标签长度不能超过100个字符');
        }
        if ($input->dictValue === '') {
            throw new BusinessException('字典键值不能为空');
        }
        if (mb_strlen($input->dictValue) > 100) {
            throw new BusinessException('字典键值长度不能超过100个字符');
        }
        if ($input->dictType === '') {
            throw new BusinessException('字典类型不能为空');
        }
        if (mb_strlen($input->dictType) > 100) {
            throw new BusinessException('字典类型长度不能超过100个字符');
        }
        if (mb_strlen((string) $input->cssClass) > 100) {
            throw new BusinessException('样式属性长度不能超过100个字符');
        }
        if (!in_array($input->isDefault, ['Y', 'N'], true)) {
            throw new BusinessException('是否默认只能为 Y 或 N');
        }
        if (!in_array($input->status, ['0', '1'], true)) {
            throw new BusinessException('字典状态不正确');
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    private function validateDateFilters(array $params): void
    {
        foreach (['beginTime', 'endTime'] as $field) {
            $value = trim((string) ($params[$field] ?? ''));
            if ($value === '') {
                continue;
            }
            $datePart = substr($value, 0, 10);
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $datePart);
            if ($date === false || $date->format('Y-m-d') !== $datePart) {
                throw new BusinessException('时间范围格式不正确');
            }
        }
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private function normaliseIds(array $ids, string $message): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            throw new BusinessException($message);
        }

        return $ids;
    }
}
