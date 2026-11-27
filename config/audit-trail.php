<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Multi-System Identifier (Kod Sistem / Modul)
    |--------------------------------------------------------------------------
    | Identifies which application or Laravel module is sending the audit log
    | to the centralized database or audit API server.
    */
    'system_code' => env('AUDIT_SYSTEM_CODE', 'CORE_APP'),
    'system_name' => env('AUDIT_SYSTEM_NAME', 'Core Laravel Application'),

    /*
    |--------------------------------------------------------------------------
    | Hybrid Transport Mode
    |--------------------------------------------------------------------------
    | Supported: "database", "api", "hybrid", "queue"
    | - database : Writes directly to the centralized audit DB connection.
    | - api      : Sends JSON payload via HTTP POST to centralized Audit API.
    | - hybrid   : Sends via API first, automatically falls back to DB if unreachable
    |              (or dual-writes depending on 'hybrid_strategy').
    | - queue    : Dispatches DispatchAuditLogJob to Laravel Queue.
    */
    'driver' => env('AUDIT_DRIVER', 'hybrid'),
    'hybrid_strategy' => env('AUDIT_HYBRID_STRATEGY', 'api_with_db_fallback'),

    'database' => [
        'connection' => env('AUDIT_DB_CONNECTION', 'audit_central'),
        'table' => env('AUDIT_DB_TABLE', 'audit_logs'),
        'dsn' => env('AUDIT_DB_DSN', null), // Optional standalone PDO DSN
        'username' => env('AUDIT_DB_USERNAME', null),
        'password' => env('AUDIT_DB_PASSWORD', null),
    ],

    'api' => [
        'endpoint' => env('AUDIT_API_ENDPOINT', 'http://127.0.0.1:8080/api/ingest'),
        'api_key' => env('AUDIT_API_KEY', 'demo-central-audit-key'),
        'timeout' => (int) env('AUDIT_API_TIMEOUT', 5),
    ],

    'queue' => [
        'connection' => env('AUDIT_QUEUE_CONNECTION', 'default'),
        'queue_name' => env('AUDIT_QUEUE_NAME', 'audit-logs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto Audit & Tracking Options
    |--------------------------------------------------------------------------
    */
    'tracking' => [
        'auto_events' => ['created', 'updated', 'deleted', 'restored'],
        'capture_request' => true,
        'capture_user' => true,
        'request_id_header' => 'X-Request-ID',
        'ignore_empty_updates' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Masking (Perlindungan Maklumat Sensitif)
    |--------------------------------------------------------------------------
    */
    'masking' => [
        'enabled' => true,
        'mask_char' => '*',
        'keep_visible_end' => 4,
        'full_mask_keys' => [
            'password',
            'password_confirmation',
            'current_password',
            'secret',
            'api_key',
            'token',
            'access_token',
            'refresh_token',
            'pin',
            'cvv',
        ],
        'partial_mask_keys' => [
            'ic_number',
            'nric',
            'passport_no',
            'credit_card',
            'card_number',
            'bank_account',
            'phone',
            'mobile',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Centralized Ingestion API & Dashboard Routes
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'api/audit-trail',
        'middleware' => ['api'],
    ],
];
