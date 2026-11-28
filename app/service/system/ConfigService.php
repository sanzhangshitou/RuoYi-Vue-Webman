<?php

declare(strict_types=1);

namespace app\service\system;

use app\constant\CacheKey;
use app\dto\PageRequest;
use app\dto\SystemConfigInput;
use app\entity\system\SysConfig;
use app\model\system\SysConfig as SysConfigModel;
use app\repository\system\ConfigRepository;
use app\support\RedisStore;
use support\exception\BusinessException;
use Throwable;

final class ConfigService
{
    public function __construct(
        private readonly ConfigRepository $repository = new ConfigRepository(),
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<SysConfig>, total: int}
     */
    public function paginate(array $filters, PageRequest $page): array
    {
        $params = is_array($filters['params'] ?? null) ? $filters['params'] : [];
        foreach (['beginTime', 'endTime'] as $field) {
            $value = trim((string) ($params[$field] ?? ''));
            if ($value === '') {
                continue;
            }
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10));
            if ($date === false || $date->format('Y-m-d') !== substr($value, 0, 10)) {
                throw new BusinessException('时间范围格式不正确');
            }
        }

        return $this->repository->paginate($filters, $page);
    }

    public function findById(int $configId): ?SysConfig
    {
        return $this->repository->findById($configId);
    }

    public function getValueByKey(string $configKey): string
    {
        if ($configKey === '') {
            return '';
        }

        $cacheKey = CacheKey::SYS_CONFIG . $configKey;
        $cached = RedisStore::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $config = $this->repository->findByKey($configKey);
        if ($config === null || $config->configValue === '') {
            return '';
        }

        RedisStore::set($cacheKey, $config->configValue);

        return $config->configValue;
    }

    public function isCaptchaEnabled(): bool
    {
        $value = $this->getValueByKey('sys.account.captchaEnabled');
        if ($value === '') {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN) === true;
    }

    public function create(SystemConfigInput $input, string $operator): SysConfig
    {
        $this->validateInput($input);
        $this->assertKeyUnique($input);
        $now = date('Y-m-d H:i:s');

        $configId = $this->repository->insert([
            'config_name' => $input->configName,
            'config_key' => $input->configKey,
            'config_value' => $input->configValue,
            'config_type' => $input->configType,
            'create_by' => $operator,
            'create_time' => $now,
            'update_by' => '',
            'update_time' => null,
            'remark' => $input->remark,
        ]);

        $config = $this->repository->findById($configId);
        if ($config === null) {
            throw new BusinessException('新增参数失败');
        }
        RedisStore::set(CacheKey::SYS_CONFIG . $config->configKey, $config->configValue);

        return $config;
    }

    public function update(SystemConfigInput $input, string $operator): SysConfig
    {
        if ($input->configId === null || $input->configId <= 0) {
            throw new BusinessException('参数主键不能为空');
        }
        $this->validateInput($input);
        $this->assertKeyUnique($input);

        $existing = $this->repository->findById($input->configId);
        if ($existing === null) {
            throw new BusinessException('参数配置不存在');
        }

        $this->repository->update($input->configId, [
            'config_name' => $input->configName,
            'config_key' => $input->configKey,
            'config_value' => $input->configValue,
            'config_type' => $input->configType,
            'update_by' => $operator,
            'update_time' => date('Y-m-d H:i:s'),
            'remark' => $input->remark,
        ]);

        if ($existing->configKey !== $input->configKey) {
            RedisStore::delete(CacheKey::SYS_CONFIG . $existing->configKey);
        }
        RedisStore::set(CacheKey::SYS_CONFIG . $input->configKey, $input->configValue);

        $config = $this->repository->findById($input->configId);
        if ($config === null) {
            throw new BusinessException('修改参数失败');
        }

        return $config;
    }

    /**
     * @param list<int> $configIds
     */
    public function delete(array $configIds): void
    {
        $configIds = array_values(array_unique(array_filter(
            $configIds,
            static fn (int $id): bool => $id > 0,
        )));
        if ($configIds === []) {
            throw new BusinessException('参数主键不能为空');
        }

        $configs = $this->repository->findByIds($configIds);
        if (count($configs) !== count($configIds)) {
            throw new BusinessException('部分参数配置不存在，请刷新后重试');
        }
        foreach ($configs as $config) {
            if ($config->configType === 'Y') {
                throw new BusinessException(sprintf('内置参数【%s】不能删除', $config->configKey));
            }
        }

        $connection = (new SysConfigModel())->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->deleteByIds($configIds);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        foreach ($configs as $config) {
            RedisStore::delete(CacheKey::SYS_CONFIG . $config->configKey);
        }
    }

    public function resetCache(): void
    {
        RedisStore::clear(CacheKey::SYS_CONFIG . '*');
        foreach ($this->repository->findAll() as $config) {
            if ($config->configValue !== '') {
                RedisStore::set(CacheKey::SYS_CONFIG . $config->configKey, $config->configValue);
            }
        }
    }

    private function validateInput(SystemConfigInput $input): void
    {
        if ($input->configName === '') {
            throw new BusinessException('参数名称不能为空');
        }
        if (mb_strlen($input->configName) > 100) {
            throw new BusinessException('参数名称不能超过100个字符');
        }
        if ($input->configKey === '') {
            throw new BusinessException('参数键名不能为空');
        }
        if (mb_strlen($input->configKey) > 100) {
            throw new BusinessException('参数键名长度不能超过100个字符');
        }
        if ($input->configValue === '') {
            throw new BusinessException('参数键值不能为空');
        }
        if (mb_strlen($input->configValue) > 500) {
            throw new BusinessException('参数键值不能超过500个字符');
        }
        if (!in_array($input->configType, ['Y', 'N'], true)) {
            throw new BusinessException('系统内置标识只能为 Y 或 N');
        }
    }

    private function assertKeyUnique(SystemConfigInput $input): void
    {
        $existing = $this->repository->findByKey($input->configKey);
        if ($existing !== null && $existing->configId !== $input->configId) {
            throw new BusinessException('参数键名已存在');
        }
    }

}
