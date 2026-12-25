<?php

namespace Database\Factories;

use App\Enums\SyncMutationStatus;
use App\Models\SyncMutation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SyncMutation>
 */
class SyncMutationFactory extends Factory
{
    protected $model = SyncMutation::class;

    public function definition(): array
    {
        return [
            'mutation_uuid' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'entity' => 'mother',
            'op' => 'update',
            'record_uuid' => (string) Str::uuid(),
            'status' => SyncMutationStatus::Applied,
            'result' => ['status' => 'applied'],
            'received_at' => now(),
            'processed_at' => now(),
        ];
    }
}
