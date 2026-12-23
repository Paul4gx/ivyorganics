<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingCountry;
use App\Models\ShippingState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AcademyAndDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $nigeria = ShippingCountry::factory()->create(['default_shipping_fee' => 5000]);
        ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Lagos', 'shipping_fee' => 3000]);
        ShippingCountry::factory()->international('United States', 'US', 25)->create();
    }

    private function cart(array $lines)
    {
        return $this->withCredentials()->withCookie('cart', json_encode(
            collect($lines)->map(fn ($quantity, $id) => ['id' => $id, 'quantity' => $quantity])->values()->all()
        ));
    }

    public function test_courses_are_on_the_academy_page_and_not_in_the_shop(): void
    {
        $course = Product::factory()->course()->create(['name' => 'Easy Steps Brand Course']);
        $soap = Product::factory()->create(['name' => 'Black Soap Bar', 'is_featured' => true]);

        $this->get(route('products.index'))->assertOk()->assertSee('Black Soap Bar')->assertDontSee('Easy Steps Brand Course');
        $this->get(route('products.index', ['category' => 'package']))->assertDontSee('Easy Steps Brand Course');
        $this->get(route('home'))->assertDontSee('Easy Steps Brand Course');

        $this->get(route('academy'))->assertOk()->assertSee('Easy Steps Brand Course')->assertDontSee('Black Soap Bar');

        $this->get(route('products.show', $course))
            ->assertOk()
            ->assertSee('Academy course')
            ->assertSee('there is no delivery fee')
            ->assertDontSee('<p class="eyebrow">Packages</p>', false);
    }

    public function test_a_course_only_order_has_no_delivery_fee(): void
    {
        $course = Product::factory()->course()->create(['price' => 50000]);

        $this->cart([$course->id => 1])->postJson(route('checkout.quote'), ['country' => 'NG', 'state' => 'Lagos'])
            ->assertOk()
            ->assertJson(['shipping' => 0, 'total' => 50000, 'needs_delivery' => false, 'shipping_formatted' => 'No delivery needed']);
    }

    public function test_a_mixed_order_still_pays_delivery_for_physical_items(): void
    {
        $course = Product::factory()->course()->create(['price' => 50000]);
        $soap = Product::factory()->create(['price' => 2000]);

        $this->cart([$course->id => 1, $soap->id => 1])->postJson(route('checkout.quote'), ['country' => 'NG', 'state' => 'Lagos'])
            ->assertOk()
            ->assertJson(['shipping' => 3000, 'total' => 55000, 'needs_delivery' => true]);
    }

    public function test_free_delivery_is_off_by_default(): void
    {
        $soap = Product::factory()->create(['price' => 900000]);

        $this->cart([$soap->id => 1])->postJson(route('checkout.quote'), ['country' => 'NG', 'state' => 'Lagos'])
            ->assertJson(['shipping' => 3000, 'free_delivery' => false, 'free_delivery_remaining' => null]);
    }

    public function test_free_delivery_threshold_applies_on_the_server(): void
    {
        Setting::put(['free_delivery_ngn' => 20000]);
        $soap = Product::factory()->create(['price' => 10000]);

        $this->cart([$soap->id => 1])->postJson(route('checkout.quote'), ['country' => 'NG', 'state' => 'Lagos'])
            ->assertJson(['shipping' => 3000, 'total' => 13000, 'free_delivery' => false, 'free_delivery_remaining' => 10000]);

        $this->cart([$soap->id => 2])->postJson(route('checkout.quote'), ['country' => 'NG', 'state' => 'Lagos'])
            ->assertJson(['shipping' => 0, 'total' => 20000, 'free_delivery' => true, 'shipping_formatted' => 'Free']);

        // The naira threshold does not give free international delivery.
        $this->cart([$soap->id => 2])->postJson(route('checkout.quote'), ['country' => 'US', 'state' => 'Texas'])
            ->assertJson(['currency' => 'USD', 'shipping' => 25, 'free_delivery' => false]);
    }

    public function test_placed_order_is_charged_without_delivery_when_free_delivery_applies(): void
    {
        Setting::put(['free_delivery_ngn' => 20000]);
        $soap = Product::factory()->create(['price' => 10000]);

        Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/test'],
        ])]);

        $this->cart([$soap->id => 2])->post(route('checkout.submit'), [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'ada@example.com', 'phone' => '08000000000',
            'address' => '1 Test Street', 'city' => 'Ikeja', 'country' => 'NG', 'state' => 'Lagos', 'terms' => '1',
        ])->assertRedirect('https://checkout.paystack.com/test');

        $order = Order::sole();
        $this->assertEquals(0, (float) $order->shipping_fee);
        $this->assertEquals(20000, (float) $order->total);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'initialize') && $request['amount'] === 2000000);
    }

    public function test_drawer_shows_progress_towards_free_delivery(): void
    {
        Setting::put(['free_delivery_ngn' => 20000]);
        $soap = Product::factory()->create(['name' => 'Black Soap Bar', 'price' => 15000]);

        $this->cart([$soap->id => 1])->get(route('cart.drawer'))
            ->assertOk()
            ->assertSee('Black Soap Bar')
            ->assertSee('₦15,000.00')
            ->assertSee('₦5,000.00');
    }

    public function test_brand_guide_migration_moves_it_to_the_academy_and_reverses(): void
    {
        $guide = Product::factory()->create(['name' => 'EASY STEPS TO OWNING YOUR OWN SKIN/HAIR CARE BRAND']);
        $other = Product::factory()->create(['name' => 'Shea Butter']);

        $migration = require database_path('migrations/2026_12_24_000002_move_brand_guide_to_academy.php');

        $migration->up();
        $this->assertSame('course', DB::table('products')->where('id', $guide->id)->value('type'));
        $this->assertSame('product', DB::table('products')->where('id', $other->id)->value('type'));

        $migration->down();
        $this->assertSame('product', DB::table('products')->where('id', $guide->id)->value('type'));
    }
}
