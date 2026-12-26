<?php

namespace Database\Factories;

use App\Models\WebsiteJob;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebsiteJob>
 */
class WebsiteJobFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('###'),
            'location' => 'South Sudan',
            'employment_type' => 'Full time',
            'description' => fake()->paragraphs(3, true),
            'seo_title' => null,
            'seo_description' => null,
            'is_published' => true,
            'published_at' => now()->subDay(),
            'closes_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
