<?php

declare(strict_types=1);

namespace AuditTrail\Core\Transport;

use AuditTrail\Core\AuditRecord;

interface TransportInterface
{
    /**
     * Sends an AuditRecord to its centralized destination.
     */
    public function send(AuditRecord $record): bool;

    public function name(): string;
}
