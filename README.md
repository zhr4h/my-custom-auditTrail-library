# Audit Trail & Activity Logging Library (`audittrail/laravel-audit-trail`)

A centralized, multi-system **Audit Trail, Activity Logging, Transaction History, and Error Logging** library for Laravel applications, featuring **Hybrid Transport** (Centralized Database + REST API + Async Queue), **Data Masking**, **Change Diff Tracking**, **Search & Filter**, **CSV/JSON Export**, and a **Live Presentation & Demo UI**.

## 1. Architecture Overview

```
[Application / Laravel Modules (Multi-System)]
   ├── HRMS / e-Procurement / Billing Portal / Student Portal
   ▼
[Audit Trail Library]
   ├── Audit Trail (Auto Audit + Change Tracking) + Tagging
   ├── Activity Logging (Manual Audit) + Tagging
   ├── Transaction History (Status Transitions) + Tagging
   ├── Error Logging (Exception Tracking)
   └── Cross-Cutting: User Tracking • Request Tracking • Data Masking
   ▼
[Hybrid Transport Engine]
   ├── Direct Centralized Database (PDO / Eloquent connection)
   ├── HTTP REST API Ingestion (/api/audit-trail/ingest)
   └── Async Queue Worker (DispatchAuditLogJob)
   ▼
[Centralized Database (audit_logs)] ──► [Audit Dashboard / Reporting UI]
```

## 2. 11 Core Features Included

| # | Component | Function | Implementation |
|---|---|---|---|
| 1 | **Auto Audit** | Automatic Insert, Update, Delete, Restore logging | `AuditTrail\Laravel\Traits\Auditable` |
| 2 | **Manual Audit** | Explicit activity logging via service/facade | `AuditTrail::logActivity(...)` |
| 3 | **User Tracking** | Resolves User ID, Name, Role (or System) | `AuditTrail\Core\UserContext` |
| 4 | **Change Tracking** | Computes `old_values`, `new_values`, `changed_fields` | `AuditTrail\Core\ChangeTracker` |
| 5 | **Request Tracking** | Captures IP, URL, Method, Browser, `X-Request-ID` | `AuditRequestContextMiddleware` & `RequestContext` |
| 6 | **Transaction Tracking** | Logs status transitions & `transaction_ref` | `AuditTrail::logTransaction(...)` |
| 7 | **Exception Tracking** | Records Throwable class, message, stack trace | `AuditTrail::logException(...)` & `ExceptionAuditListener` |
| 8 | **Data Masking** | Masks passwords, tokens, IC/NRIC, cards, bank accounts | `AuditTrail\Core\DataMasker` |
| 9 | **Audit Viewer** | History & side-by-side Old/New diff viewer | `demo/` UI + `GET /api/audit-trail/logs` |
| 10 | **Search & Filter** | Filter by system, module, category, user, tag, date | `PdoCentralizedTransport::query(...)` |
| 11 | **Export** | Export filtered audit reports to CSV & JSON | `AuditTrail\Core\AuditExporter` |

## 3. Running the Interactive Presentation & Demo UI

This repository includes a live runnable dashboard backed by a real SQLite Centralized Database (`demo/storage/centralized_audit.sqlite`) using the actual PHP core classes:

```powershell
.\start-demo.ps1
```

Then open **http://127.0.0.1:8080** in your browser.

## 4. Installing into a Laravel Project

1. Add the package path or VCS repository to your Laravel app's `composer.json`:
   ```json
   "repositories": [
       { "type": "path", "url": "../AudittrailLibraries" }
   ],
   "require": {
       "audittrail/laravel-audit-trail": "*"
   }
   ```
2. Publish configuration and migration:
   ```bash
   php artisan vendor:publish --tag=audit-trail-config
   php artisan vendor:publish --tag=audit-trail-migrations
   php artisan migrate
   ```
3. Configure `.env` for single or multi-system hybrid mode:
   ```env
   AUDIT_SYSTEM_CODE=HRMS
   AUDIT_DRIVER=hybrid
   AUDIT_HYBRID_STRATEGY=api_with_db_fallback
   AUDIT_DB_CONNECTION=audit_central
   AUDIT_API_ENDPOINT=https://audit-central.internal/api/audit-trail/ingest
   AUDIT_API_KEY=your-shared-secret
   ```

## 5. Running Library Verification Tests

```powershell
php tests/run-tests.php
```
