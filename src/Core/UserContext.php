<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Identifies the authenticated actor or system service performing an action.
 */
final class UserContext
{
    public function __construct(
        public readonly ?string $userId = null,
        public readonly ?string $userName = null,
        public readonly ?string $userRole = null,
    ) {
    }

    public static function system(string $serviceName = 'System Scheduler'): self
    {
        return new self('SYSTEM', $serviceName, 'system');
    }
}
