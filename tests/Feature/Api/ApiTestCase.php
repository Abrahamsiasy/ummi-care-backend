<?php

namespace Tests\Feature\Api;

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Visits\VisitTestCase;

abstract class ApiTestCase extends VisitTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array{token: string, device_uuid: string, response: TestResponse}
     */
    protected function loginStaff(User $user, array $overrides = []): array
    {
        $deviceUuid = $overrides['device_uuid'] ?? (string) Str::uuid();
        unset($overrides['device_uuid']);

        $response = $this->withHeaders($this->apiHeaders($overrides['app_version'] ?? '1.0.0'))
            ->postJson('/api/v1/auth/login', array_merge([
                'login' => $user->email,
                'password' => 'password',
                'device_uuid' => $deviceUuid,
                'device_name' => 'Test phone',
                'platform' => 'android',
                'app_version' => '1.0.0',
            ], $overrides));

        return [
            'token' => (string) $response->json('data.token'),
            'device_uuid' => $deviceUuid,
            'response' => $response,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function apiHeaders(?string $version = '1.0.0', ?string $token = null): array
    {
        $headers = ['Accept' => 'application/json'];
        if ($version !== null) {
            $headers['X-App-Version'] = $version;
        }
        if ($token) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        return $headers;
    }

    protected function actingAsStaff(User $user, ?string $deviceUuid = null): string
    {
        $login = $this->loginStaff($user, $deviceUuid ? ['device_uuid' => $deviceUuid] : []);
        $login['response']->assertOk();

        return $login['token'];
    }

    protected function deviceFor(User $user, string $uuid): Device
    {
        return Device::query()->where('user_id', $user->id)->where('uuid', $uuid)->firstOrFail();
    }
}
