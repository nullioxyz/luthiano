<?php

namespace Database\Factories;

use App\Models\Institucional;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Institucional>
 */
class InstitucionalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'section' => Institucional::SECTION_SERVICE,
            'title' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'active' => true,
        ];
    }
}
