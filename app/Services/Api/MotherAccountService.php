<?php

namespace App\Services\Api;

use App\Enums\MotherAccountStatus;
use App\Exceptions\DomainException;
use App\Models\Mother;
use App\Models\MotherAccount;
use App\Models\User;
use App\Services\Settings;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Support\Facades\Hash;

class MotherAccountService
{
    public function setPin(Mother $mother, string $pin, User $by): MotherAccount
    {
        $this->assertPin($mother, $pin);

        $account = MotherAccount::query()->updateOrCreate(
            ['mother_id' => $mother->id],
            [
                'pin_hash' => Hash::make($pin),
                'status' => MotherAccountStatus::Active,
                'failed_attempts' => 0,
            ],
        );

        $account->tokens()->delete();

        return $account->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function login(array $data): array
    {
        if (! Settings::get('mother_app.enabled', false)) {
            throw new DomainException(__('api.mother_app_disabled'), 403);
        }

        if (Settings::get('mother_app.login_method', 'phone_pin') !== 'phone_pin') {
            throw new DomainException(__('api.mother_login_unavailable'), 403);
        }

        $phone = Phone::normalise($data['phone'] ?? null);
        $hash = BlindIndex::hash($phone);
        $mother = $hash ? Mother::query()->where('phone_hash', $hash)->first() : null;
        $account = $mother?->account;

        if (! $mother || ! $account) {
            throw new DomainException(__('api.invalid_credentials'), 401);
        }

        if ($account->status === MotherAccountStatus::Locked) {
            throw new DomainException(__('api.mother_locked'), 403);
        }

        if ($account->status === MotherAccountStatus::Disabled) {
            throw new DomainException(__('api.mother_disabled'), 403);
        }

        if (! Hash::check((string) $data['pin'], $account->pin_hash)) {
            $attempts = $account->failed_attempts + 1;
            $account->update([
                'failed_attempts' => $attempts,
                'status' => $attempts >= 5 ? MotherAccountStatus::Locked : $account->status,
            ]);
            throw new DomainException(__('api.invalid_credentials'), 401);
        }

        $days = (int) Settings::get('api.token_days', 30);
        $token = $account->createToken('mother-app', ['mother'], now()->addDays($days));
        $account->update([
            'failed_attempts' => 0,
            'last_login_at' => now(),
        ]);

        return [
            'token' => $token->plainTextToken,
            'mother_uuid' => $mother->uuid,
            'name' => $mother->displayName(),
        ];
    }

    public function assertPin(Mother $mother, string $pin): void
    {
        if (! preg_match('/^\d{6}$/', $pin)) {
            throw new DomainException(__('api.pin_format'));
        }

        if ($pin === '123456') {
            throw new DomainException(__('api.pin_too_simple'));
        }

        $dob = $mother->date_of_birth;
        if ($dob) {
            $candidates = [
                $dob->format('dmy'),
                $dob->format('dmY'),
                $dob->format('Ymd'),
                $dob->format('ymd'),
                $dob->format('mdY'),
            ];
            if (in_array($pin, $candidates, true) || str_contains($dob->format('Ymd'), $pin) || str_contains($dob->format('dmY'), $pin)) {
                throw new DomainException(__('api.pin_is_birth_date'));
            }
        }
    }
}
