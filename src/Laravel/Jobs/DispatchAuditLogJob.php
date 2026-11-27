<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Jobs;

use AuditTrail\Core\AuditRecord;
use AuditTrail\Core\Transport\HttpApiTransport;
use AuditTrail\Core\Transport\HybridTransport;
use AuditTrail\Core\Transport\PdoCentralizedTransport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchAuditLogJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $recordPayload
     */
    public function __construct(public readonly array $recordPayload)
    {
    }

    public function handle(PdoCentralizedTransport $dbTransport): void
    {
        $record = AuditRecord::fromArray($this->recordPayload)->withTransportMode('queue');
        $apiEndpoint = (string) config('audit-trail.api.endpoint', '');

        if ($apiEndpoint !== '') {
            $api = new HttpApiTransport(
                endpoint: $apiEndpoint,
                apiKey: (string) config('audit-trail.api.api_key', ''),
                timeoutSeconds: (int) config('audit-trail.api.timeout', 5),
            );
            $hybrid = new HybridTransport($api, $dbTransport, HybridTransport::STRATEGY_API_WITH_DB_FALLBACK);
            $hybrid->send($record);
            return;
        }

        $dbTransport->send($record);
    }
}
