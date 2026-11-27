<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/demo/bootstrap.php';

use AuditTrail\Core\AuditCategory;
use AuditTrail\Core\AuditExporter;
use AuditTrail\Core\AuditManager;
use AuditTrail\Core\AuditRecord;
use AuditTrail\Core\ChangeTracker;
use AuditTrail\Core\DataMasker;
use AuditTrail\Core\RequestContext;
use AuditTrail\Core\Transport\HybridTransport;
use AuditTrail\Core\Transport\PdoCentralizedTransport;
use AuditTrail\Core\Transport\TransportInterface;
use AuditTrail\Core\UserContext;

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

// Setup isolated in-memory SQLite centralized DB
$pdo = new PDO('sqlite::memory:');
$dbTransport = new PdoCentralizedTransport($pdo, 'audit_logs');
$dbTransport->ensureSchema();

$failingApiTransport = new class implements TransportInterface {
    public function send(AuditRecord $record): bool { return false; }
    public function name(): string { return 'api'; }
};

$hybrid = new HybridTransport(
    apiTransport: $failingApiTransport,
    databaseTransport: $dbTransport,
    strategy: HybridTransport::STRATEGY_API_WITH_DB_FALLBACK,
);

$masker = new DataMasker();
$manager = new AuditManager(
    systemCode: 'TEST_SYS',
    transport: $hybrid,
    masker: $masker,
    userResolver: static fn (): UserContext => new UserContext('U-99', 'Tester', 'Auditor'),
    requestResolver: static fn (): RequestContext => new RequestContext('10.1.2.3', 'https://app.test/users', 'PUT', 'Chrome/128', 'Google Chrome', 'req-test-001'),
    queryStore: $dbTransport,
);

// 1. Data Masking
$masked = $masker->maskPayload([
    'password' => 'Secret123',
    'ic_number' => '940101-10-5678',
    'nested' => ['api_key' => 'abc123456', 'name' => 'Ali'],
]);
assertTrue($masked['password'] === '********', 'DataMasker full-masks password');
assertTrue($masked['ic_number'] === '**********5678', 'DataMasker partial-masks ic_number keeping last 4');
assertTrue($masked['nested']['api_key'] === '********' && $masked['nested']['name'] === 'Ali', 'DataMasker masks nested keys without altering normal fields');

// 2. Auto Audit + Change Tracking + User & Request Tracking + Hybrid Fallback
$autoRec = $manager->recordAutoAudit(
    module: 'StaffProfile',
    event: 'updated',
    auditableType: 'App\\Models\\Employee',
    auditableId: 'EMP-1',
    oldAttributes: ['grade' => 'N41', 'password' => 'oldpass', 'updated_at' => '2026-01-01'],
    newAttributes: ['grade' => 'N44', 'password' => 'newpass', 'updated_at' => '2026-01-02'],
    tags: ['hr', 'update'],
);
assertTrue($autoRec->category === AuditCategory::AUDIT_TRAIL, 'Auto Audit uses audit_trail category');
assertTrue($autoRec->changedFields === ['grade', 'password'], 'ChangeTracker excludes updated_at and lists changed fields');
assertTrue($autoRec->oldValues['grade'] === 'N41' && $autoRec->newValues['grade'] === 'N44', 'ChangeTracker stores old and new values');
assertTrue($autoRec->newValues['password'] === '********', 'Auto Audit masks sensitive changed values');

// Verify hybrid fallback persisted in SQLite
$found = $manager->find($autoRec->auditUuid);
assertTrue($found !== null && $found['transport_mode'] === 'hybrid_db_fallback', 'HybridTransport falls back to DB when API fails');
assertTrue($found['user_id'] === 'U-99' && $found['request_id'] === 'req-test-001', 'UserContext and RequestContext persisted');

// 3. Manual Audit
$manualRec = $manager->logActivity('Security', 'exported_roles', ['count' => 12], ['compliance']);
assertTrue($manualRec->category === AuditCategory::ACTIVITY_LOG, 'Manual Audit uses activity_log category');

// 4. Transaction Tracking
$txRec = $manager->logTransaction('Payment', 'TRX-888', 'PENDING', 'APPROVED', ['card_number' => '4532891022338844'], ['fpx']);
assertTrue($txRec->category === AuditCategory::TRANSACTION_HISTORY, 'Transaction Tracking uses transaction_history category');
assertTrue($txRec->previousStatus === 'PENDING' && $txRec->newStatus === 'APPROVED', 'Transaction Tracking records status transition');
assertTrue($txRec->newValues['card_number'] === '************8844', 'Transaction Tracking masks card_number');

// 5. Exception Tracking
$errRec = $manager->logException('Billing', new RuntimeException('Gateway unreachable'));
assertTrue($errRec->category === AuditCategory::ERROR_LOG, 'Exception Tracking uses error_log category');
assertTrue($errRec->exceptionClass === RuntimeException::class && str_contains((string) $errRec->stackTrace, 'run-tests.php'), 'Exception Tracking captures class and stack trace');

// 6. Search & Filter
$txSearch = $manager->search(['category' => AuditCategory::TRANSACTION_HISTORY, 'tag' => 'fpx']);
assertTrue($txSearch['total'] === 1 && $txSearch['data'][0]['transaction_ref'] === 'TRX-888', 'Search & Filter matches category and tag');

$userSearch = $manager->search(['user' => 'Tester', 'module' => 'Security']);
assertTrue($userSearch['total'] === 1, 'Search & Filter matches user and module');

// 7. Export (CSV & JSON)
$exporter = new AuditExporter();
$all = $manager->search([], 50, 0)['data'];
$csv = $exporter->toCsv($all);
$json = $exporter->toJson($all);
assertTrue(str_contains($csv, 'TRX-888') && str_contains($csv, 'Audit UUID'), 'AuditExporter generates CSV with headers and rows');
$decodedJson = json_decode($json, true);
assertTrue(is_array($decodedJson) && $decodedJson['total_records'] === 4, 'AuditExporter generates valid JSON with exact record count');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
