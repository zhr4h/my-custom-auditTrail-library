<?php

declare(strict_types=1);

namespace AuditTrail\Core;

/**
 * Captures HTTP request metadata (IP, URL, method, browser, request ID).
 */
final class RequestContext
{
    public function __construct(
        public readonly ?string $ipAddress = null,
        public readonly ?string $url = null,
        public readonly ?string $httpMethod = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $browser = null,
        public readonly ?string $requestId = null,
    ) {
    }

    public static function fromGlobals(string $requestIdHeader = 'X-Request-ID'): self
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $requestIdHeader));
        $requestId = $_SERVER[$serverKey] ?? ('req-' . substr(AuditRecord::generateUuid(), 0, 12));
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'PHP-CLI';

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $url = isset($_SERVER['REQUEST_URI']) ? "{$scheme}://{$host}{$uri}" : 'cli://artisan';

        return new self(
            ipAddress: $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            url: $url,
            httpMethod: $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            userAgent: $userAgent,
            browser: self::parseBrowser($userAgent),
            requestId: (string) $requestId,
        );
    }

    public static function parseBrowser(?string $userAgent): string
    {
        if ($userAgent === null || $userAgent === '') {
            return 'Unknown';
        }
        $ua = strtolower($userAgent);

        return match (true) {
            str_contains($ua, 'edg/') => 'Microsoft Edge',
            str_contains($ua, 'chrome/') => 'Google Chrome',
            str_contains($ua, 'firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'safari/') && !str_contains($ua, 'chrome/') => 'Apple Safari',
            str_contains($ua, 'postman') => 'Postman API Client',
            str_contains($ua, 'curl') => 'cURL / Service Client',
            str_contains($ua, 'php') => 'PHP CLI / Worker',
            default => 'Other Client',
        };
    }
}
