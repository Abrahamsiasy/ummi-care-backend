<?php

namespace Database\Factories;

use App\Models\WebsiteMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebsiteMember>
 */
class WebsiteMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => 'Midwife',
            'bio' => fake()->sentence(),
            'photo_path' => null,
            'sort_order' => 0,
            'is_published' => true,
        ];
    }
}
