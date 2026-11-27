<?php

declare(strict_types=1);

namespace AuditTrail\Core\Transport;

use AuditTrail\Core\AuditRecord;

/**
 * Hybrid transport supporting both Centralized Database and HTTP API ingestion
 * for multi-system architectures.
 */
final class HybridTransport implements TransportInterface
{
    public const STRATEGY_API_WITH_DB_FALLBACK = 'api_with_db_fallback';
    public const STRATEGY_DB_PRIMARY = 'db_primary';
    public const STRATEGY_DUAL_WRITE = 'dual_write';

    public function __construct(
        private readonly ?TransportInterface $apiTransport = null,
        private readonly ?TransportInterface $databaseTransport = null,
        private readonly string $strategy = self::STRATEGY_API_WITH_DB_FALLBACK,
    ) {
    }

    public function name(): string
    {
        return 'hybrid';
    }

    public function send(AuditRecord $record): bool
    {
        return match ($this->strategy) {
            self::STRATEGY_DUAL_WRITE => $this->sendDualWrite($record),
            self::STRATEGY_DB_PRIMARY => $this->sendDbPrimary($record),
            default => $this->sendApiWithFallback($record),
        };
    }

    private function sendApiWithFallback(AuditRecord $record): bool
    {
        if ($this->apiTransport !== null && $this->apiTransport->send($record->withTransportMode('api'))) {
            return true;
        }

        if ($this->databaseTransport !== null) {
            return $this->databaseTransport->send($record->withTransportMode('hybrid_db_fallback'));
        }

        return false;
    }

    private function sendDbPrimary(AuditRecord $record): bool
    {
        if ($this->databaseTransport !== null && $this->databaseTransport->send($record->withTransportMode('database'))) {
            return true;
        }

        if ($this->apiTransport !== null) {
            return $this->apiTransport->send($record->withTransportMode('hybrid_api_fallback'));
        }

        return false;
    }

    private function sendDualWrite(AuditRecord $record): bool
    {
        $dbOk = $this->databaseTransport?->send($record->withTransportMode('hybrid_dual')) ?? false;
        $apiOk = $this->apiTransport?->send($record->withTransportMode('hybrid_dual')) ?? false;
        return $dbOk || $apiOk;
    }
}
