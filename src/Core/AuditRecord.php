<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Immutable representation of a centralized audit log entry.
 */
final class AuditRecord
{
    public function __construct(
        public readonly string $auditUuid,
        public readonly string $systemCode,
        public readonly string $module,
        public readonly string $category,
        public readonly string $event,
        public readonly array $tags = [],
        public readonly ?string $userId = null,
        public readonly ?string $userName = null,
        public readonly ?string $userRole = null,
        public readonly ?string $auditableType = null,
        public readonly ?string $auditableId = null,
        public readonly ?array $oldValues = null,
        public readonly ?array $newValues = null,
        public readonly ?array $changedFields = null,
        public readonly ?string $transactionRef = null,
        public readonly ?string $previousStatus = null,
        public readonly ?string $newStatus = null,
        public readonly ?string $exceptionClass = null,
        public readonly ?string $exceptionMessage = null,
        public readonly ?string $stackTrace = null,
        public readonly ?string $ipAddress = null,
        public readonly ?string $url = null,
        public readonly ?string $httpMethod = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $browser = null,
        public readonly ?string $requestId = null,
        public readonly array $metadata = [],
        public readonly string $transportMode = 'database',
        public readonly ?string $createdAt = null,
    ) {
    }

    public static function generateUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'audit_uuid' => $this->auditUuid,
            'system_code' => $this->systemCode,
            'module' => $this->module,
            'category' => $this->category,
            'event' => $this->event,
            'tags' => $this->tags,
            'user_id' => $this->userId,
            'user_name' => $this->userName,
            'user_role' => $this->userRole,
            'auditable_type' => $this->auditableType,
            'auditable_id' => $this->auditableId,
            'old_values' => $this->oldValues,
            'new_values' => $this->newValues,
            'changed_fields' => $this->changedFields,
            'transaction_ref' => $this->transactionRef,
            'previous_status' => $this->previousStatus,
            'new_status' => $this->newStatus,
            'exception_class' => $this->exceptionClass,
            'exception_message' => $this->exceptionMessage,
            'stack_trace' => $this->stackTrace,
            'ip_address' => $this->ipAddress,
            'url' => $this->url,
            'http_method' => $this->httpMethod,
            'user_agent' => $this->userAgent,
            'browser' => $this->browser,
            'request_id' => $this->requestId,
            'metadata' => $this->metadata,
            'transport_mode' => $this->transportMode,
            'created_at' => $this->createdAt ?? gmdate('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $category = (string) ($data['category'] ?? AuditCategory::ACTIVITY_LOG);
        if (!AuditCategory::isValid($category)) {
            $category = AuditCategory::ACTIVITY_LOG;
        }

        return new self(
            auditUuid: (string) ($data['audit_uuid'] ?? self::generateUuid()),
            systemCode: (string) ($data['system_code'] ?? 'CORE_APP'),
            module: (string) ($data['module'] ?? 'General'),
            category: $category,
            event: (string) ($data['event'] ?? 'custom'),
            tags: is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
            userId: isset($data['user_id']) ? (string) $data['user_id'] : null,
            userName: isset($data['user_name']) ? (string) $data['user_name'] : null,
            userRole: isset($data['user_role']) ? (string) $data['user_role'] : null,
            auditableType: isset($data['auditable_type']) ? (string) $data['auditable_type'] : null,
            auditableId: isset($data['auditable_id']) ? (string) $data['auditable_id'] : null,
            oldValues: is_array($data['old_values'] ?? null) ? $data['old_values'] : null,
            newValues: is_array($data['new_values'] ?? null) ? $data['new_values'] : null,
            changedFields: is_array($data['changed_fields'] ?? null) ? $data['changed_fields'] : null,
            transactionRef: isset($data['transaction_ref']) ? (string) $data['transaction_ref'] : null,
            previousStatus: isset($data['previous_status']) ? (string) $data['previous_status'] : null,
            newStatus: isset($data['new_status']) ? (string) $data['new_status'] : null,
            exceptionClass: isset($data['exception_class']) ? (string) $data['exception_class'] : null,
            exceptionMessage: isset($data['exception_message']) ? (string) $data['exception_message'] : null,
            stackTrace: isset($data['stack_trace']) ? (string) $data['stack_trace'] : null,
            ipAddress: isset($data['ip_address']) ? (string) $data['ip_address'] : null,
            url: isset($data['url']) ? (string) $data['url'] : null,
            httpMethod: isset($data['http_method']) ? (string) $data['http_method'] : null,
            userAgent: isset($data['user_agent']) ? (string) $data['user_agent'] : null,
            browser: isset($data['browser']) ? (string) $data['browser'] : null,
            requestId: isset($data['request_id']) ? (string) $data['request_id'] : null,
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            transportMode: (string) ($data['transport_mode'] ?? 'database'),
            createdAt: isset($data['created_at']) ? (string) $data['created_at'] : gmdate('Y-m-d H:i:s'),
        );
    }

    public function withTransportMode(string $mode): self
    {
        $data = $this->toArray();
        $data['transport_mode'] = $mode;
        return self::fromArray($data);
    }
}
