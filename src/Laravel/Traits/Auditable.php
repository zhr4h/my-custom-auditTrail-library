<?php

declare(strict_types=1);

namespace AuditTrail\Laravel\Traits;

use AuditTrail\Core\AuditManager;
use Illuminate\Database\Eloquent\Model;

/**
 * Drop-in Eloquent trait for Auto Audit (Insert, Update, Delete, Restore)
 * with Change Tracking and Data Masking.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        $events = (array) config('audit-trail.tracking.auto_events', ['created', 'updated', 'deleted']);

        if (in_array('created', $events, true)) {
            static::created(static function (Model $model): void {
                $model->writeAutoAudit('created', null, $model->getAttributes());
            });
        }

        if (in_array('updated', $events, true)) {
            static::updated(static function (Model $model): void {
                $dirty = $model->getDirty();
                if ($dirty === [] && config('audit-trail.tracking.ignore_empty_updates', true)) {
                    return;
                }

                $old = [];
                foreach (array_keys($dirty) as $key) {
                    $old[$key] = $model->getOriginal($key);
                }

                $model->writeAutoAudit('updated', $old, $dirty);
            });
        }

        if (in_array('deleted', $events, true)) {
            static::deleted(static function (Model $model): void {
                $model->writeAutoAudit('deleted', $model->getOriginal(), null);
            });
        }

        if (in_array('restored', $events, true) && method_exists(static::class, 'restored')) {
            static::restored(static function (Model $model): void {
                $model->writeAutoAudit('restored', null, $model->getAttributes());
            });
        }
    }

    /**
     * @param array<string, mixed>|null $oldAttributes
     * @param array<string, mixed>|null $newAttributes
     */
    protected function writeAutoAudit(string $event, ?array $oldAttributes, ?array $newAttributes): void
    {
        /** @var AuditManager $manager */
        $manager = app(AuditManager::class);

        $module = property_exists($this, 'auditModule')
            ? (string) $this->auditModule
            : class_basename(static::class);

        $tags = property_exists($this, 'auditTags')
            ? (array) $this->auditTags
            : [strtolower(class_basename(static::class)), $event];

        $extraMasked = property_exists($this, 'auditMaskedFields')
            ? (array) $this->auditMaskedFields
            : [];

        $excluded = property_exists($this, 'auditExclude')
            ? (array) $this->auditExclude
            : ['updated_at', 'remember_token'];

        $manager->recordAutoAudit(
            module: $module,
            event: $event,
            auditableType: static::class,
            auditableId: (string) $this->getKey(),
            oldAttributes: $oldAttributes,
            newAttributes: $newAttributes,
            tags: $tags,
            extraMaskedKeys: $extraMasked,
            excludedKeys: $excluded,
        );
    }
}
