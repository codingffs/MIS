<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            self::recordAudit($model, 'created', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            if (empty($dirty)) {
                return;
            }
            $old = [];
            foreach (array_keys($dirty) as $key) {
                $old[$key] = $model->getOriginal($key);
            }
            self::recordAudit($model, 'updated', $old, $dirty);
        });

        static::deleted(function ($model) {
            self::recordAudit($model, 'deleted', $model->getAttributes(), null);
        });
    }

    protected static function recordAudit($model, string $event, ?array $old, ?array $new): void
    {
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'event' => $event,
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent() ? substr(request()->userAgent(), 0, 250) : null,
            ]);
        } catch (\Throwable $e) {
            // Do not break primary operations if audit logging fails (e.g. during early migrations)
        }
    }
}
