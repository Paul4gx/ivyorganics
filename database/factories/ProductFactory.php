<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucwords(fake()->unique()->words(3, true)),
            'price' => fake()->numberBetween(20, 400) * 100,
            'tagline' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'features' => null,
            'image' => 'products/test.webp',
            'size' => '250ml',
            'category' => fake()->randomElement(array_keys(config('catalog.categories'))),
            'ingredients' => null,
            'perfect_for' => null,
            'is_featured' => false,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
