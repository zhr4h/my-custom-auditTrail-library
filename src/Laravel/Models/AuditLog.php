<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'tags' => 'array',
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_fields' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function getConnectionName(): ?string
    {
        return config('audit-trail.database.connection') ?: parent::getConnectionName();
    }

    public function getTable(): string
    {
        return (string) config('audit-trail.database.table', 'audit_logs');
    }
}
