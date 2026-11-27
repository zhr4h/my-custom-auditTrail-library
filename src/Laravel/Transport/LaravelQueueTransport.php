<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Transport;

use AuditTrail\Core\AuditRecord;
use AuditTrail\Core\Transport\TransportInterface;
use AuditTrail\Laravel\Jobs\DispatchAuditLogJob;

final class LaravelQueueTransport implements TransportInterface
{
    public function __construct(
        private readonly ?string $queueConnection = null,
        private readonly string $queueName = 'audit-logs',
    ) {
    }

    public function name(): string
    {
        return 'queue';
    }

    public function send(AuditRecord $record): bool
    {
        $pending = DispatchAuditLogJob::dispatch($record->withTransportMode('queue')->toArray())
            ->onQueue($this->queueName);

        if ($this->queueConnection !== null && $this->queueConnection !== 'default') {
            $pending->onConnection($this->queueConnection);
        }

        return true;
    }
}
