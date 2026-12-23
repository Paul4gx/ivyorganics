<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ShippingCountry;
use App\Models\ShippingState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckoutShippingTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['price' => 10000]);

        $nigeria = ShippingCountry::factory()->create(['default_shipping_fee' => 5000]);
        ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Lagos', 'shipping_fee' => 3000]);
        ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Enugu', 'shipping_fee' => null]);
        ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Kano', 'shipping_fee' => 9000, 'is_active' => false]);
    }

    private function quote(array $data)
    {
        return $this->withCredentials()
            ->withCookie('cart', json_encode([['id' => $this->product->id, 'quantity' => 1]]))
            ->postJson(route('checkout.quote'), $data);
    }

    public function test_shipping_uses_the_state_fee(): void
    {
        $this->quote(['country' => 'NG', 'state' => 'Lagos'])
            ->assertOk()
            ->assertJson(['currency' => 'NGN', 'shipping' => 3000, 'total' => 13000, 'shipping_ready' => true]);
    }

    public function test_a_state_without_its_own_fee_uses_the_country_default(): void
    {
        $this->quote(['country' => 'NG', 'state' => 'Enugu'])
            ->assertOk()
            ->assertJson(['shipping' => 5000, 'total' => 15000]);
    }

    public function test_inactive_states_are_not_offered_or_charged(): void
    {
        $this->quote(['country' => 'NG', 'state' => 'Kano'])
            ->assertOk()
            ->assertJson(['shipping' => null, 'shipping_ready' => false, 'total' => 10000]);

        $this->withCookie('cart', json_encode([['id' => $this->product->id, 'quantity' => 1]]))
            ->get(route('checkout'))
            ->assertOk()
            ->assertSee('Lagos')
            ->assertDontSee('Kano');
    }

    public function test_checkout_rejects_a_state_that_is_not_offered(): void
    {
        $this->withCookie('cart', json_encode([['id' => $this->product->id, 'quantity' => 1]]))
            ->from(route('checkout'))
            ->post(route('checkout.submit'), [
                'first_name' => 'Ada',
                'last_name' => 'Obi',
                'email' => 'ada@example.com',
                'phone' => '08000000000',
                'address' => '1 Test Street',
                'city' => 'Kano',
                'country' => 'NG',
                'state' => 'Kano',
                'terms' => '1',
            ])
            ->assertRedirect(route('checkout'))
            ->assertSessionHasErrors('state');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_country_comes_before_state_on_the_checkout_form(): void
    {
        $this->withCookie('cart', json_encode([['id' => $this->product->id, 'quantity' => 1]]))
            ->get(route('checkout'))
            ->assertSeeInOrder(['id="country"', 'id="state"'], false)
            ->assertSee(route('legal.terms'))
            ->assertSee(route('legal.privacy'));
    }

    public function test_nigerian_states_migration_adds_missing_states_fixes_calabar_and_reverses(): void
    {
        DB::table('shipping_states')->delete();
        $nigeria = ShippingCountry::where('code', 'NG')->first();
        $calabar = ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Calabar', 'shipping_fee' => 4500]);
        $abuja = ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Abuja', 'shipping_fee' => 4000]);
        ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Lagos', 'shipping_fee' => 3000]);

        $migration = require database_path('migrations/2026_12_23_000003_sync_nigerian_shipping_states.php');
        $migration->up();

        $states = ShippingState::where('shipping_country_id', $nigeria->id)->get();
        $this->assertCount(37, $states);
        $this->assertSame('Cross River', $calabar->fresh()->name);
        $this->assertEquals(4500, $calabar->fresh()->shipping_fee);
        $this->assertSame('FCT (Abuja)', $abuja->fresh()->name);
        $this->assertNull($states->firstWhere('name', 'Sokoto')->shipping_fee);
        $this->assertNull($states->firstWhere('name', 'Calabar'));

        $migration->down();

        $this->assertSame(['Calabar', 'Abuja', 'Lagos'], ShippingState::orderBy('id')->pluck('name')->all());
    }
}
