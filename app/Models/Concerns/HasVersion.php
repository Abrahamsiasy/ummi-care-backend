<?php

namespace App\Models\Concerns;

trait HasVersion
{
    public static function bootHasVersion(): void
    {
        static::creating(function ($model): void {
            if ($model->version === null) {
                $model->version = 1;
            }
        });

        static::updating(function ($model): void {
            $model->version = ((int) $model->getOriginal('version')) + 1;
        });
    }
}
