<?php

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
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
