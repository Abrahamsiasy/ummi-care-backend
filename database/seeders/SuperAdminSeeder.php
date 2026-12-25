<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SEED_ADMIN_EMAIL');
        $password = env('SEED_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            return;
        }

        if (strlen((string) $password) < 12) {
            throw new RuntimeException('SEED_ADMIN_PASSWORD must be at least 12 characters.');
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Super Admin', 'password' => $password],
        );

        $user->assignRole(RoleName::SuperAdmin->value);
    }
}
