<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Defines the four core modules shown in the library architecture.
 */
final class AuditCategory
{
    public const AUDIT_TRAIL = 'audit_trail';
    public const ACTIVITY_LOG = 'activity_log';
    public const TRANSACTION_HISTORY = 'transaction_history';
    public const ERROR_LOG = 'error_log';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::AUDIT_TRAIL => 'Audit Trail',
            self::ACTIVITY_LOG => 'Activity Logging',
            self::TRANSACTION_HISTORY => 'Transaction History',
            self::ERROR_LOG => 'Error Logging',
        ];
    }

    public static function isValid(string $category): bool
    {
        return array_key_exists($category, self::labels());
    }
}
