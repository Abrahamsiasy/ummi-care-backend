<?php

namespace App\Services\Api;

use App\Enums\AuditAction;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Auth\LoginService;
use App\Services\Settings;
use App\Services\StaffService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class ApiAuthService
{
    public function __construct(
        private LoginService $login,
        private DeviceService $devices,
        private StaffService $staff,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function login(array $data): array
    {
        $user = $this->login->findUser($data['login']);
        $key = 'api-login:'.strtolower($data['login']).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            if ($user && $user->status !== UserStatus::Inactive) {
                $user->update(['status' => UserStatus::Locked]);
            }
            throw new DomainException(__('api.too_many_attempts'), 429);
        }

        if ($user) {
            $this->unlockIfExpired($user);
        }

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isActive()) {
            RateLimiter::hit($key, 15 * 60);
            $this->audit->write(AuditAction::LoginFailed, $user);
            if (RateLimiter::tooManyAttempts($key, 5) && $user && $user->status !== UserStatus::Inactive) {
                $user->update(['status' => UserStatus::Locked]);
                Cache::put('login-lock:'.$user->id, true, 15 * 60);
            }
            throw new DomainException(__('api.invalid_credentials'), 401);
        }

        if (! $this->canUseApp($user)) {
            throw new DomainException(__('api.app_role_refused'), 403);
        }

        RateLimiter::clear($key);
        $device = $this->devices->register($user, $data);
        if ($device->isRevoked()) {
            throw new DomainException(__('api.device_revoked'), 401);
        }

        $days = (int) Settings::get('api.token_days', 30);
        $token = $user->createToken($device->uuid, ['staff'], now()->addDays($days));
        $user->update(['last_login_at' => now()]);
        $this->audit->write(AuditAction::Login, $user);

        return $this->sessionPayload($user, $token->plainTextToken);
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
        $this->audit->write(AuditAction::Logout, $user);
    }

    /**
     * @return array<string, mixed>
     */
    public function me(User $user): array
    {
        return $this->sessionPayload($user);
    }

    public function changePassword(User $user, string $current, string $password): void
    {
        if (! Hash::check($current, $user->password)) {
            throw new DomainException(__('api.current_password_wrong'), 422);
        }

        $this->staff->changePassword($user, $password);
    }

    public function canUseApp(User $user): bool
    {
        return $user->hasRoleName(RoleName::Midwife)
            || $user->hasRoleName(RoleName::Supervisor)
            || $user->hasRoleName(RoleName::DataClerk);
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(User $user, ?string $token = null): array
    {
        $user->load(['roles', 'activeAssignments.facility', 'activeAssignments.area']);

        $payload = [
            'user' => [
                'id' => $user->id,
                'name' => $user->displayName(),
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'role' => $user->roleName(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'clinic_assignments' => $user->activeAssignments->map(fn ($row) => [
                'facility_id' => $row->facility_id,
                'facility_name' => $row->facility?->name,
                'area_id' => $row->area_id,
                'area_name' => $row->area?->name,
                'is_primary' => (bool) $row->is_primary,
            ])->values()->all(),
            'assigned_mothers_count' => $user->hasRoleName(RoleName::Midwife)
                ? Mother::query()->visibleTo($user)->count()
                : Mother::query()->visibleTo($user)->count(),
            'must_change_password' => (bool) $user->must_change_password,
        ];

        if ($token) {
            $payload['token'] = $token;
        }

        return $payload;
    }

    private function unlockIfExpired(User $user): void
    {
        if ($user->status === UserStatus::Locked && ! Cache::has('login-lock:'.$user->id)) {
            $user->update(['status' => UserStatus::Active]);
            $user->refresh();
        }
    }
}
