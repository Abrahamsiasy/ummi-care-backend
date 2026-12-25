<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;

trait TracksAuthor
{
    public static function bootTracksAuthor(): void
    {
        static::creating(function ($model): void {
            if (Auth::id() === null) {
                return;
            }

            if ($model->created_by === null) {
                $model->created_by = Auth::id();
            }

            if ($model->updated_by === null) {
                $model->updated_by = Auth::id();
            }
        });

        static::updating(function ($model): void {
            if (Auth::id() !== null) {
                $model->updated_by = Auth::id();
            }
        });
    }
}
