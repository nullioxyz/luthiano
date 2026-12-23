<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'hero_title' => fake()->sentence(4),
            'hero_description' => fake()->sentence(),
            'whatsapp' => '5567999999999',
            'max_installments' => 10,
            'interest_free' => true,
            'payment_note' => 'Condição especial no PIX',
            'warranty_months' => 3,
        ];
    }
}
