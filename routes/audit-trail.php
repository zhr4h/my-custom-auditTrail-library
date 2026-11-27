<?php

use AuditTrail\Laravel\Http\Controllers\AuditApiController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => config('audit-trail.routes.prefix', 'api/audit-trail'),
    'middleware' => config('audit-trail.routes.middleware', ['api']),
], static function (): void {
    Route::post('/ingest', [AuditApiController::class, 'ingest']);
    Route::get('/logs', [AuditApiController::class, 'index']);
    Route::get('/logs/{id}', [AuditApiController::class, 'show']);
    Route::get('/stats', [AuditApiController::class, 'stats']);
    Route::get('/export', [AuditApiController::class, 'export']);
});
