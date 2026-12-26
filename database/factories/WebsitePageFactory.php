<?php

namespace Database\Factories;

use App\Models\WebsitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebsitePage>
 */
class WebsitePageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->sentence(3),
            'template' => 'standard',
            'is_published' => true,
        ];
    }
}
