<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(8), '.');

        return [
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'content' => '<p>'.implode('</p><p>', fake()->paragraphs(4)).'</p>',
            'image' => null,
            'views' => fake()->numberBetween(0, 5000),
            'shares' => fake()->numberBetween(0, 300),
            'created_at' => fake()->dateTimeBetween('-1 year'),
        ];
    }

    /** Draf: tersimpan di panel, tidak tampil di portal. */
    public function draft(): static
    {
        return $this->state(fn () => ['status' => Post::STATUS_DRAFT]);
    }
}
