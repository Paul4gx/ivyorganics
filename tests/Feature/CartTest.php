<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private function cartFrom($response): array
    {
        return json_decode($response->getCookie('cart')->getValue(), true);
    }

    public function test_an_active_product_can_be_added_to_the_cart(): void
    {
        $product = Product::factory()->create();

        $response = $this->postJson(route('cart.add', $product->id), ['quantity' => 2])
            ->assertOk()
            ->assertJson(['success' => true, 'count' => 2]);

        $this->assertSame([['id' => $product->id, 'quantity' => 2]], $this->cartFrom($response));
    }

    public function test_adding_the_same_product_again_increases_the_quantity(): void
    {
        $product = Product::factory()->create();

        $response = $this->withCredentials()
            ->withCookie('cart', json_encode([['id' => $product->id, 'quantity' => 1]]))
            ->postJson(route('cart.add', $product->id), ['quantity' => 3]);

        $this->assertSame([['id' => $product->id, 'quantity' => 4]], $this->cartFrom($response));
    }

    public function test_inactive_or_missing_products_cannot_be_added(): void
    {
        $inactive = Product::factory()->inactive()->create();

        $this->postJson(route('cart.add', $inactive->id))->assertNotFound();
        $this->postJson(route('cart.add', 999))->assertNotFound();
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = Product::factory()->create();

        foreach ([0, -1, 'abc', 500] as $quantity) {
            $this->postJson(route('cart.add', $product->id), ['quantity' => $quantity])
                ->assertUnprocessable();
        }
    }

    public function test_cart_page_ignores_inactive_products_in_the_cookie(): void
    {
        $active = Product::factory()->create(['name' => 'Goat Milk Shea Body Butter']);
        $inactive = Product::factory()->inactive()->create(['name' => 'Old Discontinued Soap']);

        $this->withCookie('cart', json_encode([
            ['id' => $active->id, 'quantity' => 1],
            ['id' => $inactive->id, 'quantity' => 1],
        ]))->get(route('cart'))
            ->assertOk()
            ->assertSee('Goat Milk Shea Body Butter')
            ->assertDontSee('Old Discontinued Soap');
    }

    public function test_cart_dollar_totals_match_what_checkout_charges(): void
    {
        // ₦7,885 is $7.885: rounding the unit first gives $15.78 for two, as checkout charges.
        $product = Product::factory()->create(['price' => 7885]);

        $this->withCookie('selected_currency', 'USD')
            ->withCookie('cart', json_encode([['id' => $product->id, 'quantity' => 2]]))
            ->get(route('cart'))
            ->assertOk()
            ->assertSee('$7.89 each')
            ->assertSee('$15.78')
            ->assertDontSee('$15.77');
    }

    public function test_updating_quantity_to_zero_removes_the_item(): void
    {
        $product = Product::factory()->create();

        $response = $this->withCookie('cart', json_encode([['id' => $product->id, 'quantity' => 2]]))
            ->from(route('cart'))
            ->post(route('cart.update', $product->id), ['quantity' => 0])
            ->assertRedirect(route('cart'));

        $this->assertSame([], $this->cartFrom($response));
    }
}
