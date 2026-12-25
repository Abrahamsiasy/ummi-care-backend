<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Access\ScopeResolver;
use App\Services\Mothers\MotherAssignmentService;
use App\Support\Phone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StaffService
{
    public function __construct(
        private StaffAssignmentService $assignments,
        private ScopeResolver $scope,
        private MotherAssignmentService $motherAssignments,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, temporary_password: ?string}
     */
    public function create(array $data, User $actor, ?UploadedFile $photo = null): array
    {
        $role = RoleName::from($data['role']);
        $this->assertCanAssignRole($actor, $role, null);
        $this->assignments->assertCreateRules(
            $role,
            isset($data['facility_id']) ? (int) $data['facility_id'] : null,
            isset($data['area_id']) ? (int) $data['area_id'] : null,
        );

        $email = $this->blankToNull($data['email'] ?? null);
        $phone = Phone::normalise($data['phone'] ?? null);
        $this->assertContact($email, $phone, null);

        $temporary = null;
        $invite = (bool) ($data['invite'] ?? false);

        if ($invite && $email) {
            $password = Str::password(16);
        } else {
            $temporary = $data['temporary_password'] ?? Str::password(12);
            $password = $temporary;
        }

        $user = DB::transaction(function () use ($data, $role, $email, $phone, $password, $invite, $photo) {
            $user = User::query()->create([
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'status' => UserStatus::Active,
                'must_change_password' => ! $invite,
                'password_changed_at' => $invite ? now() : null,
            ]);
            $user->syncRoles([$role->value]);

            if ($role !== RoleName::SuperAdmin) {
                $profile = $this->makeProfile($user, $data, $photo);
                $user->setRelation('staffProfile', $profile);
            }

            if (! empty($data['facility_id']) || ! empty($data['area_id'])) {
                $this->assignments->assign($user, [
                    'facility_id' => $data['facility_id'] ?? null,
                    'area_id' => $data['area_id'] ?? null,
                    'is_primary' => true,
                ]);
            }

            return $user->fresh(['staffProfile', 'roles']);
        });

        if ($invite && $email) {
            Password::sendResetLink(['email' => $email]);
        }

        return ['user' => $user, 'temporary_password' => $temporary];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data, ?UploadedFile $photo = null): StaffProfile
    {
        $profile = $user->staffProfile ?? throw new DomainException(__('staff.profile_missing'));
        $payload = $this->profilePayload($data);

        if ($photo) {
            $this->assertPhoto($photo);
            $payload['photo_path'] = $photo->store('staff-photos', 'private');
        }

        if (array_key_exists('emergency_contact_phone', $payload) && $payload['emergency_contact_phone']) {
            $payload['emergency_contact_phone'] = Phone::normalise($payload['emergency_contact_phone']);
        }

        $profile->update($payload);

        return $profile->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAccount(User $user, array $data, User $actor): User
    {
        if (isset($data['role'])) {
            $this->changeRole($user, RoleName::from($data['role']), $actor);
        }

        $email = array_key_exists('email', $data) ? $this->blankToNull($data['email']) : $user->email;
        $phone = array_key_exists('phone', $data) ? Phone::normalise($data['phone']) : $user->phone;
        $this->assertContact($email, $phone, $user->id);

        $user->update([
            'email' => $email,
            'phone' => $phone,
        ]);

        return $user->refresh();
    }

    public function changeRole(User $user, RoleName $role, User $actor): void
    {
        if ($user->id === $actor->id) {
            throw new DomainException(__('staff.cannot_change_own_role'));
        }

        $this->assertCanAssignRole($actor, $role, $user);
        $user->syncRoles([$role->value]);
        $this->scope->forget($user);
    }

    public function deactivate(User $user, User $actor, string $reason, ?User $replacement = null): void
    {
        if ($user->id === $actor->id) {
            throw new DomainException(__('staff.cannot_deactivate_self'));
        }

        if ($replacement) {
            $this->motherAssignments->reassignPrimaryMothers($user, $replacement, $actor);
        }

        $this->motherAssignments->assertCanDeactivate($user);

        $user->update([
            'status' => UserStatus::Inactive,
            'deactivated_at' => now(),
            'deactivated_reason' => $reason,
        ]);

        $this->assignments->endOpenAssignments($user);
        $this->logoutEverywhere($user);
    }

    public function reactivate(User $user): void
    {
        $user->update([
            'status' => UserStatus::Active,
            'deactivated_at' => null,
            'deactivated_reason' => null,
        ]);
    }

    public function unlock(User $user): void
    {
        $user->update(['status' => UserStatus::Active]);
        Cache::forget('login-lock:'.$user->id);

        if ($user->email) {
            RateLimiter::clear('login:'.strtolower($user->email).'|'.request()->ip());
        }
        if ($user->phone) {
            RateLimiter::clear('login:'.strtolower($user->phone).'|'.request()->ip());
        }
    }

    /**
     * @return array{user: User, temporary_password: string}
     */
    public function setTemporaryPassword(User $user, User $actor): array
    {
        if (! $actor->can('users.manage') && ! ($actor->hasRoleName(RoleName::Supervisor) && $this->scope->canSeeStaff($actor, $user))) {
            throw new DomainException(__('staff.cannot_reset_password'), 403);
        }

        $plain = Str::password(12);
        $user->update([
            'password' => $plain,
            'must_change_password' => true,
        ]);

        return ['user' => $user, 'temporary_password' => $plain];
    }

    public function changePassword(User $user, string $password): void
    {
        $user->update([
            'password' => $password,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
    }

    public function nextStaffNumber(): string
    {
        $last = StaffProfile::query()->withTrashed()->orderByDesc('id')->value('staff_number');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1;

        return 'STF-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeProfile(User $user, array $data, ?UploadedFile $photo): StaffProfile
    {
        $payload = $this->profilePayload($data);
        $payload['user_id'] = $user->id;
        $payload['staff_number'] = $this->nextStaffNumber();

        if ($photo) {
            $this->assertPhoto($photo);
            $payload['photo_path'] = $photo->store('staff-photos', 'private');
        }

        return StaffProfile::query()->create($payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function profilePayload(array $data): array
    {
        return [
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'sex' => $data['sex'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'cadre_id' => $data['cadre_id'] ?? null,
            'qualification' => $data['qualification'] ?? null,
            'years_of_experience' => $data['years_of_experience'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'partner_organization_id' => $data['partner_organization_id'] ?? null,
            'date_joined' => $data['date_joined'] ?? null,
            'date_left' => $data['date_left'] ?? null,
            'languages_spoken' => $data['languages_spoken'] ?? null,
            'address' => $data['address'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => isset($data['emergency_contact_phone']) ? Phone::normalise($data['emergency_contact_phone']) : null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function assertCanAssignRole(User $actor, RoleName $role, ?User $target): void
    {
        if ($role === RoleName::Mother) {
            throw new DomainException(__('staff.role_not_allowed'));
        }

        if ($role === RoleName::SuperAdmin && ! $actor->hasRoleName(RoleName::SuperAdmin)) {
            throw new DomainException(__('staff.only_super_admin_can_grant'));
        }
    }

    private function assertContact(?string $email, ?string $phone, ?int $ignoreId): void
    {
        if (! $email && ! $phone) {
            throw new DomainException(__('staff.email_or_phone_required'));
        }

        if ($email && User::query()->where('email', $email)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            throw new DomainException(__('staff.duplicate_email'));
        }

        if ($phone && User::query()->where('phone', $phone)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            throw new DomainException(__('staff.duplicate_phone'));
        }
    }

    private function assertPhoto(UploadedFile $photo): void
    {
        $mime = $photo->getMimeType() ?: $photo->getClientMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png'], true) || $photo->getSize() > 2 * 1024 * 1024) {
            throw new DomainException(__('staff.photo_invalid'));
        }
    }

    private function logoutEverywhere(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();

        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', $user->getMorphClass())
                ->where('tokenable_id', $user->id)
                ->delete();
        }
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === '' || $value === null ? null : (string) $value;
    }
}
