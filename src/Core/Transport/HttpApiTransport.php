<?php

declare(strict_types=1);

namespace AuditTrail\Core\Transport;

use AuditTrail\Core\AuditRecord;

/**
 * Sends audit records over HTTP POST to a centralized Audit Ingestion API.
 */
final class HttpApiTransport implements TransportInterface
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $apiKey = '',
        private readonly int $timeoutSeconds = 5,
    ) {
    }

    public function name(): string
    {
        return 'api';
    }

    public function send(AuditRecord $record): bool
    {
        if ($this->endpoint === '') {
            return false;
        }

        $payload = json_encode($record->withTransportMode('api')->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            return false;
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($this->apiKey !== '') {
            $headers[] = 'X-Audit-Key: ' . $this->apiKey;
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($this->endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => $this->timeoutSeconds,
            ]);
            curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $status >= 200 && $status < 300;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $payload,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents($this->endpoint, false, $context);
        return $response !== false;
    }
}
