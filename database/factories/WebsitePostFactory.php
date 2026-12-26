<?php

namespace Database\Factories;

use App\Models\WebsitePost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebsitePost>
 */
class WebsitePostFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'type' => 'news',
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('###'),
            'excerpt' => fake()->sentence(12),
            'body' => fake()->paragraphs(3, true),
            'cover_path' => null,
            'seo_title' => null,
            'seo_description' => null,
            'is_published' => true,
            'published_at' => now()->subDay(),
        ];
    }

    public function blog(): static
    {
        return $this->state(fn (): array => ['type' => 'blog']);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
