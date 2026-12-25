<?php

namespace Database\Factories;

use App\Enums\AreaLevel;
use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    protected $model = Area::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'level' => AreaLevel::State,
            'name' => fake()->unique()->city(),
            'code' => strtoupper(fake()->unique()->bothify('ST###')),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function county(?Area $parent = null): static
    {
        return $this->state(fn () => [
            'parent_id' => $parent?->id ?? Area::factory(),
            'level' => AreaLevel::County,
        ]);
    }
}
