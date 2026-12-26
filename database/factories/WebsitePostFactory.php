<?php

namespace Database\Factories;

use App\Models\WebsitePost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebsitePost>
 */
class WebsitePostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'news',
            'title' => fake()->sentence(4),
            'slug' => fake()->unique()->slug(4),
            'body' => fake()->paragraph(),
            'published_at' => now()->subDay(),
            'is_published' => true,
        ];
    }
}
