<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Facades;

use AuditTrail\Core\AuditManager;
use AuditTrail\Core\AuditRecord;
use Illuminate\Support\Facades\Facade;

/**
 * @method static AuditRecord recordAutoAudit(string $module, string $event, string $auditableType, int|string $auditableId, ?array $oldAttributes = null, ?array $newAttributes = null, array $tags = [], array $extraMaskedKeys = [], array $excludedKeys = ['updated_at', 'remember_token'])
 * @method static AuditRecord logActivity(string $module, string $event, ?array $details = null, array $tags = [], ?string $auditableType = null, int|string|null $auditableId = null)
 * @method static AuditRecord logTransaction(string $module, string $transactionRef, string $previousStatus, string $newStatus, ?array $payload = null, array $tags = [])
 * @method static AuditRecord logException(string $module, \Throwable $exception, array $tags = ['error', 'exception'])
 * @method static AuditRecord ingest(array $payload)
 * @method static array search(array $filters = [], int $limit = 50, int $offset = 0)
 * @method static array|null find(int|string $idOrUuid)
 * @method static array stats()
 */
class AuditTrail extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AuditManager::class;
    }
}
