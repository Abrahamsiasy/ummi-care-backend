<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    protected $model = ContactMessage::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'organisation' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'message' => fake()->paragraph(),
            'ip_address' => fake()->ipv4(),
        ];
    }
}
