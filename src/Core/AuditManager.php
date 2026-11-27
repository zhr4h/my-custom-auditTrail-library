<?php

declare(strict_types=1);

namespace AuditTrail\Core;

use AuditTrail\Core\Transport\PdoCentralizedTransport;
use AuditTrail\Core\Transport\TransportInterface;
use Throwable;

/**
 * Primary service orchestrating Auto Audit, Manual Audit, Transaction Tracking,
 * Exception Tracking, Data Masking, User & Request Tracking, and Querying.
 */
final class AuditManager
{
    /** @var callable(): UserContext */
    private $userResolver;

    /** @var callable(): RequestContext */
    private $requestResolver;

    private readonly ChangeTracker $changeTracker;

    public function __construct(
        private readonly string $systemCode,
        private readonly TransportInterface $transport,
        private readonly DataMasker $masker = new DataMasker(),
        ?callable $userResolver = null,
        ?callable $requestResolver = null,
        private readonly ?PdoCentralizedTransport $queryStore = null,
    ) {
        $this->changeTracker = new ChangeTracker($this->masker);
        $this->userResolver = $userResolver ?? static fn (): UserContext => UserContext::system();
        $this->requestResolver = $requestResolver ?? static fn (): RequestContext => RequestContext::fromGlobals();
    }

    public function getSystemCode(): string
    {
        return $this->systemCode;
    }

    public function getMasker(): DataMasker
    {
        return $this->masker;
    }

    /**
     * Auto Audit + Change Tracking (Insert, Update, Delete, Restore).
     *
     * @param array<string, mixed>|null $oldAttributes
     * @param array<string, mixed>|null $newAttributes
     * @param string[] $tags
     * @param string[] $extraMaskedKeys
     * @param string[] $excludedKeys
     */
    public function recordAutoAudit(
        string $module,
        string $event,
        string $auditableType,
        int|string $auditableId,
        ?array $oldAttributes = null,
        ?array $newAttributes = null,
        array $tags = [],
        array $extraMaskedKeys = [],
        array $excludedKeys = ['updated_at', 'remember_token'],
        ?UserContext $user = null,
        ?RequestContext $request = null,
        ?string $systemCode = null,
        array $metadata = [],
    ): AuditRecord {
        $diff = $this->changeTracker->computeDiff($event, $oldAttributes, $newAttributes, $extraMaskedKeys, $excludedKeys);
        $userCtx = $user ?? ($this->userResolver)();
        $reqCtx = $request ?? ($this->requestResolver)();

        $record = new AuditRecord(
            auditUuid: AuditRecord::generateUuid(),
            systemCode: $systemCode ?? $this->systemCode,
            module: $module,
            category: AuditCategory::AUDIT_TRAIL,
            event: $event,
            tags: $tags,
            userId: $userCtx->userId,
            userName: $userCtx->userName,
            userRole: $userCtx->userRole,
            auditableType: $auditableType,
            auditableId: (string) $auditableId,
            oldValues: $diff['old_values'],
            newValues: $diff['new_values'],
            changedFields: $diff['changed_fields'],
            ipAddress: $reqCtx->ipAddress,
            url: $reqCtx->url,
            httpMethod: $reqCtx->httpMethod,
            userAgent: $reqCtx->userAgent,
            browser: $reqCtx->browser,
            requestId: $reqCtx->requestId,
            metadata: $this->masker->maskPayload($metadata, $extraMaskedKeys) ?? [],
            transportMode: $this->transport->name(),
            createdAt: gmdate('Y-m-d H:i:s'),
        );

        $this->transport->send($record);
        return $record;
    }

    /**
     * Manual Audit / Activity Logging via service call.
     *
     * @param array<string, mixed>|null $details
     * @param string[] $tags
     */
    public function logActivity(
        string $module,
        string $event,
        ?array $details = null,
        array $tags = [],
        ?string $auditableType = null,
        int|string|null $auditableId = null,
        ?UserContext $user = null,
        ?RequestContext $request = null,
        ?string $systemCode = null,
        array $metadata = [],
    ): AuditRecord {
        $userCtx = $user ?? ($this->userResolver)();
        $reqCtx = $request ?? ($this->requestResolver)();

        $record = new AuditRecord(
            auditUuid: AuditRecord::generateUuid(),
            systemCode: $systemCode ?? $this->systemCode,
            module: $module,
            category: AuditCategory::ACTIVITY_LOG,
            event: $event,
            tags: $tags,
            userId: $userCtx->userId,
            userName: $userCtx->userName,
            userRole: $userCtx->userRole,
            auditableType: $auditableType,
            auditableId: $auditableId !== null ? (string) $auditableId : null,
            newValues: $this->masker->maskPayload($details),
            ipAddress: $reqCtx->ipAddress,
            url: $reqCtx->url,
            httpMethod: $reqCtx->httpMethod,
            userAgent: $reqCtx->userAgent,
            browser: $reqCtx->browser,
            requestId: $reqCtx->requestId,
            metadata: $this->masker->maskPayload($metadata) ?? [],
            transportMode: $this->transport->name(),
            createdAt: gmdate('Y-m-d H:i:s'),
        );

        $this->transport->send($record);
        return $record;
    }

    /**
     * Transaction Tracking (status transitions across workflow/payment/order modules).
     *
     * @param array<string, mixed>|null $payload
     * @param string[] $tags
     */
    public function logTransaction(
        string $module,
        string $transactionRef,
        string $previousStatus,
        string $newStatus,
        ?array $payload = null,
        array $tags = [],
        ?UserContext $user = null,
        ?RequestContext $request = null,
        ?string $systemCode = null,
        array $metadata = [],
    ): AuditRecord {
        $userCtx = $user ?? ($this->userResolver)();
        $reqCtx = $request ?? ($this->requestResolver)();

        $record = new AuditRecord(
            auditUuid: AuditRecord::generateUuid(),
            systemCode: $systemCode ?? $this->systemCode,
            module: $module,
            category: AuditCategory::TRANSACTION_HISTORY,
            event: 'status_changed',
            tags: $tags,
            userId: $userCtx->userId,
            userName: $userCtx->userName,
            userRole: $userCtx->userRole,
            oldValues: ['status' => $previousStatus],
            newValues: array_merge(['status' => $newStatus], $this->masker->maskPayload($payload) ?? []),
            changedFields: ['status'],
            transactionRef: $transactionRef,
            previousStatus: $previousStatus,
            newStatus: $newStatus,
            ipAddress: $reqCtx->ipAddress,
            url: $reqCtx->url,
            httpMethod: $reqCtx->httpMethod,
            userAgent: $reqCtx->userAgent,
            browser: $reqCtx->browser,
            requestId: $reqCtx->requestId,
            metadata: $this->masker->maskPayload($metadata) ?? [],
            transportMode: $this->transport->name(),
            createdAt: gmdate('Y-m-d H:i:s'),
        );

        $this->transport->send($record);
        return $record;
    }

    /**
     * Exception Tracking (captures Throwable details, trace, and request context).
     *
     * @param string[] $tags
     */
    public function logException(
        string $module,
        Throwable $exception,
        array $tags = ['error', 'exception'],
        ?UserContext $user = null,
        ?RequestContext $request = null,
        ?string $systemCode = null,
        array $metadata = [],
    ): AuditRecord {
        $userCtx = $user ?? ($this->userResolver)();
        $reqCtx = $request ?? ($this->requestResolver)();

        $trace = sprintf(
            "%s:%d\n%s",
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );

        $record = new AuditRecord(
            auditUuid: AuditRecord::generateUuid(),
            systemCode: $systemCode ?? $this->systemCode,
            module: $module,
            category: AuditCategory::ERROR_LOG,
            event: 'exception',
            tags: $tags,
            userId: $userCtx->userId,
            userName: $userCtx->userName,
            userRole: $userCtx->userRole,
            exceptionClass: $exception::class,
            exceptionMessage: $exception->getMessage(),
            stackTrace: mb_substr($trace, 0, 8000),
            ipAddress: $reqCtx->ipAddress,
            url: $reqCtx->url,
            httpMethod: $reqCtx->httpMethod,
            userAgent: $reqCtx->userAgent,
            browser: $reqCtx->browser,
            requestId: $reqCtx->requestId,
            metadata: $this->masker->maskPayload($metadata) ?? [],
            transportMode: $this->transport->name(),
            createdAt: gmdate('Y-m-d H:i:s'),
        );

        $this->transport->send($record);
        return $record;
    }

    /**
     * Ingests an external AuditRecord payload (from multi-system HTTP API).
     *
     * @param array<string, mixed> $payload
     */
    public function ingest(array $payload): AuditRecord
    {
        if (isset($payload['old_values']) && is_array($payload['old_values'])) {
            $payload['old_values'] = $this->masker->maskPayload($payload['old_values']);
        }
        if (isset($payload['new_values']) && is_array($payload['new_values'])) {
            $payload['new_values'] = $this->masker->maskPayload($payload['new_values']);
        }
        if (isset($payload['metadata']) && is_array($payload['metadata'])) {
            $payload['metadata'] = $this->masker->maskPayload($payload['metadata']) ?? [];
        }

        $record = AuditRecord::fromArray($payload);
        $this->transport->send($record);
        return $record;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{data: array<int, array<string, mixed>>, total: int}
     */
    public function search(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        if ($this->queryStore === null) {
            return ['data' => [], 'total' => 0];
        }
        return $this->queryStore->query($filters, $limit, $offset);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int|string $idOrUuid): ?array
    {
        return $this->queryStore?->findById($idOrUuid);
    }

    /**
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        if ($this->queryStore === null) {
            return ['total_logs' => 0, 'by_category' => [], 'by_system' => [], 'by_transport' => [], 'modules' => [], 'users' => []];
        }
        return $this->queryStore->stats();
    }
}
