<?php

declare(strict_types=1);

// Simple PSR-4 autoloader so the library & demo run without requiring composer install
spl_autoload_register(static function (string $class): void {
    $prefix = 'AuditTrail\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use AuditTrail\Core\AuditExporter;
use AuditTrail\Core\AuditManager;
use AuditTrail\Core\AuditRecord;
use AuditTrail\Core\DataMasker;
use AuditTrail\Core\RequestContext;
use AuditTrail\Core\Transport\HybridTransport;
use AuditTrail\Core\Transport\PdoCentralizedTransport;
use AuditTrail\Core\UserContext;

function createDemoServices(): array
{
    $storageDir = __DIR__ . '/storage';
    if (!is_dir($storageDir)) {
        mkdir($storageDir, 0777, true);
    }

    $dbPath = $storageDir . '/centralized_audit.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);
    $transport = new PdoCentralizedTransport($pdo, 'audit_logs');
    $transport->ensureSchema();

    $masker = new DataMasker();
    $hybrid = new HybridTransport(
        apiTransport: null,
        databaseTransport: $transport,
        strategy: HybridTransport::STRATEGY_DB_PRIMARY
    );

    $manager = new AuditManager(
        systemCode: 'CORE_DEMO',
        transport: $hybrid,
        masker: $masker,
        userResolver: static fn (): UserContext => new UserContext('USR-101', 'Zahrah Amin', 'Lead Developer'),
        requestResolver: static fn (): RequestContext => RequestContext::fromGlobals(),
        queryStore: $transport,
    );

    $stats = $transport->stats();
    if (($stats['total_logs'] ?? 0) === 0) {
        seedDemoAuditLogs($transport, $masker);
    }

    return [
        'pdo' => $pdo,
        'transport' => $transport,
        'masker' => $masker,
        'manager' => $manager,
        'exporter' => new AuditExporter(),
    ];
}

function resetDemoDatabase(PDO $pdo, PdoCentralizedTransport $transport, DataMasker $masker): void
{
    $pdo->exec('DELETE FROM audit_logs');
    seedDemoAuditLogs($transport, $masker);
}

function seedDemoAuditLogs(PdoCentralizedTransport $transport, DataMasker $masker): void
{
    $now = time();

    $samples = [
        // 1. Auto Audit + Change Tracking + Data Masking (HRMS)
        [
            'system_code' => 'HRMS',
            'module' => 'StaffProfile',
            'category' => 'audit_trail',
            'event' => 'updated',
            'tags' => ['hr', 'profile-update', 'pii-masked'],
            'user_id' => 'USR-104',
            'user_name' => 'Aisyah Rahman',
            'user_role' => 'HR Officer',
            'auditable_type' => 'App\\Models\\Employee',
            'auditable_id' => 'EMP-2041',
            'old_values' => $masker->maskPayload([
                'full_name' => 'Ahmad Farid',
                'department' => 'Operations',
                'salary_grade' => 'N41',
                'ic_number' => '920415-10-5432',
                'bank_account' => '164012349876',
            ]),
            'new_values' => $masker->maskPayload([
                'full_name' => 'Ahmad Farid',
                'department' => 'Digital Engineering',
                'salary_grade' => 'N44',
                'ic_number' => '920415-10-5432',
                'bank_account' => '164012349999',
            ]),
            'changed_fields' => ['department', 'salary_grade', 'bank_account'],
            'ip_address' => '10.24.18.42',
            'url' => 'https://hrms.internal/employees/EMP-2041',
            'http_method' => 'PUT',
            'user_agent' => 'Mozilla/5.0 Chrome/128.0',
            'browser' => 'Google Chrome',
            'request_id' => 'req-hrms-88412a',
            'transport_mode' => 'database',
            'created_at' => gmdate('Y-m-d H:i:s', $now - 7200),
        ],
        // 2. Auto Audit - Created (Student Portal)
        [
            'system_code' => 'STUDENT_PORTAL',
            'module' => 'Registration',
            'category' => 'audit_trail',
            'event' => 'created',
            'tags' => ['student', 'onboarding', 'auto-audit'],
            'user_id' => 'USR-209',
            'user_name' => 'Nurul Huda',
            'user_role' => 'Registrar',
            'auditable_type' => 'App\\Models\\Student',
            'auditable_id' => 'STD-9081',
            'old_values' => null,
            'new_values' => $masker->maskPayload([
                'matric_no' => 'A20260091',
                'name' => 'Daniel Hakim',
                'program' => 'BSc Software Engineering',
                'password' => 'SuperSecret123!',
                'phone' => '0123456789',
            ]),
            'changed_fields' => ['matric_no', 'name', 'program', 'password', 'phone'],
            'ip_address' => '172.16.4.19',
            'url' => 'https://portal.edu.my/api/students',
            'http_method' => 'POST',
            'user_agent' => 'Mozilla/5.0 Edg/128.0',
            'browser' => 'Microsoft Edge',
            'request_id' => 'req-std-19201c',
            'transport_mode' => 'api',
            'created_at' => gmdate('Y-m-d H:i:s', $now - 5400),
        ],
        // 3. Manual Audit / Activity Logging (Auth)
        [
            'system_code' => 'CORE_APP',
            'module' => 'Authentication',
            'category' => 'activity_log',
            'event' => 'role_permission_exported',
            'tags' => ['security', 'manual-audit', 'compliance'],
            'user_id' => 'USR-101',
            'user_name' => 'Zahrah Amin',
            'user_role' => 'System Admin',
            'new_values' => [
                'report_type' => 'Access Control Matrix',
                'scope' => 'All Modules',
                'record_count' => 148,
            ],
            'ip_address' => '10.24.18.10',
            'url' => 'https://core.internal/admin/security/export',
            'http_method' => 'POST',
            'user_agent' => 'Mozilla/5.0 Chrome/128.0',
            'browser' => 'Google Chrome',
            'request_id' => 'req-core-55310b',
            'transport_mode' => 'database',
            'created_at' => gmdate('Y-m-d H:i:s', $now - 3800),
        ],
        // 4. Transaction Tracking (Billing Portal)
        [
            'system_code' => 'BILLING_PORTAL',
            'module' => 'PaymentGateway',
            'category' => 'transaction_history',
            'event' => 'status_changed',
            'tags' => ['payment', 'fpx', 'settlement'],
            'user_id' => 'USR-312',
            'user_name' => 'Faizal Azman',
            'user_role' => 'Finance Approver',
            'old_values' => ['status' => 'PENDING_VERIFICATION'],
            'new_values' => $masker->maskPayload([
                'status' => 'APPROVED',
                'amount_myr' => '14500.00',
                'card_number' => '4532891022338844',
                'gateway_ref' => 'FPX-2026-99182',
            ]),
            'changed_fields' => ['status'],
            'transaction_ref' => 'INV-2026-00481',
            'previous_status' => 'PENDING_VERIFICATION',
            'new_status' => 'APPROVED',
            'ip_address' => '10.24.20.88',
            'url' => 'https://billing.internal/invoices/INV-2026-00481/approve',
            'http_method' => 'PATCH',
            'user_agent' => 'Mozilla/5.0 Firefox/130.0',
            'browser' => 'Mozilla Firefox',
            'request_id' => 'req-bill-77219f',
            'transport_mode' => 'hybrid_dual',
            'created_at' => gmdate('Y-m-d H:i:s', $now - 2400),
        ],
        // 5. Exception Tracking (e-Procurement)
        [
            'system_code' => 'E_PROCUREMENT',
            'module' => 'TenderSubmission',
            'category' => 'error_log',
            'event' => 'exception',
            'tags' => ['error', 'timeout', 'vendor-api'],
            'user_id' => 'USR-502',
            'user_name' => 'Hafizuddin Ali',
            'user_role' => 'Procurement Officer',
            'exception_class' => 'RuntimeException',
            'exception_message' => 'External ePerolehan verification gateway timed out after 5000ms for tender TND-2026-88.',
            'stack_trace' => "TenderSyncService.php:142\n#0 VendorController->submit(Request) at TenderController.php:68\n#1 Pipeline->then() at Router.php:412",
            'ip_address' => '10.24.30.15',
            'url' => 'https://procure.internal/api/tenders/TND-2026-88/verify',
            'http_method' => 'POST',
            'user_agent' => 'PostmanRuntime/7.40.0',
            'browser' => 'Postman API Client',
            'request_id' => 'req-proc-30194e',
            'transport_mode' => 'hybrid_db_fallback',
            'created_at' => gmdate('Y-m-d H:i:s', $now - 1200),
        ],
        // 6. Auto Audit - Deleted (e-Procurement)
        [
            'system_code' => 'E_PROCUREMENT',
            'module' => 'DraftPurchaseOrder',
            'category' => 'audit_trail',
            'event' => 'deleted',
            'tags' => ['procurement', 'cleanup', 'soft-delete'],
            'user_id' => 'USR-502',
            'user_name' => 'Hafizuddin Ali',
            'user_role' => 'Procurement Officer',
            'auditable_type' => 'App\\Models\\PurchaseOrder',
            'auditable_id' => 'PO-2026-119',
            'old_values' => [
                'po_number' => 'PO-2026-119',
                'vendor' => 'Syarikat Maju Jaya Sdn Bhd',
                'total_amount' => '8200.00',
                'status' => 'DRAFT',
            ],
            'new_values' => null,
            'changed_fields' => ['po_number', 'vendor', 'total_amount', 'status'],
            'ip_address' => '10.24.30.15',
            'url' => 'https://procure.internal/purchase-orders/PO-2026-119',
            'http_method' => 'DELETE',
            'user_agent' => 'Mozilla/5.0 Chrome/128.0',
            'browser' => 'Google Chrome',
            'request_id' => 'req-proc-91204d',
            'transport_mode' => 'api',
            'created_at' => gmdate('Y-m-d H:i:s', $now - 450),
        ],
    ];

    foreach ($samples as $sample) {
        $transport->send(AuditRecord::fromArray($sample));
    }
}
