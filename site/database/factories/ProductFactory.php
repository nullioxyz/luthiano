<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => fake()->words(3, true),
            'subtitle' => fake()->words(2, true),
            'brand' => fake()->company(),
            'type' => 'Guitarra',
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(200, 15000),
            'specs' => [['label' => 'Corpo', 'value' => 'Alder']],
            'badges' => [],
            'active' => true,
            'featured' => false,
        ];
    }

    public function featured(): static
    {
        return $this->state(['featured' => true]);
    }

    public function sold(): static
    {
        return $this->state(['sold_at' => now()]);
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
