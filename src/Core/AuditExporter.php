<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Exports filtered audit trail records into CSV or JSON reports.
 */
final class AuditExporter
{
    /**
     * @param array<int, array<string, mixed>> $records
     */
    public function toCsv(array $records): string
    {
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }

        // UTF-8 BOM for clean Excel opening
        fwrite($fh, "\xEF\xBB\xBF");

        $headers = [
            'ID',
            'Audit UUID',
            'Timestamp (UTC)',
            'System Code',
            'Module',
            'Category',
            'Event',
            'Tags',
            'User ID',
            'User Name',
            'User Role',
            'Auditable Type',
            'Auditable ID',
            'Changed Fields',
            'Old Values',
            'New Values',
            'Transaction Ref',
            'Previous Status',
            'New Status',
            'Exception Class',
            'Exception Message',
            'IP Address',
            'URL',
            'HTTP Method',
            'Browser',
            'Request ID',
            'Transport Mode',
        ];
        fputcsv($fh, $headers, escape: '\\');

        foreach ($records as $row) {
            fputcsv($fh, [
                $row['id'] ?? '',
                $row['audit_uuid'] ?? '',
                $row['created_at'] ?? '',
                $row['system_code'] ?? '',
                $row['module'] ?? '',
                $row['category'] ?? '',
                $row['event'] ?? '',
                is_array($row['tags'] ?? null) ? implode(', ', $row['tags']) : '',
                $row['user_id'] ?? '',
                $row['user_name'] ?? '',
                $row['user_role'] ?? '',
                $row['auditable_type'] ?? '',
                $row['auditable_id'] ?? '',
                is_array($row['changed_fields'] ?? null) ? implode(', ', $row['changed_fields']) : '',
                is_array($row['old_values'] ?? null) ? json_encode($row['old_values'], JSON_UNESCAPED_UNICODE) : '',
                is_array($row['new_values'] ?? null) ? json_encode($row['new_values'], JSON_UNESCAPED_UNICODE) : '',
                $row['transaction_ref'] ?? '',
                $row['previous_status'] ?? '',
                $row['new_status'] ?? '',
                $row['exception_class'] ?? '',
                $row['exception_message'] ?? '',
                $row['ip_address'] ?? '',
                $row['url'] ?? '',
                $row['http_method'] ?? '',
                $row['browser'] ?? '',
                $row['request_id'] ?? '',
                $row['transport_mode'] ?? '',
            ], escape: '\\');
        }

        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv === false ? '' : $csv;
    }

    /**
     * @param array<int, array<string, mixed>> $records
     */
    public function toJson(array $records, array $filters = []): string
    {
        $payload = [
            'exported_at' => gmdate('c'),
            'total_records' => count($records),
            'filters' => $filters,
            'records' => $records,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json === false ? '{}' : $json;
    }
}
