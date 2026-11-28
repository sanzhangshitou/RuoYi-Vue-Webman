<?php

declare(strict_types=1);

namespace app\entity\monitor;

final class SysOperLog
{
    public function __construct(
        public readonly int $operId,
        public readonly string $title,
        public readonly int $businessType,
        public readonly string $method,
        public readonly string $requestMethod,
        public readonly int $operatorType,
        public readonly string $operName,
        public readonly string $deptName,
        public readonly string $operUrl,
        public readonly string $operIp,
        public readonly string $operLocation,
        public readonly string $operParam,
        public readonly string $jsonResult,
        public readonly int $status,
        public readonly string $errorMsg,
        public readonly ?string $operTime,
        public readonly int $costTime,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['oper_id'],
            (string) ($row['title'] ?? ''),
            (int) ($row['business_type'] ?? 0),
            (string) ($row['method'] ?? ''),
            (string) ($row['request_method'] ?? ''),
            (int) ($row['operator_type'] ?? 0),
            (string) ($row['oper_name'] ?? ''),
            (string) ($row['dept_name'] ?? ''),
            (string) ($row['oper_url'] ?? ''),
            (string) ($row['oper_ip'] ?? ''),
            (string) ($row['oper_location'] ?? ''),
            (string) ($row['oper_param'] ?? ''),
            (string) ($row['json_result'] ?? ''),
            (int) ($row['status'] ?? 0),
            (string) ($row['error_msg'] ?? ''),
            isset($row['oper_time']) ? (string) $row['oper_time'] : null,
            (int) ($row['cost_time'] ?? 0),
        );
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'operId' => $this->operId,
            'title' => $this->title,
            'businessType' => $this->businessType,
            'method' => $this->method,
            'requestMethod' => $this->requestMethod,
            'operatorType' => $this->operatorType,
            'operName' => $this->operName,
            'deptName' => $this->deptName,
            'operUrl' => $this->operUrl,
            'operIp' => $this->operIp,
            'operLocation' => $this->operLocation,
            'operParam' => $this->operParam,
            'jsonResult' => $this->jsonResult,
            'status' => $this->status,
            'errorMsg' => $this->errorMsg,
            'operTime' => $this->operTime,
            'costTime' => $this->costTime,
        ];
    }
}
