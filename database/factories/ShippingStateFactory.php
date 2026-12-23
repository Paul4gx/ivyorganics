<?php

namespace Database\Factories;

use App\Models\ShippingCountry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShippingState>
 */
class ShippingStateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipping_country_id' => ShippingCountry::factory(),
            'name' => fake()->unique()->city(),
            'code' => null,
            'shipping_fee' => 3000,
            'is_active' => true,
        ];
    }
}
