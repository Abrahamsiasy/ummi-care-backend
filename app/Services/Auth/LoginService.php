<?php

namespace App\Services\Auth;

use App\Enums\AuditAction;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class LoginService
{
    public function __construct(private AuditLogger $audit) {}

    public function attempt(string $login, string $password, bool $remember = false): bool
    {
        $user = $this->findUser($login);
        $key = $this->throttleKey($login);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            if ($user && $user->status !== UserStatus::Inactive) {
                $user->update(['status' => UserStatus::Locked]);
            }

            return false;
        }

        if ($user) {
            $this->unlockIfExpired($user);
        }

        if (! $user || ! Hash::check($password, $user->password) || ! $user->isActive()) {
            RateLimiter::hit($key, 15 * 60);
            $this->audit->write(AuditAction::LoginFailed, $user);

            if (RateLimiter::tooManyAttempts($key, 5) && $user && $user->status !== UserStatus::Inactive) {
                $user->update(['status' => UserStatus::Locked]);
                Cache::put($this->lockKey($user), true, 15 * 60);
            }

            return false;
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        request()->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        $this->audit->write(AuditAction::Login, $user);

        return true;
    }

    public function logout(): void
    {
        $user = Auth::user();
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        if ($user) {
            $this->audit->write(AuditAction::Logout, $user);
        }
    }

    public function findUser(string $login): ?User
    {
        $login = trim($login);
        $phone = Phone::normalise($login);

        return User::query()
            ->where(function ($query) use ($login, $phone): void {
                $query->where('email', $login);
                if ($phone) {
                    $query->orWhere('phone', $phone);
                }
            })
            ->first();
    }

    private function unlockIfExpired(User $user): void
    {
        if ($user->status === UserStatus::Locked && ! Cache::has($this->lockKey($user))) {
            $user->update(['status' => UserStatus::Active]);
            $user->refresh();
        }
    }

    private function throttleKey(string $login): string
    {
        return 'login:'.strtolower($login).'|'.request()->ip();
    }

    private function lockKey(User $user): string
    {
        return 'login-lock:'.$user->id;
    }
}
