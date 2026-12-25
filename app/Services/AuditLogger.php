<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\AuditChannel;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function write(
        AuditAction $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?AuditChannel $channel = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $auditable ? $this->alias($auditable) : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255) ?: null,
            'channel' => $channel ?? $this->channel(),
            'created_at' => now(),
        ]);
    }

    public function alias(Model $model): string
    {
        return $model->getMorphClass();
    }

    private function channel(): AuditChannel
    {
        if (app()->runningInConsole()) {
            return AuditChannel::Cli;
        }

        if (Request::is('api/*')) {
            return AuditChannel::Api;
        }

        return AuditChannel::Web;
    }
}
