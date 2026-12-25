<?php

namespace Database\Factories;

use App\Enums\SyncConflictStatus;
use App\Models\SyncConflict;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SyncConflict>
 */
class SyncConflictFactory extends Factory
{
    protected $model = SyncConflict::class;

    public function definition(): array
    {
        return [
            'entity' => 'mother',
            'record_uuid' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'fields' => ['phone'],
            'client_values' => ['phone' => '0912000001'],
            'server_values' => ['phone' => '0912000002'],
            'status' => SyncConflictStatus::Open,
        ];
    }
}
