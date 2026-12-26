<?php

namespace App\Models\Concerns;

use App\Enums\AuditAction;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditLogger::class)->write(
                AuditAction::Created,
                $model,
                null,
                $model->auditableValues($model, $model->getAttributes()),
            );
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            unset($changes['updated_at'], $changes['updated_by']);

            if ($changes === []) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            app(AuditLogger::class)->write(
                AuditAction::Updated,
                $model,
                $model->auditableValues($model, $old),
                $model->auditableValues($model, $changes),
            );
        });

        static::deleted(function (Model $model): void {
            app(AuditLogger::class)->write(
                AuditAction::Deleted,
                $model,
                $model->auditableValues($model, $model->getAttributes()),
                null,
            );
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                app(AuditLogger::class)->write(AuditAction::Restored, $model);
            });
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function auditableValues(Model $model, array $values): array
    {
        $encrypted = method_exists($model, 'getCasts')
            ? array_keys(array_filter($model->getCasts(), fn ($cast) => $cast === 'encrypted' || str_starts_with((string) $cast, 'encrypted:')))
            : [];

        foreach ($encrypted as $field) {
            if (array_key_exists($field, $values)) {
                $values[$field] = '[encrypted]';
            }
        }

        unset($values['password'], $values['remember_token']);

        if ($model instanceof SystemSetting && $model->key === 'mail.password' && array_key_exists('value', $values)) {
            $values['value'] = '[encrypted]';
        }

        return $values;
    }
}
