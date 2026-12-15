<?php

namespace Database\Factories;

use App\Models\BlogPost;
use App\Support\TitleSlug;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BlogPost> */
class BlogPostFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(),
            'slug' => fn (array $attributes): string => TitleSlug::from($attributes['title']),
            'summary' => fake()->sentence(),
            'body' => '## Field notes'."\n\n".fake()->paragraph(),
            'published_at' => null,
        ];
    }
}
