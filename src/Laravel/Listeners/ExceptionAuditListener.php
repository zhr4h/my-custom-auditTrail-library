<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Listeners;

use AuditTrail\Core\AuditManager;
use Throwable;

class ExceptionAuditListener
{
    public function __construct(private readonly AuditManager $manager)
    {
    }

    public function report(Throwable $exception, string $module = 'ExceptionHandler', array $tags = ['error', 'unhandled']): void
    {
        $this->manager->logException($module, $exception, $tags);
    }
}
