<?php

namespace Database\Factories;

use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->unique()->words(3, true), 'description' => fake()->sentence(), 'active' => true];
    }
}
