<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['name' => 'Carrot Extract Oil']);
    }

    private function order(string $status = 'paid', ?Product $product = null): Order
    {
        return Order::create([
            'order_number' => 'IVY-20261223-ABC123',
            'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'Ada@Example.com', 'phone' => '0800',
            'address' => '1 Street', 'city' => 'Ikeja', 'state' => 'Lagos', 'zip' => '', 'country' => 'NG',
            'subtotal' => 1000, 'shipping_fee' => 0, 'total' => 1000, 'currency' => 'NGN',
            'payment_method' => 'paystack', 'payment_status' => $status, 'order_status' => 'pending',
            'order_items' => [['id' => ($product ?? $this->product)->id, 'name' => 'x', 'quantity' => 1, 'price' => 1000]],
        ]);
    }

    private function review(array $overrides = []): array
    {
        return array_merge([
            'order_number' => 'ivy-20261223-abc123',
            'email' => 'ada@example.com',
            'name' => 'Ada O.',
            'rating' => 5,
            'body' => 'My skin feels softer after two weeks.',
        ], $overrides);
    }

    public function test_a_verified_buyer_can_submit_a_review_that_waits_for_approval(): void
    {
        $order = $this->order();

        $this->post(route('reviews.store', $this->product), $this->review())
            ->assertRedirect(route('products.show', $this->product).'#reviews')
            ->assertSessionHas('review_submitted');

        $review = Review::sole();
        $this->assertSame(Review::PENDING, $review->status);
        $this->assertSame($order->id, $review->order_id);

        $this->get(route('products.show', $this->product))->assertDontSee('My skin feels softer');
    }

    public function test_reviews_need_a_paid_order_for_that_product(): void
    {
        $this->order('pending');
        $this->post(route('reviews.store', $this->product), $this->review())->assertSessionHasErrorsIn('review', 'order_number');

        Order::query()->delete();
        $this->order('paid', Product::factory()->create());
        $this->post(route('reviews.store', $this->product), $this->review())->assertSessionHasErrorsIn('review', 'order_number');

        $this->post(route('reviews.store', $this->product), $this->review(['email' => 'someone@else.com']))->assertSessionHasErrorsIn('review', 'order_number');

        $this->assertSame(0, Review::count());
    }

    public function test_one_review_per_product_per_order(): void
    {
        $this->order();
        $this->post(route('reviews.store', $this->product), $this->review());
        $this->post(route('reviews.store', $this->product), $this->review())->assertSessionHasErrorsIn('review', 'order_number');

        $this->assertSame(1, Review::count());
    }

    public function test_approved_reviews_are_published_with_a_real_average(): void
    {
        $this->order();
        $this->post(route('reviews.store', $this->product), $this->review(['rating' => 4]));
        $review = Review::sole();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->patch(route('admin.reviews.update', $review), ['status' => 'approved'])->assertRedirect();

        $this->assertNotNull($review->fresh()->approved_at);

        $this->get(route('products.show', $this->product))
            ->assertSee('My skin feels softer')
            ->assertSee('4 out of 5')
            ->assertSee('Verified buyer');

        $this->get(route('home'))->assertSee('My skin feels softer');
    }

    public function test_only_admins_can_moderate_reviews(): void
    {
        $this->order();
        $this->post(route('reviews.store', $this->product), $this->review());
        $review = Review::sole();

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->patch(route('admin.reviews.update', $review), ['status' => 'approved'])
            ->assertRedirect(route('login'));

        $this->assertSame(Review::PENDING, $review->fresh()->status);
    }

    public function test_no_reviews_means_no_rating_is_shown(): void
    {
        $this->get(route('products.show', $this->product))
            ->assertSee('No reviews yet')
            ->assertDontSee('out of 5');
    }
}
