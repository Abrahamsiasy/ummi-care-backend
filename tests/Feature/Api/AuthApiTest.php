<?php

namespace Tests\Feature\Api;

use App\Enums\RoleName;
use App\Models\Device;
use App\Models\User;
use App\Services\Api\DeviceService;
use Illuminate\Support\Str;

class AuthApiTest extends ApiTestCase
{
    public function test_midwife_logs_in_with_phone_and_gets_token_role_permissions_and_assignments(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->makeStaff(RoleName::Midwife, ['phone' => '+211912111001'], $clinic);

        $login = $this->loginStaff($midwife, ['login' => '0912111001']);
        $login['response']->assertOk()
            ->assertJsonPath('data.role', 'midwife')
            ->assertJsonPath('data.must_change_password', false)
            ->assertJsonStructure(['data' => ['token', 'user', 'role', 'permissions', 'clinic_assignments', 'assigned_mothers_count']]);

        $this->assertNotEmpty($login['response']->json('data.permissions'));
        $this->assertNotEmpty($login['response']->json('data.clinic_assignments'));
        $this->assertDatabaseHas('devices', ['uuid' => $login['device_uuid'], 'user_id' => $midwife->id]);
    }

    public function test_admin_is_refused_on_the_app(): void
    {
        $admin = $this->admin();
        $login = $this->loginStaff($admin);
        $login['response']->assertForbidden();
    }

    public function test_revoking_a_device_makes_the_next_call_return_device_revoked(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->midwifeAt($clinic);
        $login = $this->loginStaff($midwife);
        $login['response']->assertOk();

        $device = $this->deviceFor($midwife, $login['device_uuid']);
        app(DeviceService::class)->revoke($device);

        $this->withHeaders($this->apiHeaders('1.0.0', $login['token']))
            ->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'device_revoked');
    }

    public function test_old_app_version_gets_426(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->midwifeAt($clinic);

        $this->withHeaders($this->apiHeaders('0.9.0'))
            ->postJson('/api/v1/auth/login', [
                'login' => $midwife->email,
                'password' => 'password',
                'device_uuid' => (string) Str::uuid(),
                'device_name' => 'Old phone',
                'platform' => 'android',
                'app_version' => '0.9.0',
            ])
            ->assertStatus(426);
    }

    public function test_staff_can_read_me_and_change_password(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->midwifeAt($clinic);
        $token = $this->actingAsStaff($midwife);

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'midwife');

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/me/password', [
                'current_password' => 'password',
                'password' => 'new-password-10',
                'password_confirmation' => 'new-password-10',
            ])
            ->assertOk();

        $this->withHeaders($this->apiHeaders('1.0.0', $token))
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_each_app_role_can_log_in_and_partner_cannot(): void
    {
        $clinic = $this->clinic();
        foreach ([RoleName::Midwife, RoleName::Supervisor, RoleName::DataClerk] as $role) {
            $user = $this->makeStaff($role, [], $clinic);
            $this->loginStaff($user)['response']->assertOk();
        }

        $partner = User::factory()->role(RoleName::PartnerViewer)->create();
        $this->loginStaff($partner)['response']->assertForbidden();
        $this->assertTrue(Device::query()->count() >= 3);
    }
}
