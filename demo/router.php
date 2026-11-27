<?php

declare(strict_types=1);

use AuditTrail\Core\AuditExporter;
use AuditTrail\Core\AuditManager;
use AuditTrail\Core\DataMasker;
use AuditTrail\Core\RequestContext;
use AuditTrail\Core\Transport\PdoCentralizedTransport;
use AuditTrail\Core\UserContext;

require_once __DIR__ . '/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Serve static assets when requested directly
if ($uri !== '/' && !str_starts_with($uri, '/api/')) {
    $filePath = __DIR__ . $uri;
    if (is_file($filePath)) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'html' => 'text/html; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'svg' => 'image/svg+xml',
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        readfile($filePath);
        return;
    }
}

if ($uri === '/' || $uri === '/index.html') {
    header('Content-Type: text/html; charset=UTF-8');
    readfile(__DIR__ . '/index.html');
    return;
}

$services = createDemoServices();
/** @var AuditManager $manager */
$manager = $services['manager'];
/** @var PdoCentralizedTransport $transport */
$transport = $services['transport'];
/** @var DataMasker $masker */
$masker = $services['masker'];
/** @var AuditExporter $exporter */
$exporter = $services['exporter'];
/** @var PDO $pdo */
$pdo = $services['pdo'];

$jsonBody = static function (): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
};

$sendJson = static function (mixed $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
};

// GET /api/stats
if ($method === 'GET' && $uri === '/api/stats') {
    $sendJson($manager->stats());
    return;
}

// GET /api/logs
if ($method === 'GET' && $uri === '/api/logs') {
    $filters = [
        'system_code' => $_GET['system_code'] ?? '',
        'module' => $_GET['module'] ?? '',
        'category' => $_GET['category'] ?? '',
        'event' => $_GET['event'] ?? '',
        'user' => $_GET['user'] ?? '',
        'tag' => $_GET['tag'] ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to' => $_GET['date_to'] ?? '',
        'search' => $_GET['search'] ?? '',
    ];
    $limit = (int) ($_GET['limit'] ?? 50);
    $offset = (int) ($_GET['offset'] ?? 0);
    $sendJson($manager->search($filters, $limit, $offset));
    return;
}

// GET /api/logs/{id}
if ($method === 'GET' && preg_match('#^/api/logs/([^/]+)$#', $uri, $m)) {
    $record = $manager->find($m[1]);
    if ($record === null) {
        $sendJson(['error' => 'Not found'], 404);
        return;
    }
    $sendJson($record);
    return;
}

// GET /api/export
if ($method === 'GET' && $uri === '/api/export') {
    $filters = [
        'system_code' => $_GET['system_code'] ?? '',
        'module' => $_GET['module'] ?? '',
        'category' => $_GET['category'] ?? '',
        'event' => $_GET['event'] ?? '',
        'user' => $_GET['user'] ?? '',
        'tag' => $_GET['tag'] ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to' => $_GET['date_to'] ?? '',
        'search' => $_GET['search'] ?? '',
    ];
    $format = strtolower((string) ($_GET['format'] ?? 'csv'));
    $result = $manager->search($filters, 500, 0);

    if ($format === 'json') {
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="audit-trail-export.json"');
        echo $exporter->toJson($result['data'], array_filter($filters));
        return;
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="audit-trail-export.csv"');
    echo $exporter->toCsv($result['data']);
    return;
}

// POST /api/simulate/auto-audit
if ($method === 'POST' && $uri === '/api/simulate/auto-audit') {
    $body = $jsonBody();
    $user = new UserContext(
        (string) ($body['user_id'] ?? 'USR-101'),
        (string) ($body['user_name'] ?? 'Zahrah Amin'),
        (string) ($body['user_role'] ?? 'System Admin')
    );
    $record = $manager->recordAutoAudit(
        module: (string) ($body['module'] ?? 'EmployeeProfile'),
        event: (string) ($body['event'] ?? 'updated'),
        auditableType: (string) ($body['auditable_type'] ?? 'App\\Models\\Employee'),
        auditableId: (string) ($body['auditable_id'] ?? 'EMP-' . random_int(1000, 9999)),
        oldAttributes: is_array($body['old_values'] ?? null) ? $body['old_values'] : null,
        newAttributes: is_array($body['new_values'] ?? null) ? $body['new_values'] : null,
        tags: is_array($body['tags'] ?? null) ? $body['tags'] : ['auto-audit', 'eloquent'],
        user: $user,
        request: RequestContext::fromGlobals(),
        systemCode: (string) ($body['system_code'] ?? 'HRMS'),
    );
    $sendJson(['status' => 'recorded', 'record' => $record->toArray()], 201);
    return;
}

// POST /api/simulate/manual-audit
if ($method === 'POST' && $uri === '/api/simulate/manual-audit') {
    $body = $jsonBody();
    $user = new UserContext(
        (string) ($body['user_id'] ?? 'USR-205'),
        (string) ($body['user_name'] ?? 'Siti Nurhaliza'),
        (string) ($body['user_role'] ?? 'Compliance Auditor')
    );
    $record = $manager->logActivity(
        module: (string) ($body['module'] ?? 'AccessControl'),
        event: (string) ($body['event'] ?? 'manual_verification'),
        details: is_array($body['details'] ?? null) ? $body['details'] : ['note' => 'Manual audit check triggered via service'],
        tags: is_array($body['tags'] ?? null) ? $body['tags'] : ['manual-audit', 'service'],
        user: $user,
        request: RequestContext::fromGlobals(),
        systemCode: (string) ($body['system_code'] ?? 'CORE_APP'),
    );
    $sendJson(['status' => 'recorded', 'record' => $record->toArray()], 201);
    return;
}

// POST /api/simulate/transaction
if ($method === 'POST' && $uri === '/api/simulate/transaction') {
    $body = $jsonBody();
    $user = new UserContext(
        (string) ($body['user_id'] ?? 'USR-312'),
        (string) ($body['user_name'] ?? 'Faizal Azman'),
        (string) ($body['user_role'] ?? 'Finance Approver')
    );
    $record = $manager->logTransaction(
        module: (string) ($body['module'] ?? 'PaymentGateway'),
        transactionRef: (string) ($body['transaction_ref'] ?? 'TRX-' . random_int(10000, 99999)),
        previousStatus: (string) ($body['previous_status'] ?? 'PENDING'),
        newStatus: (string) ($body['new_status'] ?? 'APPROVED'),
        payload: is_array($body['payload'] ?? null) ? $body['payload'] : [],
        tags: is_array($body['tags'] ?? null) ? $body['tags'] : ['transaction', 'status-transition'],
        user: $user,
        request: RequestContext::fromGlobals(),
        systemCode: (string) ($body['system_code'] ?? 'BILLING_PORTAL'),
    );
    $sendJson(['status' => 'recorded', 'record' => $record->toArray()], 201);
    return;
}

// POST /api/simulate/exception
if ($method === 'POST' && $uri === '/api/simulate/exception') {
    $body = $jsonBody();
    $user = new UserContext(
        (string) ($body['user_id'] ?? 'USR-502'),
        (string) ($body['user_name'] ?? 'Hafizuddin Ali'),
        (string) ($body['user_role'] ?? 'Procurement Officer')
    );
    $type = (string) ($body['exception_type'] ?? 'RuntimeException');
    $msg = (string) ($body['message'] ?? 'Simulated gateway timeout exception while syncing tender data.');

    try {
        match ($type) {
            'InvalidArgumentException' => throw new InvalidArgumentException($msg),
            'LogicException' => throw new LogicException($msg),
            default => throw new RuntimeException($msg),
        };
    } catch (Throwable $e) {
        $record = $manager->logException(
            module: (string) ($body['module'] ?? 'TenderSubmission'),
            exception: $e,
            tags: ['error', 'exception', strtolower($type)],
            user: $user,
            request: RequestContext::fromGlobals(),
            systemCode: (string) ($body['system_code'] ?? 'E_PROCUREMENT'),
        );
        $sendJson(['status' => 'recorded', 'record' => $record->toArray()], 201);
    }
    return;
}

// POST /api/mask-preview
if ($method === 'POST' && $uri === '/api/mask-preview') {
    $body = $jsonBody();
    $masked = $masker->maskPayload($body);
    $sendJson([
        'raw' => $body,
        'masked' => $masked,
    ]);
    return;
}

// POST /api/ingest (Multi-system Hybrid HTTP API endpoint)
if ($method === 'POST' && $uri === '/api/ingest') {
    $body = $jsonBody();
    if (!isset($body['transport_mode'])) {
        $body['transport_mode'] = 'api';
    }
    $record = $manager->ingest($body);
    $sendJson(['status' => 'ingested', 'record' => $record->toArray()], 201);
    return;
}

// POST /api/reset
if ($method === 'POST' && $uri === '/api/reset') {
    resetDemoDatabase($pdo, $transport, $masker);
    $sendJson(['status' => 'reset']);
    return;
}

$sendJson(['error' => 'Endpoint not found'], 404);
