<?php

namespace Database\Factories;

use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::random(4),
            'excerpt' => fake()->sentence(15),
            'body' => "## Heading\n\n".fake()->paragraph(),
            'published_at' => now()->subDay(),
        ];
    }
}
