<?php

declare(strict_types=1);

namespace AuditTrail\Core\Transport;

use AuditTrail\Core\AuditRecord;
use PDO;

/**
 * Centralized PDO database transport supporting SQLite, MySQL, and PostgreSQL.
 */
final class PdoCentralizedTransport implements TransportInterface
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $table = 'audit_logs',
    ) {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function name(): string
    {
        return 'database';
    }

    /**
     * Ensures the centralized audit_logs table exists (useful for SQLite or standalone setup).
     */
    public function ensureSchema(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pk = $driver === 'sqlite'
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id {$pk},
            audit_uuid VARCHAR(36) NOT NULL UNIQUE,
            system_code VARCHAR(64) NOT NULL,
            module VARCHAR(100) NOT NULL,
            category VARCHAR(40) NOT NULL,
            event VARCHAR(64) NOT NULL,
            tags TEXT NULL,
            user_id VARCHAR(64) NULL,
            user_name VARCHAR(150) NULL,
            user_role VARCHAR(80) NULL,
            auditable_type VARCHAR(180) NULL,
            auditable_id VARCHAR(64) NULL,
            old_values TEXT NULL,
            new_values TEXT NULL,
            changed_fields TEXT NULL,
            transaction_ref VARCHAR(100) NULL,
            previous_status VARCHAR(60) NULL,
            new_status VARCHAR(60) NULL,
            exception_class VARCHAR(200) NULL,
            exception_message TEXT NULL,
            stack_trace TEXT NULL,
            ip_address VARCHAR(45) NULL,
            url TEXT NULL,
            http_method VARCHAR(12) NULL,
            user_agent TEXT NULL,
            browser VARCHAR(100) NULL,
            request_id VARCHAR(64) NULL,
            metadata TEXT NULL,
            transport_mode VARCHAR(32) NOT NULL DEFAULT 'database',
            created_at DATETIME NOT NULL
        )";

        $this->pdo->exec($sql);

        $indexes = [
            'idx_audit_system' => 'system_code',
            'idx_audit_module' => 'module',
            'idx_audit_category' => 'category',
            'idx_audit_user' => 'user_id',
            'idx_audit_created' => 'created_at',
        ];
        foreach ($indexes as $indexName => $column) {
            if ($driver === 'sqlite') {
                $this->pdo->exec("CREATE INDEX IF NOT EXISTS {$indexName} ON {$this->table} ({$column})");
            }
        }
    }

    public function send(AuditRecord $record): bool
    {
        $data = $record->toArray();
        $sql = "INSERT INTO {$this->table} (
            audit_uuid, system_code, module, category, event, tags,
            user_id, user_name, user_role,
            auditable_type, auditable_id, old_values, new_values, changed_fields,
            transaction_ref, previous_status, new_status,
            exception_class, exception_message, stack_trace,
            ip_address, url, http_method, user_agent, browser, request_id,
            metadata, transport_mode, created_at
        ) VALUES (
            :audit_uuid, :system_code, :module, :category, :event, :tags,
            :user_id, :user_name, :user_role,
            :auditable_type, :auditable_id, :old_values, :new_values, :changed_fields,
            :transaction_ref, :previous_status, :new_status,
            :exception_class, :exception_message, :stack_trace,
            :ip_address, :url, :http_method, :user_agent, :browser, :request_id,
            :metadata, :transport_mode, :created_at
        )";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':audit_uuid' => $data['audit_uuid'],
            ':system_code' => $data['system_code'],
            ':module' => $data['module'],
            ':category' => $data['category'],
            ':event' => $data['event'],
            ':tags' => $this->encodeJson($data['tags']),
            ':user_id' => $data['user_id'],
            ':user_name' => $data['user_name'],
            ':user_role' => $data['user_role'],
            ':auditable_type' => $data['auditable_type'],
            ':auditable_id' => $data['auditable_id'],
            ':old_values' => $this->encodeJson($data['old_values']),
            ':new_values' => $this->encodeJson($data['new_values']),
            ':changed_fields' => $this->encodeJson($data['changed_fields']),
            ':transaction_ref' => $data['transaction_ref'],
            ':previous_status' => $data['previous_status'],
            ':new_status' => $data['new_status'],
            ':exception_class' => $data['exception_class'],
            ':exception_message' => $data['exception_message'],
            ':stack_trace' => $data['stack_trace'],
            ':ip_address' => $data['ip_address'],
            ':url' => $data['url'],
            ':http_method' => $data['http_method'],
            ':user_agent' => $data['user_agent'],
            ':browser' => $data['browser'],
            ':request_id' => $data['request_id'],
            ':metadata' => $this->encodeJson($data['metadata']),
            ':transport_mode' => $data['transport_mode'],
            ':created_at' => $data['created_at'],
        ]);
    }

    /**
     * Search & Filter query against the centralized database.
     *
     * @param array<string, mixed> $filters
     * @return array{data: array<int, array<string, mixed>>, total: int}
     */
    public function query(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$this->table} {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT * FROM {$this->table} {$whereSql} ORDER BY created_at DESC, id DESC LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data' => array_map([$this, 'hydrateRow'], $rows),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int|string $idOrUuid): ?array
    {
        $column = is_numeric($idOrUuid) ? 'id' : 'audit_uuid';
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE {$column} = :val LIMIT 1");
        $stmt->execute([':val' => $idOrUuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateRow($row) : null;
    }

    /**
     * Returns summary statistics for the centralized Audit Dashboard.
     *
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        $total = (int) $this->pdo->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();

        $byCategory = $this->groupCounts('category');
        $bySystem = $this->groupCounts('system_code');
        $byTransport = $this->groupCounts('transport_mode');

        $modulesStmt = $this->pdo->query("SELECT DISTINCT module FROM {$this->table} ORDER BY module ASC");
        $modules = $modulesStmt->fetchAll(PDO::FETCH_COLUMN);

        $usersStmt = $this->pdo->query("SELECT DISTINCT user_name FROM {$this->table} WHERE user_name IS NOT NULL ORDER BY user_name ASC");
        $users = $usersStmt->fetchAll(PDO::FETCH_COLUMN);

        return [
            'total_logs' => $total,
            'by_category' => $byCategory,
            'by_system' => $bySystem,
            'by_transport' => $byTransport,
            'modules' => $modules,
            'users' => $users,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function groupCounts(string $column): array
    {
        $stmt = $this->pdo->query("SELECT {$column} AS k, COUNT(*) AS c FROM {$this->table} GROUP BY {$column} ORDER BY c DESC");
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(string) $row['k']] = (int) $row['c'];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildWhereClause(array $filters): array
    {
        $clauses = [];
        $params = [];

        $exactMap = [
            'system_code' => 'system_code',
            'module' => 'module',
            'category' => 'category',
            'event' => 'event',
            'user_id' => 'user_id',
            'transaction_ref' => 'transaction_ref',
        ];

        foreach ($exactMap as $filterKey => $col) {
            if (!empty($filters[$filterKey])) {
                $clauses[] = "{$col} = :{$filterKey}";
                $params[":{$filterKey}"] = (string) $filters[$filterKey];
            }
        }

        if (!empty($filters['user'])) {
            $clauses[] = '(user_name LIKE :user_q OR user_id LIKE :user_q)';
            $params[':user_q'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['tag'])) {
            $clauses[] = 'tags LIKE :tag_q';
            $params[':tag_q'] = '%"' . $filters['tag'] . '"%';
        }

        if (!empty($filters['date_from'])) {
            $clauses[] = 'created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $clauses[] = 'created_at <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['search'])) {
            $clauses[] = '(module LIKE :search OR event LIKE :search OR user_name LIKE :search OR auditable_type LIKE :search OR transaction_ref LIKE :search OR exception_message LIKE :search OR old_values LIKE :search OR new_values LIKE :search OR request_id LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $whereSql = $clauses ? ('WHERE ' . implode(' AND ', $clauses)) : '';
        return [$whereSql, $params];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateRow(array $row): array
    {
        foreach (['tags', 'old_values', 'new_values', 'changed_fields', 'metadata'] as $jsonCol) {
            if (isset($row[$jsonCol]) && is_string($row[$jsonCol]) && $row[$jsonCol] !== '') {
                $decoded = json_decode($row[$jsonCol], true);
                $row[$jsonCol] = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
            } else {
                $row[$jsonCol] = $jsonCol === 'tags' || $jsonCol === 'metadata' ? [] : null;
            }
        }
        $row['id'] = (int) $row['id'];
        return $row;
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
