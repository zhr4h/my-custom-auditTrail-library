<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Http\Controllers;

use AuditTrail\Core\AuditExporter;
use AuditTrail\Core\AuditManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class AuditApiController extends Controller
{
    public function __construct(
        private readonly AuditManager $manager,
        private readonly AuditExporter $exporter,
    ) {
    }

    public function ingest(Request $request): JsonResponse
    {
        $expectedKey = (string) config('audit-trail.api.api_key', '');
        if ($expectedKey !== '' && $request->header('X-Audit-Key') !== $expectedKey) {
            return response()->json(['message' => 'Unauthorized audit ingestion key.'], 401);
        }

        $record = $this->manager->ingest($request->all());

        return response()->json([
            'status' => 'recorded',
            'audit_uuid' => $record->auditUuid,
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'system_code', 'module', 'category', 'event', 'user', 'tag', 'date_from', 'date_to', 'search',
        ]);
        $limit = (int) $request->query('limit', 50);
        $offset = (int) $request->query('offset', 0);

        return response()->json($this->manager->search($filters, $limit, $offset));
    }

    public function show(string $id): JsonResponse
    {
        $record = $this->manager->find($id);
        if ($record === null) {
            return response()->json(['message' => 'Audit record not found.'], 404);
        }

        return response()->json($record);
    }

    public function stats(): JsonResponse
    {
        return response()->json($this->manager->stats());
    }

    public function export(Request $request): Response
    {
        $filters = $request->only([
            'system_code', 'module', 'category', 'event', 'user', 'tag', 'date_from', 'date_to', 'search',
        ]);
        $format = strtolower((string) $request->query('format', 'csv'));
        $result = $this->manager->search($filters, 500, 0);

        if ($format === 'json') {
            return response($this->exporter->toJson($result['data'], $filters), 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="audit-report.json"',
            ]);
        }

        return response($this->exporter->toCsv($result['data']), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="audit-report.csv"',
        ]);
    }
}
