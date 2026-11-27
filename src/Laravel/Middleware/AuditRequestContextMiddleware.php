<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Middleware;

use AuditTrail\Core\AuditRecord;
use Closure;
use Illuminate\Http\Request;

/**
 * Attaches a consistent X-Request-ID correlation header for Request Tracking.
 */
class AuditRequestContextMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $header = (string) config('audit-trail.tracking.request_id_header', 'X-Request-ID');
        $requestId = (string) ($request->header($header) ?: 'req-' . substr(AuditRecord::generateUuid(), 0, 12));

        $request->attributes->set('audit_request_id', $requestId);

        $response = $next($request);
        if (method_exists($response, 'header')) {
            $response->header($header, $requestId);
        }

        return $response;
    }
}
