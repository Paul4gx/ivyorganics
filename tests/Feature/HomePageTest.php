<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_without_active_products_are_hidden(): void
    {
        Product::factory()->create(['category' => 'hair']);
        Product::factory()->inactive()->create(['category' => 'wellness']);

        $categories = $this->get('/')->assertOk()->viewData('categories');

        $this->assertSame(['hair'], $categories->pluck('key')->all());
        $this->assertSame(1, $categories->first()['count']);
    }

    public function test_featured_cards_have_a_working_add_to_cart_form(): void
    {
        $product = Product::factory()->create(['name' => 'Vitamin C Serum', 'is_featured' => true]);

        $this->get('/')
            ->assertSee('Vitamin C Serum')
            ->assertSee(route('cart.add', $product->id), false)
            ->assertSee('data-quick-add', false);
    }

    public function test_unverified_certification_claims_are_not_shown(): void
    {
        $this->get('/')
            ->assertDontSee('certified organic')
            ->assertDontSee('Never tested on animals');
    }
}
