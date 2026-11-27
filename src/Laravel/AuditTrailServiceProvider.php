<?php

declare(strict_types=1);

namespace AuditTrail\Laravel;

use AuditTrail\Core\AuditExporter;
use AuditTrail\Core\AuditManager;
use AuditTrail\Core\DataMasker;
use AuditTrail\Core\RequestContext;
use AuditTrail\Core\Transport\HttpApiTransport;
use AuditTrail\Core\Transport\HybridTransport;
use AuditTrail\Core\Transport\PdoCentralizedTransport;
use AuditTrail\Core\Transport\TransportInterface;
use AuditTrail\Core\UserContext;
use AuditTrail\Laravel\Transport\LaravelQueueTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use PDO;

class AuditTrailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/audit-trail.php', 'audit-trail');

        $this->app->singleton(DataMasker::class, function ($app): DataMasker {
            return DataMasker::fromConfig((array) $app['config']->get('audit-trail.masking', []));
        });

        $this->app->singleton(AuditExporter::class, static fn (): AuditExporter => new AuditExporter());

        $this->app->singleton(PdoCentralizedTransport::class, function ($app): ?PdoCentralizedTransport {
            $dbConfig = (array) $app['config']->get('audit-trail.database', []);
            $table = (string) ($dbConfig['table'] ?? 'audit_logs');

            if (!empty($dbConfig['dsn'])) {
                $pdo = new PDO(
                    (string) $dbConfig['dsn'],
                    $dbConfig['username'] ?? null,
                    $dbConfig['password'] ?? null
                );
                return new PdoCentralizedTransport($pdo, $table);
            }

            $connection = $dbConfig['connection'] ?? null;
            $pdo = DB::connection($connection)->getPdo();
            return new PdoCentralizedTransport($pdo, $table);
        });

        $this->app->singleton(AuditManager::class, function ($app): AuditManager {
            $config = (array) $app['config']->get('audit-trail', []);
            $driver = (string) ($config['driver'] ?? 'hybrid');
            $tableStore = $app->make(PdoCentralizedTransport::class);
            $transport = $this->resolveTransport($driver, $config, $tableStore);

            return new AuditManager(
                systemCode: (string) ($config['system_code'] ?? 'CORE_APP'),
                transport: $transport,
                masker: $app->make(DataMasker::class),
                userResolver: static function () use ($app): UserContext {
                    $auth = $app->bound('auth') ? $app->make('auth') : null;
                    $user = $auth?->user();
                    if ($user === null) {
                        return UserContext::system();
                    }
                    return new UserContext(
                        userId: (string) ($user->getAuthIdentifier() ?? ''),
                        userName: (string) ($user->name ?? $user->email ?? 'User'),
                        userRole: (string) ($user->role ?? 'user'),
                    );
                },
                requestResolver: static function () use ($app, $config): RequestContext {
                    if ($app->runningInConsole() || !$app->bound('request')) {
                        return RequestContext::fromGlobals((string) ($config['tracking']['request_id_header'] ?? 'X-Request-ID'));
                    }
                    $request = $app->make('request');
                    $header = (string) ($config['tracking']['request_id_header'] ?? 'X-Request-ID');
                    $ua = (string) ($request->userAgent() ?? '');
                    return new RequestContext(
                        ipAddress: $request->ip(),
                        url: $request->fullUrl(),
                        httpMethod: $request->method(),
                        userAgent: $ua,
                        browser: RequestContext::parseBrowser($ua),
                        requestId: (string) ($request->header($header) ?: $request->attributes->get('audit_request_id') ?: 'req-' . substr(\AuditTrail\Core\AuditRecord::generateUuid(), 0, 12)),
                    );
                },
                queryStore: $tableStore,
            );
        });

        $this->app->alias(AuditManager::class, 'audit-trail');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/audit-trail.php' => config_path('audit-trail.php'),
            ], 'audit-trail-config');

            $this->publishes([
                __DIR__ . '/../../database/migrations' => database_path('migrations'),
            ], 'audit-trail-migrations');
        }

        if ($this->app['config']->get('audit-trail.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/audit-trail.php');
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    private function resolveTransport(string $driver, array $config, ?PdoCentralizedTransport $dbTransport): TransportInterface
    {
        $apiConfig = (array) ($config['api'] ?? []);
        $apiTransport = !empty($apiConfig['endpoint'])
            ? new HttpApiTransport(
                endpoint: (string) $apiConfig['endpoint'],
                apiKey: (string) ($apiConfig['api_key'] ?? ''),
                timeoutSeconds: (int) ($apiConfig['timeout'] ?? 5),
            )
            : null;

        return match ($driver) {
            'api' => $apiTransport ?? $dbTransport,
            'queue' => new LaravelQueueTransport(
                queueConnection: $config['queue']['connection'] ?? null,
                queueName: (string) ($config['queue']['queue_name'] ?? 'audit-logs'),
            ),
            'hybrid' => new HybridTransport(
                apiTransport: $apiTransport,
                databaseTransport: $dbTransport,
                strategy: (string) ($config['hybrid_strategy'] ?? HybridTransport::STRATEGY_API_WITH_DB_FALLBACK),
            ),
            default => $dbTransport,
        };
    }
}
