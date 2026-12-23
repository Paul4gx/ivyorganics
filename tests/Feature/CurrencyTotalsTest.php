<?php

namespace Tests\Feature;

use App\Mail\NewOrderAdmin;
use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingCountry;
use App\Models\ShippingState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CurrencyTotalsTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['price' => 10000]);

        $nigeria = ShippingCountry::factory()->create(['default_shipping_fee' => 5000]);
        ShippingState::factory()->for($nigeria, 'country')->create(['name' => 'Lagos', 'shipping_fee' => 3000]);
        ShippingCountry::factory()->international('United States', 'US', 25)->create();
    }

    private function withCart()
    {
        return $this->withCredentials()->withCookie('cart', json_encode([['id' => $this->product->id, 'quantity' => 2]]));
    }

    private function orderDetails(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'email' => 'ada@example.com',
            'phone' => '08000000000',
            'address' => '1 Test Street',
            'city' => 'Ikeja',
            'country' => 'NG',
            'state' => 'Lagos',
            'zip' => '',
            'terms' => '1',
        ], $overrides);
    }

    public function test_nigerian_totals_are_in_naira(): void
    {
        $this->withCart()->postJson(route('checkout.quote'), ['country' => 'NG', 'state' => 'Lagos'])
            ->assertOk()
            ->assertJson([
                'currency' => 'NGN',
                'subtotal' => 20000,
                'shipping' => 3000,
                'total' => 23000,
                'total_formatted' => '₦23,000.00',
            ]);
    }

    public function test_international_totals_are_in_dollars_and_switch_the_currency_cookie(): void
    {
        $this->withCart()->postJson(route('checkout.quote'), ['country' => 'US', 'state' => 'Texas'])
            ->assertOk()
            ->assertJson([
                'currency' => 'USD',
                'subtotal' => 20,
                'shipping' => 25,
                'total' => 45,
                'total_formatted' => '$45.00',
            ])
            ->assertCookie('selected_currency', 'USD');
    }

    public function test_placing_an_international_order_charges_paystack_in_dollars(): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/test'],
            ]),
        ]);

        $this->withCart()
            ->post(route('checkout.submit'), $this->orderDetails(['country' => 'US', 'state' => 'Texas']))
            ->assertRedirect('https://checkout.paystack.com/test');

        $order = Order::sole();
        $this->assertSame('USD', $order->currency);
        $this->assertEquals(20, $order->subtotal);
        $this->assertEquals(25, $order->shipping_fee);
        $this->assertEquals(45, $order->total);
        $this->assertSame('', $order->zip);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'transaction/initialize')
            && $request['amount'] === 4500
            && $request['currency'] === 'USD'
            && $request['reference'] === $order->order_number);
    }

    public function test_placing_a_nigerian_order_charges_paystack_in_naira(): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/test'],
            ]),
        ]);

        $this->withCart()->post(route('checkout.submit'), $this->orderDetails());

        $order = Order::sole();
        $this->assertSame('NGN', $order->currency);
        $this->assertEquals(23000, $order->total);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'transaction/initialize')
            && $request['amount'] === 2300000
            && $request['currency'] === 'NGN');
    }

    public function test_verification_marks_the_order_paid_and_emails_only_once(): void
    {
        Mail::fake();
        $order = $this->pendingOrder();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 2300000, 'currency' => 'NGN'],
            ]),
        ]);

        $this->get(route('checkout.verify', ['reference' => $order->order_number]))->assertRedirect(route('checkout.success'));
        $this->get(route('checkout.verify', ['reference' => $order->order_number]))->assertRedirect(route('checkout.success'));

        $this->assertSame('paid', $order->fresh()->payment_status);
        Mail::assertSent(OrderPlaced::class, 1);
        Mail::assertSent(NewOrderAdmin::class, 1);
    }

    public function test_verification_rejects_a_payment_with_the_wrong_amount(): void
    {
        Mail::fake();
        $order = $this->pendingOrder();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 100, 'currency' => 'NGN'],
            ]),
        ]);

        $this->get(route('checkout.verify', ['reference' => $order->order_number]))->assertRedirect(route('checkout'));

        $this->assertSame('pending', $order->fresh()->payment_status);
        Mail::assertNothingSent();
    }

    private function pendingOrder(): Order
    {
        return Order::create([
            'order_number' => 'IVY-TEST-0001',
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'email' => 'ada@example.com',
            'phone' => '08000000000',
            'address' => '1 Test Street',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'zip' => '',
            'country' => 'NG',
            'subtotal' => 20000,
            'shipping_fee' => 3000,
            'total' => 23000,
            'currency' => 'NGN',
            'payment_method' => 'paystack',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'order_items' => [],
        ]);
    }
}
