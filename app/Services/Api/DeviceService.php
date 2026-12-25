<?php

namespace App\Services\Api;

use App\Models\Device;
use App\Models\User;

class DeviceService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function register(User $user, array $data): Device
    {
        $device = Device::query()->firstOrNew(['uuid' => $data['device_uuid']]);
        $device->fill([
            'user_id' => $user->id,
            'name' => $data['device_name'],
            'platform' => $data['platform'],
            'app_version' => $data['app_version'],
            'last_seen_at' => now(),
            'revoked_at' => $device->exists && (int) $device->user_id === (int) $user->id ? $device->revoked_at : null,
        ]);
        $device->save();

        return $device->fresh();
    }

    public function touch(Device $device, ?string $appVersion = null): void
    {
        $device->update([
            'last_seen_at' => now(),
            'app_version' => $appVersion ?: $device->app_version,
        ]);
    }

    public function revoke(Device $device): void
    {
        $device->update(['revoked_at' => now()]);
    }

    public function revokeTokens(Device $device): void
    {
        $user = $device->user;
        if (! $user) {
            return;
        }

        $user->tokens()->where('name', $device->uuid)->delete();
    }

    public function findForUser(User $user, string $uuid): ?Device
    {
        return Device::query()->where('uuid', $uuid)->where('user_id', $user->id)->first();
    }

    public function currentFromToken(User $user): ?Device
    {
        $name = $user->currentAccessToken()?->name;
        if (! $name) {
            return null;
        }

        return Device::query()->where('uuid', $name)->where('user_id', $user->id)->first();
    }
}
