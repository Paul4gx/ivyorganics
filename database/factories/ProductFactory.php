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

    public function course(): static
    {
        return $this->state(fn () => ['type' => 'course', 'category' => 'package']);
    }

    /**
     * @param  array<int, \App\Models\Product|array{0: \App\Models\Product, 1: int}>  $items
     */
    public function bundleOf(array $items): static
    {
        return $this->state(fn () => [
            'category' => 'package',
            'bundle_items' => collect($items)->map(fn ($item) => is_array($item)
                ? ['id' => $item[0]->id, 'quantity' => $item[1]]
                : ['id' => $item->id, 'quantity' => 1])->all(),
        ]);
    }
}
