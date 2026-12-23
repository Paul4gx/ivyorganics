<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShippingCountry>
 */
class ShippingCountryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Nigeria',
            'code' => 'NG',
            'default_shipping_fee' => 5000,
            'is_active' => true,
            'is_international' => false,
        ];
    }

    public function international(string $name = 'United States', string $code = 'US', float $fee = 25): static
    {
        return $this->state(fn () => [
            'name' => $name,
            'code' => $code,
            'default_shipping_fee' => $fee,
            'is_international' => true,
        ]);
    }
}
