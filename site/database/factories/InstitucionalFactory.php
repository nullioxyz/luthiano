<?php

namespace Database\Factories;

use App\Models\Institucional;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institucional>
 */
class InstitucionalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'section' => 'service',
            'title' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'active' => true,
        ];
    }
}
